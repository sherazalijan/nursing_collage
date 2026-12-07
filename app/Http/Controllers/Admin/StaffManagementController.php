<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiometricDevice;
use App\Models\Department;
use App\Models\StaffAttendance;
use App\Models\StaffLeaveRequest;
use App\Models\StaffPayroll;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffManagementController extends Controller
{
    public function index(Request $request)
    {
        $selectedDate = $request->query('date', today()->toDateString());

        $staff = StaffProfile::with([
            'user', 'department',
        ])->latest()->get();

        $activeStaff = $staff->where('status', 'active')->values();

        $attendances = StaffAttendance::with('staff.user')
            ->whereDate('attendance_date', $selectedDate)
            ->latest()->get();

        return view('admin.hr.index', [
            'staff' => $staff,
            'activeStaff' => $activeStaff,
            'selectedDate' => $selectedDate,
            'todayAttendanceByStaff' => $attendances->keyBy('staff_profile_id'),
            'biometricDevicesCount' => BiometricDevice::where('status', 'online')->count(),

            'users' => TenantUser::where('status', 'active')
                ->whereHas('roles', fn ($query) => $query->whereIn('slug', [
                    'teacher', 'accountant', 'librarian', 'hr',
                    'examination_controller', 'clinical_instructor',
                    'hospital_coordinator', 'principal',
                ]))
                ->whereDoesntHave('staffProfile')
                ->orderBy('name')->get(),

            'departments' => Department::orderBy('name')->get(),
            'attendances' => $attendances,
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
            'basic_salary' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'allowances' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deductions' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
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
            'basic_salary' => $data['basic_salary'] ?? 0,
            'allowances' => $data['allowances'] ?? 0,
            'deductions' => $data['deductions'] ?? 0,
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
            ! empty($data['check_in']) &&
            ! empty($data['check_out']) &&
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

    /**
     * Save manual P/A/L switch attendance for all active faculty & staff at once.
     */
    public function recordBulkAttendance(Request $request)
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'shift' => ['nullable', 'in:day,evening,night'],
            'records' => ['required', 'array', 'min:1'],
            'records.*' => ['required', 'in:present,absent,late,half_day,leave,holiday'],
        ]);

        $shift = $data['shift'] ?? 'day';
        $saved = 0;

        DB::connection('tenant')->transaction(function () use ($data, $shift, &$saved) {
            $activeStaff = StaffProfile::where('status', 'active')
                ->whereIn('id', array_keys($data['records']))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($data['records'] as $staffId => $status) {
                $profile = $activeStaff->get((int) $staffId);
                if (! $profile) {
                    continue;
                }

                $existing = StaffAttendance::where('staff_profile_id', $profile->id)
                    ->whereDate('attendance_date', $data['attendance_date'])
                    ->where('shift', $shift)
                    ->first();

                StaffAttendance::updateOrCreate(
                    [
                        'staff_profile_id' => $profile->id,
                        'attendance_date' => $data['attendance_date'],
                        'shift' => $shift,
                    ],
                    [
                        'status' => $status,
                        'check_in' => $existing?->check_in ?? (in_array($status, ['present', 'late'], true) ? now()->format('H:i:s') : null),
                        'check_out' => $existing?->check_out,
                        'recorded_via' => $existing?->recorded_via === 'biometric' ? 'biometric' : 'manual',
                        'biometric_device_id' => $existing?->biometric_device_id,
                        'recorded_by' => auth('tenant')->id(),
                    ]
                );
                $saved++;
            }
        });

        return redirect()
            ->route('tenant.hr.index', ['date' => $data['attendance_date']])
            ->with('status', "Faculty attendance saved for {$saved} staff member(s).");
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

        return back()->with('status', 'Leave request '.$data['decision'].'.');
    }

    /**
     * Display the HR payroll dashboard for the selected month.
     */
    public function payroll(Request $request)
    {
        $data = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $month = $data['month'] ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $staff = StaffProfile::with(['user', 'department'])
            ->where('status', 'active')
            ->orderBy('employee_number')
            ->get();

        $payrolls = StaffPayroll::with(['staff.user', 'staff.department', 'processor'])
            ->where('payroll_month', $month)
            ->orderBy('id')
            ->get();

        $payrollsByStaff = $payrolls->keyBy('staff_profile_id');

        [$attendancesByStaff, $unpaidLeavesByStaff] = $this->loadMonthAdjustments(
            $staff->pluck('id'),
            $monthStart,
            $monthEnd
        );

        $attendancePreviews = $staff->mapWithKeys(function (StaffProfile $profile) use (
            $attendancesByStaff,
            $unpaidLeavesByStaff,
            $monthStart,
            $monthEnd
        ) {
            return [
                $profile->id => $this->summarizeMonthAttendance(
                    $attendancesByStaff->get($profile->id, collect()),
                    $unpaidLeavesByStaff->get($profile->id, collect()),
                    $monthStart,
                    $monthEnd
                ),
            ];
        });

        $summary = [
            'active_staff' => $staff->count(),
            'processed_count' => $payrolls->count(),
            'paid_count' => $payrolls->where('status', 'paid')->count(),
            'total_gross' => round((float) $payrolls->sum('gross_salary'), 2),
            'total_deductions' => round((float) $payrolls->sum('total_deductions'), 2),
            'total_net' => round((float) $payrolls->sum('net_salary'), 2),
        ];

        return view('admin.hr.payroll', [
            'month' => $month,
            'monthLabel' => $monthStart->format('F Y'),
            'staff' => $staff,
            'payrolls' => $payrolls,
            'payrollsByStaff' => $payrollsByStaff,
            'attendancePreviews' => $attendancePreviews,
            'summary' => $summary,
        ]);
    }

    /**
     * Calculate and record monthly salaries for active staff members.
     */
    public function processPayroll(Request $request)
    {
        $data = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'staff_profile_id' => ['nullable', 'integer', 'exists:tenant.staff_profiles,id'],
            'basic_salary' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'allowances' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deductions' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'salaries' => ['nullable', 'array'],
            'salaries.*.basic_salary' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'salaries.*.allowances' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'salaries.*.deductions' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $month = $data['month'] ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $processedCount = 0;
        $skippedPaidCount = 0;

        DB::connection('tenant')->transaction(function () use (
            $data,
            $month,
            $monthStart,
            $monthEnd,
            &$processedCount,
            &$skippedPaidCount
        ) {
            $query = StaffProfile::query()->lockForUpdate();

            if (! empty($data['staff_profile_id'])) {
                $profile = $query->findOrFail($data['staff_profile_id']);

                if ($profile->status !== 'active') {
                    throw ValidationException::withMessages([
                        'staff_profile_id' => 'Payroll cannot be processed for an inactive staff profile.',
                    ]);
                }

                $profiles = collect([$profile]);
            } else {
                $profiles = $query->where('status', 'active')->orderBy('id')->get();
            }

            if ($profiles->isEmpty()) {
                throw ValidationException::withMessages([
                    'payroll' => 'No active staff profiles exist to process payroll.',
                ]);
            }

            [$attendancesByStaff, $unpaidLeavesByStaff] = $this->loadMonthAdjustments(
                $profiles->pluck('id'),
                $monthStart,
                $monthEnd
            );

            foreach ($profiles as $profile) {
                $rowSalary = $data['salaries'][$profile->id] ?? null;

                if (is_array($rowSalary)) {
                    $basicSalary = (float) ($rowSalary['basic_salary'] ?? $profile->basic_salary ?? 0);
                    $allowances = (float) ($rowSalary['allowances'] ?? $profile->allowances ?? 0);
                    $otherDeductions = (float) ($rowSalary['deductions'] ?? $profile->deductions ?? 0);

                    $profile->update([
                        'basic_salary' => $basicSalary,
                        'allowances' => $allowances,
                        'deductions' => $otherDeductions,
                    ]);
                } elseif (
                    ! empty($data['staff_profile_id']) &&
                    (
                        array_key_exists('basic_salary', $data) ||
                        array_key_exists('allowances', $data) ||
                        array_key_exists('deductions', $data)
                    )
                ) {
                    $basicSalary = (float) ($data['basic_salary'] ?? $profile->basic_salary ?? 0);
                    $allowances = (float) ($data['allowances'] ?? $profile->allowances ?? 0);
                    $otherDeductions = (float) ($data['deductions'] ?? $profile->deductions ?? 0);

                    $profile->update([
                        'basic_salary' => $basicSalary,
                        'allowances' => $allowances,
                        'deductions' => $otherDeductions,
                    ]);
                } else {
                    $basicSalary = (float) ($profile->basic_salary ?? 0);
                    $allowances = (float) ($profile->allowances ?? 0);
                    $otherDeductions = (float) ($profile->deductions ?? 0);
                }

                $existing = StaffPayroll::query()
                    ->where('staff_profile_id', $profile->id)
                    ->where('payroll_month', $month)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->status === 'paid') {
                    $skippedPaidCount++;

                    continue;
                }

                $calculation = $this->calculateMonthlySalary(
                    $basicSalary,
                    $allowances,
                    $otherDeductions,
                    $attendancesByStaff->get($profile->id, collect()),
                    $unpaidLeavesByStaff->get($profile->id, collect()),
                    $monthStart,
                    $monthEnd
                );

                StaffPayroll::updateOrCreate(
                    [
                        'staff_profile_id' => $profile->id,
                        'payroll_month' => $month,
                    ],
                    [
                        ...$calculation,
                        'status' => 'processed',
                        'notes' => $data['notes'] ?? null,
                        'processed_by' => Auth::guard('tenant')->id(),
                        'processed_at' => now(),
                    ]
                );

                $processedCount++;
            }
        });

        $message = "Payroll processed for {$processedCount} staff member(s) for {$monthStart->format('F Y')}.";
        if ($skippedPaidCount > 0) {
            $message .= " {$skippedPaidCount} already-paid record(s) were left unchanged.";
        }

        return redirect()
            ->route('tenant.hr.payroll', ['month' => $month])
            ->with('status', $message);
    }

    /**
     * Mark a processed payroll record as paid.
     */
    public function markPayrollPaid(StaffPayroll $payroll)
    {
        DB::connection('tenant')->transaction(function () use ($payroll) {
            $locked = StaffPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if ($locked->status === 'paid') {
                throw ValidationException::withMessages([
                    'payroll' => 'This payroll record has already been marked as paid.',
                ]);
            }

            $locked->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        });

        return redirect()
            ->route('tenant.hr.payroll', ['month' => $payroll->payroll_month])
            ->with('status', 'Payroll marked as paid.');
    }

    /**
     * Generate and download a PDF payslip for a staff member and month (YYYY-MM).
     */
    public function payslip(int $staffId, string $month)
    {
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1, 422, 'Invalid payroll month format.');

        $staff = StaffProfile::with(['user', 'department'])->findOrFail($staffId);
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $payroll = StaffPayroll::with('processor')
            ->where('staff_profile_id', $staff->id)
            ->where('payroll_month', $month)
            ->first();

        if (! $payroll) {
            [$attendancesByStaff, $unpaidLeavesByStaff] = $this->loadMonthAdjustments(
                collect([$staff->id]),
                $monthStart,
                $monthEnd
            );

            $calculation = $this->calculateMonthlySalary(
                (float) ($staff->basic_salary ?? 0),
                (float) ($staff->allowances ?? 0),
                (float) ($staff->deductions ?? 0),
                $attendancesByStaff->get($staff->id, collect()),
                $unpaidLeavesByStaff->get($staff->id, collect()),
                $monthStart,
                $monthEnd
            );

            $payroll = new StaffPayroll([
                'staff_profile_id' => $staff->id,
                'payroll_month' => $month,
                ...$calculation,
                'status' => 'provisional',
            ]);
        }

        $pdf = Pdf::loadView('admin.hr.payslip', [
            'college' => request()->attributes->get('tenant'),
            'staff' => $staff,
            'payroll' => $payroll,
            'month' => $month,
            'monthLabel' => $monthStart->format('F Y'),
        ]);

        return $pdf->download("payslip-{$staff->employee_number}-{$month}.pdf");
    }

    /**
     * Load attendance and approved unpaid leave records for a set of staff across a month.
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function loadMonthAdjustments(Collection $staffIds, Carbon $monthStart, Carbon $monthEnd): array
    {
        if ($staffIds->isEmpty()) {
            return [collect(), collect()];
        }

        $attendances = StaffAttendance::query()
            ->whereIn('staff_profile_id', $staffIds)
            ->whereBetween('attendance_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy('staff_profile_id');

        $unpaidLeaves = StaffLeaveRequest::with('leaveType')
            ->whereIn('staff_profile_id', $staffIds)
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $monthEnd->toDateString())
            ->whereDate('to_date', '>=', $monthStart->toDateString())
            ->whereHas('leaveType', fn ($q) => $q->where('is_paid', false))
            ->get()
            ->groupBy('staff_profile_id');

        return [$attendances, $unpaidLeaves];
    }

    /**
     * Summarize absent days, half days, and non-overlapping unpaid leave days for a month.
     *
     * @return array{working_days: int, absent_days: float, half_days: float, unpaid_leave_days: float}
     */
    private function summarizeMonthAttendance(
        Collection $attendances,
        Collection $unpaidLeaves,
        Carbon $monthStart,
        Carbon $monthEnd
    ): array {
        $absentDates = $attendances
            ->where('status', 'absent')
            ->map(fn ($record) => $record->attendance_date->toDateString())
            ->unique()
            ->values();

        $halfDayDates = $attendances
            ->where('status', 'half_day')
            ->map(fn ($record) => $record->attendance_date->toDateString())
            ->reject(fn ($date) => $absentDates->contains($date))
            ->unique()
            ->values();

        $unpaidLeaveDates = collect();
        foreach ($unpaidLeaves as $leave) {
            $overlapStart = $leave->from_date->copy()->max($monthStart);
            $overlapEnd = $leave->to_date->copy()->min($monthEnd);

            foreach (CarbonPeriod::create($overlapStart, $overlapEnd) as $day) {
                $dateKey = $day->toDateString();
                if (! $absentDates->contains($dateKey) && ! $halfDayDates->contains($dateKey)) {
                    $unpaidLeaveDates->push($dateKey);
                }
            }
        }

        return [
            'working_days' => $monthStart->daysInMonth,
            'absent_days' => (float) $absentDates->count(),
            'half_days' => (float) $halfDayDates->count(),
            'unpaid_leave_days' => (float) $unpaidLeaveDates->unique()->count(),
        ];
    }

    /**
     * Compute gross salary, attendance deductions, and net payable salary for a month.
     */
    private function calculateMonthlySalary(
        float $basicSalary,
        float $allowances,
        float $otherDeductions,
        Collection $attendances,
        Collection $unpaidLeaves,
        Carbon $monthStart,
        Carbon $monthEnd
    ): array {
        $attendanceSummary = $this->summarizeMonthAttendance(
            $attendances,
            $unpaidLeaves,
            $monthStart,
            $monthEnd
        );

        $workingDays = max(1, $attendanceSummary['working_days']);
        $deductibleDays = min(
            (float) $workingDays,
            $attendanceSummary['absent_days']
            + ($attendanceSummary['half_days'] * 0.5)
            + $attendanceSummary['unpaid_leave_days']
        );

        $dailyRate = $basicSalary > 0 ? ($basicSalary / $workingDays) : 0.0;
        $attendanceDeduction = round(min($basicSalary, $dailyRate * $deductibleDays), 2);
        $grossSalary = round($basicSalary + $allowances, 2);
        $totalDeductions = round($attendanceDeduction + $otherDeductions, 2);
        $netSalary = max(0.0, round($grossSalary - $totalDeductions, 2));

        return [
            'working_days' => $workingDays,
            'basic_salary' => round($basicSalary, 2),
            'allowances' => round($allowances, 2),
            'gross_salary' => $grossSalary,
            'absent_days' => $attendanceSummary['absent_days'],
            'half_days' => $attendanceSummary['half_days'],
            'unpaid_leave_days' => $attendanceSummary['unpaid_leave_days'],
            'attendance_deduction' => $attendanceDeduction,
            'other_deductions' => round($otherDeductions, 2),
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
        ];
    }
}
