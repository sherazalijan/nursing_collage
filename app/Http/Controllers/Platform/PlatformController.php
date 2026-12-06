<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\Role;
use App\Models\Student;
use App\Models\TenantUser;
use App\Services\Tenancy\CollegeProvisioner;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
            $like = DB::connection('central')->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                    ->orWhere('slug', $like, "%{$search}%")
                    ->orWhere('email', $like, "%{$search}%");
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

    public function storeCollege(Request $request, CollegeProvisioner $provisioner, TenantConnectionManager $connections)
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
            'admin_name' => ['nullable', 'string', 'max:190'],
            'admin_username' => ['nullable', 'string', 'max:190', 'regex:/^[a-zA-Z0-9@._+-]+$/'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:100'],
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

            if ($isLocalDomain || $request->boolean('activate_now')) {
                $college->update([
                    'status' => 'active',
                    'activated_at' => now(),
                ]);
            }

            if ($request->boolean('seed_demo')) {
                try {
                    Artisan::call('nexus:seed-demo-college', ['slug' => $college->slug]);
                    $college->update(['is_demo' => true]);
                } catch (Throwable $e) {
                    Log::warning("Auto-seed demo failed for {$college->slug}: " . $e->getMessage());
                }
            }

            $issuedUsername = null;
            $issuedPassword = null;

            $college->load('database');
            if ($college->database?->status === 'ready') {
                if ($request->boolean('seed_demo') && empty($data['admin_username']) && empty($data['admin_password'])) {
                    $issuedUsername = 'admin_demo';
                    $issuedPassword = 'Password123!';
                } else {
                    $defaultAdminEmail = $data['email'] ?: "admin@{$domain->hostname}";
                    $username = Str::lower(trim((string) ($data['admin_username'] ?? ''))) ?: $defaultAdminEmail;
                    $password = trim((string) ($data['admin_password'] ?? ''));
                    if ($password === '') {
                        $password = '12345678';
                    }
                    $adminName = trim((string) ($data['admin_name'] ?? '')) ?: "{$college->name} Admin";

                    $adminEmail = str_contains($username, '@') ? $username : ($data['email'] ?: "{$username}@{$domain->hostname}");

                    $this->createOrUpdateTenantAdmin(
                        $college,
                        $connections,
                        $username,
                        $adminName,
                        $password,
                        $adminEmail
                    );

                    $issuedUsername = $username;
                    $issuedPassword = $password;
                }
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
                    'demo_seeded' => $request->boolean('seed_demo'),
                    'admin_username' => $issuedUsername,
                ]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $loginUrl = "http://{$domain->hostname}" . ($isLocalDomain ? ':8000' : '') . '/login';

            $response = redirect()->route('platform.colleges.show', $college)
                ->with('success', "College database provisioned successfully: {$college->name}");

            if ($issuedUsername && $issuedPassword) {
                $response->with('created_admin_username', $issuedUsername)
                    ->with('created_admin_password', $issuedPassword)
                    ->with('created_login_url', $loginUrl);
            }

            if (!$isLocalDomain && !$domain->verified_at) {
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
                'provisioning' => 'Provisioning failed: ' . $e->getMessage(),
            ]);
        }
    }

    public function showCollege(College $college, TenantConnectionManager $connections)
    {
        $college->load(['database', 'domains', 'subscriptions']);

        $collegeAdmins = collect();
        $totalUsersCount = 0;
        $studentCount = 0;

        if ($college->database?->status === 'ready') {
            try {
                $this->connectCollegeTenant($college, $connections);
                $collegeAdmins = TenantUser::whereHas('roles', fn ($q) => $q->where('slug', 'college_admin'))
                    ->orderBy('id')
                    ->get();
                $totalUsersCount = TenantUser::count();
                $studentCount = Student::count();
            } catch (Throwable $e) {
                Log::warning("Unable to inspect tenant users for {$college->slug}: " . $e->getMessage());
            } finally {
                DB::purge('tenant');
            }
        }

        return view('platform.college-show', compact(
            'college',
            'collegeAdmins',
            'totalUsersCount',
            'studentCount'
        ));
    }

    public function issueAdminCredentials(Request $request, College $college, TenantConnectionManager $connections)
    {
        $data = $request->validate([
            'username' => ['nullable', 'string', 'max:190', 'regex:/^[a-zA-Z0-9@._+-]+$/'],
            'name' => ['nullable', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $college->load(['database', 'domains']);
        if ($college->database?->status !== 'ready') {
            return back()->withErrors([
                'admin_credentials' => 'College tenant database is not ready yet.',
            ]);
        }

        $primaryDomain = $college->domains->firstWhere('is_primary', true) ?? $college->domains->first();
        $emailDomain = $primaryDomain?->hostname ?? "{$college->slug}.localhost";
        $username = Str::lower(trim((string) ($data['username'] ?? ''))) ?: ($college->email ?: "admin@{$emailDomain}");
        $password = trim((string) ($data['password'] ?? ''));
        if ($password === '') {
            $password = '12345678';
        }
        $name = trim((string) ($data['name'] ?? '')) ?: "{$college->name} Admin";

        $email = str_contains($username, '@') ? $username : ($college->email ?: "{$username}@{$emailDomain}");

        try {
            $this->createOrUpdateTenantAdmin(
                $college,
                $connections,
                $username,
                $name,
                $password,
                $email
            );

            DB::connection('central')->table('platform_audit_logs')->insert([
                'college_id' => $college->id,
                'actor_type' => 'super_admin',
                'actor_id' => Auth::guard('platform')->id(),
                'action' => 'college.admin_credentials_issued',
                'subject_type' => College::class,
                'subject_id' => (string) $college->id,
                'metadata' => json_encode(['username' => $username]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $loginUrl = $primaryDomain
                ? 'http://' . $primaryDomain->hostname . (str_ends_with($primaryDomain->hostname, '.localhost') ? ':8000' : '') . '/login'
                : url('/login');

            return back()
                ->with('success', "College Admin login ready for {$college->name} ({$username}).")
                ->with('created_admin_username', $username)
                ->with('created_admin_password', $password)
                ->with('created_login_url', $loginUrl);
        } catch (Throwable $e) {
            return back()->withErrors([
                'admin_credentials' => 'Failed to create/reset College Admin account: ' . $e->getMessage(),
            ]);
        }
    }

    private function connectCollegeTenant(College $college, TenantConnectionManager $connections): void
    {
        $credentials = json_decode(
            Crypt::decryptString($college->database->encrypted_credentials),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $connections->connect($credentials);
    }

    private function createOrUpdateTenantAdmin(
        College $college,
        TenantConnectionManager $connections,
        string $username,
        string $name,
        string $password,
        string $email
    ): void {
        try {
            $this->connectCollegeTenant($college, $connections);

            $role = Role::where('slug', 'college_admin')->firstOrFail();

            $user = TenantUser::where('username', $username)->orWhere('email', $email)->first();
            if ($user) {
                $user->update([
                    'name' => $name ?: $user->name,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'status' => 'active',
                    'must_change_password' => true,
                    'activated_at' => $user->activated_at ?? now(),
                ]);
            } else {
                $user = TenantUser::create([
                    'public_id' => (string) Str::uuid(),
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'status' => 'active',
                    'must_change_password' => true,
                    'activated_at' => now(),
                ]);
            }

            $user->roles()->syncWithoutDetaching([$role->id]);
        } finally {
            DB::purge('tenant');
        }
    }

    public function addDomain(Request $request, College $college)
    {
        $data = $request->validate([
            'hostname' => [
                'required', 'string', 'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/i',
                Rule::unique('central.college_domains', 'hostname'),
            ],
            'type' => ['required', 'in:subdomain,custom_domain'],
            'is_primary' => ['nullable', 'boolean'],
            'verify_now' => ['nullable', 'boolean'],
        ]);

        $hostname = Str::lower(trim($data['hostname']));
        $isLocalDomain = app()->environment('local') && str_ends_with($hostname, '.localhost');
        $shouldVerify = $request->boolean('verify_now') || $isLocalDomain;
        $token = Str::random(48);

        if ($request->boolean('is_primary')) {
            $college->domains()->update(['is_primary' => false]);
        }

        $domain = CollegeDomain::create([
            'college_id' => $college->id,
            'hostname' => $hostname,
            'type' => $data['type'],
            'verification_token' => $token,
            'is_primary' => $request->boolean('is_primary') || $college->domains()->count() === 0,
            'tls_status' => 'pending',
            'verified_at' => $shouldVerify ? now() : null,
        ]);

        if ($shouldVerify && in_array($college->status, ['pending', 'provisioning'], true)) {
            $college->update([
                'status' => 'active',
                'activated_at' => $college->activated_at ?? now(),
            ]);
        }

        DB::connection('central')->table('platform_audit_logs')->insert([
            'college_id' => $college->id,
            'actor_type' => 'super_admin',
            'actor_id' => Auth::guard('platform')->id(),
            'action' => 'college.domain_added',
            'subject_type' => CollegeDomain::class,
            'subject_id' => (string) $domain->id,
            'metadata' => json_encode(['hostname' => $domain->hostname, 'verified' => $shouldVerify]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $msg = "Domain {$domain->hostname} added to {$college->name}.";
        if (!$shouldVerify) {
            $msg .= " DNS verification required: TXT record '_nexus-verification.{$domain->hostname}' = 'nexus-verification={$token}'.";
        }

        return back()->with('success', $msg);
    }

    public function quickVerifyDomain(Request $request, College $college, CollegeDomain $domain)
    {
        abort_unless((int) $domain->college_id === (int) $college->id, 404);

        $domain->update(['verified_at' => now()]);

        if (in_array($college->status, ['pending', 'provisioning'], true)) {
            $college->update([
                'status' => 'active',
                'activated_at' => $college->activated_at ?? now(),
            ]);
        }

        DB::connection('central')->table('platform_audit_logs')->insert([
            'college_id' => $college->id,
            'actor_type' => 'super_admin',
            'actor_id' => Auth::guard('platform')->id(),
            'action' => 'college.domain_quick_verified',
            'subject_type' => CollegeDomain::class,
            'subject_id' => (string) $domain->id,
            'metadata' => json_encode(['hostname' => $domain->hostname]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Domain {$domain->hostname} has been manually verified and approved.");
    }

    public function setPrimaryDomain(College $college, CollegeDomain $domain)
    {
        abort_unless((int) $domain->college_id === (int) $college->id, 404);

        $college->domains()->update(['is_primary' => false]);
        $domain->update(['is_primary' => true]);

        return back()->with('success', "Domain {$domain->hostname} is now set as the primary domain for {$college->name}.");
    }

    public function deleteDomain(College $college, CollegeDomain $domain)
    {
        abort_unless((int) $domain->college_id === (int) $college->id, 404);

        if ($college->domains()->count() <= 1 && $college->status === 'active') {
            return back()->withErrors([
                'domain' => 'Cannot remove the only domain of an active college. Add another domain first.',
            ]);
        }

        $hostname = $domain->hostname;
        $domain->delete();

        // If primary was deleted, assign primary to remaining domain
        if ($domain->is_primary && $remaining = $college->domains()->first()) {
            $remaining->update(['is_primary' => true]);
        }

        return back()->with('success', "Domain {$hostname} removed from college.");
    }

    public function seedDemo(Request $request, College $college)
    {
        try {
            Artisan::call('nexus:seed-demo-college', ['slug' => $college->slug]);
            $college->update(['is_demo' => true]);

            DB::connection('central')->table('platform_audit_logs')->insert([
                'college_id' => $college->id,
                'actor_type' => 'super_admin',
                'actor_id' => Auth::guard('platform')->id(),
                'action' => 'college.demo_seeded',
                'subject_type' => College::class,
                'subject_id' => (string) $college->id,
                'metadata' => json_encode(['slug' => $college->slug, 'users_seeded' => '~1000']),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return back()->with('success', "Mock data (~1,000 students, faculty, timetables, and fee challans) successfully seeded into {$college->name}!");
        } catch (Throwable $e) {
            return back()->withErrors([
                'seed' => 'Seeding failed: ' . $e->getMessage(),
            ]);
        }
    }

    public function verifyDomain(Request $request, College $college, CollegeDomain $domain)
    {
        abort_unless((int) $domain->college_id === (int) $college->id, 404);

        if ($domain->verified_at) {
            return back()->with('success', 'This domain is already verified.');
        }

        // Allow superadmin bypass for local or force parameter
        if (app()->environment('local') || $request->boolean('force') || str_ends_with($domain->hostname, '.localhost')) {
            return $this->quickVerifyDomain($request, $college, $domain);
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
                'domain' => "DNS TXT verification was not found for {$recordName}. Expected: {$expected}",
            ]);
        }

        return $this->quickVerifyDomain($request, $college, $domain);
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
