<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentStudentLink;
use App\Models\Student;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentAccessController extends Controller
{
    public function index()
    {
        $parents = TenantUser::whereHas(
            'roles',
            fn ($query) => $query->where('slug', 'parent')
        )->orderBy('name')->get();

        $students = Student::with(['user', 'identifiers'])
            ->orderBy('id')->get();

        $links = ParentStudentLink::with([
            'parent',
            'student.user',
            'approver',
        ])->latest()->get();

        return view('admin.parents.index', compact(
            'parents',
            'students',
            'links'
        ));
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

            // A user who already has a student profile cannot be linked
            // as their own parent account.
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
