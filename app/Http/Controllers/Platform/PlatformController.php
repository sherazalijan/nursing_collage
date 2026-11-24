<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Services\Tenancy\CollegeProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class PlatformController extends Controller
{
    public function dashboard()
    {
        $db = DB::connection('central');

        return view('platform.dashboard', [
            'totalColleges' => College::count(),
            'activeColleges' => College::where('status', 'active')->count(),
            'pendingColleges' => College::whereIn('status', ['pending', 'provisioning'])->count(),
            'suspendedColleges' => College::where('status', 'suspended')->count(),
            'demoColleges' => College::where('is_demo', true)->count(),
            'recentColleges' => College::with(['database', 'domains'])
                ->latest()->take(8)->get(),
            'recentLogs' => $db->table('platform_audit_logs')
                ->latest()->take(10)->get(),
        ]);
    }

    public function colleges(Request $request)
    {
        $query = College::with(['database', 'domains', 'subscriptions']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $colleges = $query->latest()->paginate(15)->withQueryString();

        return view('platform.colleges', compact('colleges'));
    }

    public function createCollege()
    {
        return view('platform.create-college');
    }

    public function storeCollege(Request $request, CollegeProvisioner $provisioner)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:80', 'alpha_dash:ascii',
                Rule::unique('central.colleges', 'slug'),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'hostname' => [
                'required', 'string', 'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/i',
                Rule::unique('central.college_domains', 'hostname'),
            ],
        ]);

        $data['slug'] = Str::lower($data['slug']);
        $data['hostname'] = Str::lower($data['hostname']);

        try {
            $college = $provisioner->provision(
                $data['name'],
                $data['slug'],
                $data['email'] ?? null
            );

            // A provisioned database is not enough to grant tenant access.
            $college->update(['status' => 'pending']);

            $isLocalDomain = app()->environment('local')
                && str_ends_with($data['hostname'], '.localhost');

            $token = Str::random(48);

            $domain = CollegeDomain::create([
                'college_id' => $college->id,
                'hostname' => $data['hostname'],
                'type' => $isLocalDomain ? 'subdomain' : 'custom_domain',
                'verification_token' => $token,
                'is_primary' => true,
                'tls_status' => 'pending',
                'verified_at' => $isLocalDomain ? now() : null,
            ]);

            if ($isLocalDomain) {
                $college->update([
                    'status' => 'active',
                    'activated_at' => now(),
                ]);
            }

            DB::connection('central')->table('platform_audit_logs')->insert([
                'college_id' => $college->id,
                'actor_type' => 'super_admin',
                'actor_id' => Auth::guard('platform')->id(),
                'action' => 'college.provisioned',
                'subject_type' => College::class,
                'subject_id' => (string) $college->id,
                'metadata' => json_encode([
                    'slug' => $college->slug,
                    'hostname' => $domain->hostname,
                    'local_domain' => $isLocalDomain,
                ]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = redirect()->route('platform.colleges')
                ->with('success', "College database provisioned: {$college->name}");

            if (!$isLocalDomain) {
                $response->with('dns_name', "_nexus-verification.{$domain->hostname}")
                    ->with('dns_token', "nexus-verification={$token}");
            }

            return $response;

        } catch (Throwable $e) {
            Log::error('Platform college provisioning failed', [
                'slug' => $data['slug'],
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->withErrors([
                'provisioning' => 'Provisioning failed. Check the Laravel log for details.',
            ]);
        }
    }

    public function verifyDomain(Request $request, College $college, CollegeDomain $domain)
    {
        abort_unless((int) $domain->college_id === (int) $college->id, 404);

        if ($domain->verified_at) {
            return back()->with('success', 'This domain is already verified.');
        }

        $recordName = "_nexus-verification.{$domain->hostname}";
        $records = @dns_get_record($recordName, DNS_TXT) ?: [];

        $expected = "nexus-verification={$domain->verification_token}";
        $verified = false;

        foreach ($records as $record) {
            $value = $record['txt'] ?? '';

            if (hash_equals($expected, trim($value)) ||
                hash_equals((string) $domain->verification_token, trim($value))) {
                $verified = true;
                break;
            }
        }

        if (!$verified) {
            return back()->withErrors([
                'domain' => "DNS TXT verification was not found for {$recordName}.",
            ]);
        }

        $domain->update(['verified_at' => now()]);

        $databaseReady = $college->database()
            ->where('status', 'ready')
            ->exists();

        if ($databaseReady && in_array($college->status, ['pending', 'provisioning'], true)) {
            $college->update([
                'status' => 'active',
                'activated_at' => $college->activated_at ?? now(),
            ]);
        }

        DB::connection('central')->table('platform_audit_logs')->insert([
            'college_id' => $college->id,
            'actor_type' => 'super_admin',
            'actor_id' => Auth::guard('platform')->id(),
            'action' => 'college.domain_verified',
            'subject_type' => CollegeDomain::class,
            'subject_id' => (string) $domain->id,
            'metadata' => json_encode(['hostname' => $domain->hostname]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Domain {$domain->hostname} verified.");
    }

    public function updateStatus(Request $request, College $college)
    {
        $data = $request->validate([
            'status' => [
                'required',
                Rule::in(['pending', 'active', 'suspended', 'read_only']),
            ],
        ]);

        if ($data['status'] === 'active') {
            $verifiedDomain = $college->domains()
                ->whereNotNull('verified_at')->exists();

            $databaseReady = $college->database()
                ->where('status', 'ready')->exists();

            if (!$verifiedDomain || !$databaseReady) {
                return back()->withErrors([
                    'status' => 'A college needs a verified domain and ready database before activation.',
                ]);
            }
        }

        $oldStatus = $college->status;

        DB::connection('central')->transaction(function () use ($college, $data, $oldStatus, $request) {
            $college->status = $data['status'];

            if ($data['status'] === 'active' && !$college->activated_at) {
                $college->activated_at = now();
            }

            $college->save();

            DB::connection('central')->table('platform_audit_logs')->insert([
                'college_id' => $college->id,
                'actor_type' => 'super_admin',
                'actor_id' => Auth::guard('platform')->id(),
                'action' => 'college.status_changed',
                'subject_type' => College::class,
                'subject_id' => (string) $college->id,
                'metadata' => json_encode([
                    'old_status' => $oldStatus,
                    'new_status' => $data['status'],
                ]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', "College status changed to {$data['status']}.");
    }
}
