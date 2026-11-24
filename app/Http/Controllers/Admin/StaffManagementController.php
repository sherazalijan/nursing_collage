<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\LeaveType;
use App\Models\StaffAttendance;
use App\Models\StaffLeaveRequest;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffManagementController extends Controller
{
    public function index()
    {
        return view('admin.hr.index', [
            'staff' => StaffProfile::with([
                'user', 'department',
            ])->latest()->get(),

            'users' => TenantUser::where('status', 'active')
                ->whereHas('roles', fn ($query) => $query->whereIn('slug', [
                    'teacher', 'accountant', 'librarian', 'hr',
                    'examination_controller', 'clinical_instructor',
                    'hospital_coordinator', 'principal',
                ]))
                ->whereDoesntHave('staffProfile')
                ->orderBy('name')->get(),

            'departments' => Department::orderBy('name')->get(),

            'attendances' => StaffAttendance::with('staff.user')
                ->whereDate('attendance_date', today())
                ->latest()->get(),

            'leaveRequests' => StaffLeaveRequest::with([
                'staff.user', 'leaveType',
            ])->latest()->get(),
        ]);
    }

    public function createProfile(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:tenant.users,id', 'unique:tenant.staff_profiles,user_id'],
            'department_id' => ['nullable', 'exists:tenant.departments,id'],
            'employee_number' => ['required', 'string', 'max:80', 'unique:tenant.staff_profiles,employee_number'],
            'designation' => ['nullable', 'string', 'max:150'],
            'highest_qualification' => ['nullable', 'string', 'max:190'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,visiting'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:40'],
        ]);

        $user = TenantUser::whereKey($data['user_id'])
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', [
                'teacher', 'accountant', 'librarian', 'hr',
                'examination_controller', 'clinical_instructor',
                'hospital_coordinator', 'principal',
            ]))->firstOrFail();

        StaffProfile::create([
            ...$data,
            'status' => 'active',
        ]);

        return back()->with('status', "Staff profile created for {$user->name}.");
    }

    public function recordAttendance(Request $request)
    {
        $data = $request->validate([
            'staff_profile_id' => ['required', 'exists:tenant.staff_profiles,id'],
            'attendance_date' => ['required', 'date'],
            'shift' => ['required', 'string', 'max:40'],
            'status' => ['required', 'in:present,absent,late,half_day,leave,holiday'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        if (
            !empty($data['check_in']) &&
            !empty($data['check_out']) &&
            $data['check_out'] < $data['check_in']
        ) {
            throw ValidationException::withMessages([
                'check_out' => 'Check-out cannot be earlier than check-in.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($data) {
            $profile = StaffProfile::query()
                ->lockForUpdate()
                ->findOrFail($data['staff_profile_id']);

            if ($profile->status !== 'active') {
                throw ValidationException::withMessages([
                    'staff_profile_id' => 'Attendance cannot be recorded for an inactive staff profile.',
                ]);
            }

            StaffAttendance::updateOrCreate(
                [
                    'staff_profile_id' => $profile->id,
                    'attendance_date' => $data['attendance_date'],
                    'shift' => $data['shift'],
                ],
                [
                    'status' => $data['status'],
                    'check_in' => $data['check_in'] ?? null,
                    'check_out' => $data['check_out'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                    'recorded_by' => auth('tenant')->id(),
                ]
            );
        });

        return back()->with('status', 'Staff attendance recorded.');
    }

    public function reviewLeave(
        Request $request,
        StaffLeaveRequest $leaveRequest
    ) {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:1500'],
        ]);

        DB::connection('tenant')->transaction(function () use ($leaveRequest, $data) {
            $lockedRequest = StaffLeaveRequest::query()
                ->lockForUpdate()
                ->findOrFail($leaveRequest->id);

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Only pending leave requests can be reviewed.',
                ]);
            }

            $lockedRequest->update([
                'status' => $data['decision'],
                'review_note' => $data['review_note'] ?? null,
                'reviewed_by' => auth('tenant')->id(),
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('status', 'Leave request ' . $data['decision'] . '.');
    }
}
