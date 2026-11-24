<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use App\Models\StaffLeaveRequest;
use App\Models\StaffProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StaffLeaveController extends Controller
{
    public function index()
    {
        $profile = StaffProfile::where(
            'user_id',
            auth('tenant')->id()
        )->firstOrFail();

        return view('portal.hr.leave', [
            'profile' => $profile,
            'leaveTypes' => LeaveType::where('status', true)->orderBy('name')->get(),
            'requests' => $profile->leaveRequests()
                ->with('leaveType', 'reviewer')
                ->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $profile = StaffProfile::where(
            'user_id',
            auth('tenant')->id()
        )->firstOrFail();

        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:tenant.leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $start = Carbon::parse($data['from_date']);
        $end = Carbon::parse($data['to_date']);
        $days = $start->diffInDays($end) + 1;

        $overlap = $profile->leaveRequests()
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('from_date', '<=', $data['to_date'])
            ->whereDate('to_date', '>=', $data['from_date'])
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'from_date' => 'These dates overlap an existing pending or approved leave request.',
            ]);
        }

        StaffLeaveRequest::create([
            'staff_profile_id' => $profile->id,
            'leave_type_id' => $data['leave_type_id'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
            'days' => $days,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return back()->with('status', 'Leave request submitted for HR approval.');
    }
}
