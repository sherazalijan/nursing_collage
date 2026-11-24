<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentStudentLink;
use App\Models\Student;
use App\Models\TenantUser;
use Illuminate\Http\Request;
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

        $parent = TenantUser::whereKey($data['parent_user_id'])
            ->whereHas('roles', fn ($query) =>
                $query->where('slug', 'parent')
            )->first();

        if (!$parent || !$parent->student()->doesntExist()) {
            // A parent must be an actual parent-role account, not a student account.
            if (!$parent) {
                throw ValidationException::withMessages([
                    'parent_user_id' => 'Select a valid parent account.',
                ]);
            }
        }

        $link = ParentStudentLink::updateOrCreate(
            [
                'parent_user_id' => $parent->id,
                'student_id' => $data['student_id'],
            ],
            [
                'relationship' => $data['relationship'],
                'status' => 'approved',
                'approved_by' => auth('tenant')->id(),
                'approved_at' => now(),
            ]
        );

        return back()->with('status', 'Parent access approved.');
    }

    public function revoke(ParentStudentLink $link)
    {
        $link->update(['status' => 'revoked']);

        return back()->with('status', 'Parent access revoked.');
    }
}
