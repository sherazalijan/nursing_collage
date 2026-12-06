<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentStudentLink;
use App\Models\Student;
use App\Models\TenantUser;
use App\Services\Tenancy\ParentAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentAccessController extends Controller
{
    public function index(Request $request)
    {
        $totalStudents = Student::count();
        $linkedCount = ParentStudentLink::where('status', 'approved')
            ->distinct('student_id')
            ->count('student_id');
        $unlinkedCount = max(0, $totalStudents - $linkedCount);
        $totalParents = TenantUser::whereHas(
            'roles',
            fn ($query) => $query->where('slug', 'parent')
        )->count();

        $query = ParentStudentLink::with([
            'parent',
            'student.user',
            'student.identifiers',
            'student.program',
            'approver',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $like) {
                $q->whereHas('parent', function ($pq) use ($search, $like) {
                    $pq->where('name', $like, "%{$search}%")
                        ->orWhere('username', $like, "%{$search}%")
                        ->orWhere('phone', $like, "%{$search}%");
                })->orWhereHas('student.user', function ($sq) use ($search, $like) {
                    $sq->where('name', $like, "%{$search}%")
                        ->orWhere('username', $like, "%{$search}%");
                })->orWhereHas('student.identifiers', function ($iq) use ($search, $like) {
                    $iq->where('value', $like, "%{$search}%");
                });
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $links = $query->latest()->paginate(25)->withQueryString();

        $parents = TenantUser::whereHas(
            'roles',
            fn ($query) => $query->where('slug', 'parent')
        )->orderBy('name')->take(100)->get();

        $students = Student::with(['user', 'identifiers'])
            ->orderBy('id')->take(100)->get();

        return view('admin.parents.index', compact(
            'parents',
            'students',
            'links',
            'totalStudents',
            'linkedCount',
            'unlinkedCount',
            'totalParents'
        ));
    }

    public function autoLinkAll(Request $request, ParentAccessService $service)
    {
        $approverId = auth('tenant')->id();
        $count = $service->autoProvisionAllStudents($approverId);

        return back()->with('status', "Automatic parent provisioning complete! {$count} student accounts were linked with approved parent portal access.");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'parent_user_id' => ['required', 'integer', 'exists:tenant.users,id'],
            'student_id' => ['required', 'integer', 'exists:tenant.students,id'],
            'relationship' => ['required', 'string', 'max:50'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data) {
            $parent = TenantUser::query()
                ->lockForUpdate()
                ->findOrFail($data['parent_user_id']);

            if (
                $parent->status !== 'active' ||
                !$parent->roles()->where('slug', 'parent')->exists()
            ) {
                throw ValidationException::withMessages([
                    'parent_user_id' => 'Select an active parent-role account.',
                ]);
            }

            if ($parent->student()->exists()) {
                throw ValidationException::withMessages([
                    'parent_user_id' => 'A student account cannot also be used as the parent account.',
                ]);
            }

            $student = Student::with('user')
                ->lockForUpdate()
                ->findOrFail($data['student_id']);

            if ((int) $student->user_id === (int) $parent->id) {
                throw ValidationException::withMessages([
                    'student_id' => 'A parent cannot be linked to their own student account.',
                ]);
            }

            if (!$student->user || $student->user->status !== 'active') {
                throw ValidationException::withMessages([
                    'student_id' => 'The selected student account is not active.',
                ]);
            }

            ParentStudentLink::updateOrCreate(
                [
                    'parent_user_id' => $parent->id,
                    'student_id' => $student->id,
                ],
                [
                    'relationship' => $data['relationship'],
                    'status' => 'approved',
                    'approved_by' => auth('tenant')->id(),
                    'approved_at' => now(),
                ]
            );
        });

        return back()->with('status', 'Parent access approved.');
    }

    public function revoke(ParentStudentLink $link)
    {
        DB::connection('tenant')->transaction(function () use ($link) {
            $lockedLink = ParentStudentLink::query()
                ->lockForUpdate()
                ->findOrFail($link->id);

            $lockedLink->update(['status' => 'revoked']);
        });

        return back()->with('status', 'Parent access revoked.');
    }
}
