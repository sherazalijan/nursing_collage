<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('tenant')->user();
        $roles = $user->roles()->pluck('slug')->all();

        $isAdmin = in_array('college_admin', $roles, true);
        $metrics = $isAdmin ? $this->collegeMetrics() : [];
        $roleMetrics = $this->roleMetrics($user, $roles);
        $roleQuickActions = $this->roleQuickActions($roles);

        $monthly = $isAdmin ? $this->monthlyCollections() : [];
        $maxMonthly = max([
            1,
            ...array_map(fn ($row) => abs($row['amount']), $monthly),
        ]);

        return view('tenant.dashboard', [
            'college' => $request->attributes->get('tenant'),
            'user' => $user,
            'roles' => $roles,
            'isAdmin' => $isAdmin,
            'metrics' => $metrics,
            'roleMetrics' => $roleMetrics,
            'roleQuickActions' => $roleQuickActions,
            'monthlyCollections' => $monthly,
            'maxMonthlyCollection' => $maxMonthly,
            'hasStaffProfile' => $this->hasTable('staff_profiles')
                && DB::connection('tenant')->table('staff_profiles')
                    ->where('user_id', $user->id)->exists(),
        ]);
    }

    private function hasTable(string $table): bool
    {
        return Schema::connection('tenant')->hasTable($table);
    }

    private function countRows(string $table, array $filters = []): int
    {
        if (! $this->hasTable($table)) {
            return 0;
        }

        $query = DB::connection('tenant')->table($table);

        foreach ($filters as $column => $value) {
            if (is_array($value)) {
                $query->whereIn($column, $value);
            } else {
                $query->where($column, $value);
            }
        }

        return $query->count();
    }

    private function collegeMetrics(): array
    {
        $db = DB::connection('tenant');

        $students = $this->countRows('students');
        $staff = $this->countRows('staff_profiles');
        $programs = $this->countRows('programs');
        $courses = $this->countRows('course_offerings');

        $gross = 0.0;
        $refunds = 0.0;
        $outstanding = 0.0;
        $billed = 0.0;

        if ($this->hasTable('fee_payments')) {
            $gross = (float) $db->table('fee_payments')
                ->where('status', 'posted')->sum('amount');
        }

        if ($this->hasTable('fee_refunds') && $this->hasTable('fee_payments')) {
            $refunds = (float) $db->table('fee_refunds as r')
                ->join('fee_payments as p', 'p.id', '=', 'r.fee_payment_id')
                ->where('r.status', 'approved')
                ->where('p.status', 'posted')
                ->sum('r.amount');
        }

        if ($this->hasTable('fee_invoices')) {
            $billed = (float) $db->table('fee_invoices')->sum('total_amount');

            $payments = $db->table('fee_payments')
                ->select('fee_invoice_id')
                ->selectRaw('SUM(amount) AS gross_paid')
                ->where('status', 'posted')
                ->groupBy('fee_invoice_id');

            $invoiceQuery = $db->table('fee_invoices AS i')
                ->leftJoinSub($payments, 'p', function ($join) {
                    $join->on('p.fee_invoice_id', '=', 'i.id');
                });

            if ($this->hasTable('fee_refunds')) {
                $refundTotals = $db->table('fee_refunds AS r')
                    ->join('fee_payments AS fp', 'fp.id', '=', 'r.fee_payment_id')
                    ->where('r.status', 'approved')
                    ->where('fp.status', 'posted')
                    ->groupBy('fp.fee_invoice_id')
                    ->selectRaw('fp.fee_invoice_id, SUM(r.amount) AS refunded');

                $invoiceQuery->leftJoinSub($refundTotals, 'r', function ($join) {
                    $join->on('r.fee_invoice_id', '=', 'i.id');
                });

                $refundExpression = 'COALESCE(r.refunded, 0)';
            } else {
                $refundExpression = '0';
            }

            $balanceExpr = "(i.total_amount - COALESCE(p.gross_paid, 0) + {$refundExpression})";
            $outstanding = (float) $invoiceQuery
                ->selectRaw(
                    "COALESCE(SUM(CASE WHEN {$balanceExpr} > 0 THEN {$balanceExpr} ELSE 0 END), 0) AS outstanding"
                )
                ->value('outstanding');
        }

        $attendanceSessionIds = [];
        $attendanceTotal = 0;
        $attendancePresent = 0;

        if (
            $this->hasTable('attendance_sessions')
            && $this->hasTable('attendance_records')
        ) {
            $attendanceSessionIds = $db->table('attendance_sessions')
                ->whereDate('attendance_date', today())
                ->pluck('id')->all();

            if ($attendanceSessionIds) {
                $attendanceTotal = $db->table('attendance_records')
                    ->whereIn('attendance_session_id', $attendanceSessionIds)
                    ->count();

                $attendancePresent = $db->table('attendance_records')
                    ->whereIn('attendance_session_id', $attendanceSessionIds)
                    ->whereIn('status', ['present', 'late'])
                    ->count();
            }
        }

        $attendanceRate = $attendanceTotal > 0
            ? round(($attendancePresent / $attendanceTotal) * 100)
            : 0;

        return [
            [
                'label' => 'Students',
                'value' => number_format($students),
                'detail' => 'Registered student records',
                'icon' => '🎓',
                'tone' => 'blue',
                'url' => route('tenant.admin.users.index', ['role' => 'student']),
            ],
            [
                'label' => 'Staff members',
                'value' => number_format($staff),
                'detail' => 'Staff profiles',
                'icon' => '👥',
                'tone' => 'purple',
                'url' => route('tenant.admin.users.index', ['role' => 'teacher']),
            ],
            [
                'label' => 'Academic programs',
                'value' => number_format($programs),
                'detail' => 'Available programs',
                'icon' => '📚',
                'tone' => 'green',
                'url' => route('tenant.admin.academics.index'),
            ],
            [
                'label' => 'Net fee collections',
                'value' => 'PKR '.number_format(max(0, $gross - $refunds), 0),
                'detail' => 'Posted receipts less approved refunds',
                'icon' => '💰',
                'tone' => 'green',
                'url' => route('tenant.finance.index'),
            ],
            [
                'label' => 'Outstanding fees',
                'value' => 'PKR '.number_format($outstanding, 0),
                'detail' => 'Remaining invoice balances',
                'icon' => '🧾',
                'tone' => 'orange',
                'url' => route('tenant.finance.index'),
            ],
            [
                'label' => "Today's attendance",
                'value' => $attendanceRate.'%',
                'detail' => $attendanceTotal.' attendance records',
                'icon' => '📋',
                'tone' => 'blue',
                'url' => route('tenant.attendance.index'),
            ],
            [
                'label' => 'Published results',
                'value' => number_format($this->countRows('course_results', [
                    'status' => 'published',
                ])),
                'detail' => 'Published course results',
                'icon' => '🏆',
                'tone' => 'purple',
                'url' => route('tenant.exams.index'),
            ],
            [
                'label' => 'Clinical rotations',
                'value' => number_format($this->countRows('clinical_rotations', [
                    'status' => 'active',
                ])),
                'detail' => 'Currently active placements',
                'icon' => '🏥',
                'tone' => 'green',
                'url' => route('tenant.clinical.index'),
            ],
            [
                'label' => 'Pending leave requests',
                'value' => number_format($this->countRows('staff_leave_requests', [
                    'status' => 'pending',
                ])),
                'detail' => 'Awaiting HR review',
                'icon' => '🗓️',
                'tone' => 'orange',
                'url' => route('tenant.hr.index'),
            ],
            [
                'label' => 'Overdue library loans',
                'value' => number_format($this->overdueLoans()),
                'detail' => 'Issued books past their due date',
                'icon' => '📖',
                'tone' => 'orange',
                'url' => route('tenant.library.index'),
            ],
            [
                'label' => 'Course offerings',
                'value' => number_format($courses),
                'detail' => 'Configured course offerings',
                'icon' => '📝',
                'tone' => 'blue',
                'url' => route('tenant.admin.academics.classes'),
            ],
        ];
    }

    private function overdueLoans(): int
    {
        if (! $this->hasTable('library_loans')) {
            return 0;
        }

        return DB::connection('tenant')->table('library_loans')
            ->where('status', 'issued')
            ->where('due_at', '<', now())
            ->count();
    }

    private function monthlyCollections(): array
    {
        $db = DB::connection('tenant');
        $start = now()->subMonths(5)->startOfMonth();

        $months = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $months[$month] = 0.0;
        }

        if ($this->hasTable('fee_payments')) {
            $receipts = $db->table('fee_payments')
                ->where('status', 'posted')
                ->where('received_at', '>=', $start)
                ->selectRaw("TO_CHAR(received_at, 'YYYY-MM') AS month, SUM(amount) AS amount")
                ->groupByRaw("TO_CHAR(received_at, 'YYYY-MM')")
                ->get();

            foreach ($receipts as $row) {
                if (array_key_exists($row->month, $months)) {
                    $months[$row->month] += (float) $row->amount;
                }
            }
        }

        if ($this->hasTable('fee_refunds') && $this->hasTable('fee_payments')) {
            $refundRows = $db->table('fee_refunds AS r')
                ->join('fee_payments AS p', 'p.id', '=', 'r.fee_payment_id')
                ->where('r.status', 'approved')
                ->where('p.status', 'posted')
                ->whereNotNull('r.processed_at')
                ->where('r.processed_at', '>=', $start)
                ->selectRaw("TO_CHAR(r.processed_at, 'YYYY-MM') AS month, SUM(r.amount) AS amount")
                ->groupByRaw("TO_CHAR(r.processed_at, 'YYYY-MM')")
                ->get();

            foreach ($refundRows as $row) {
                if (array_key_exists($row->month, $months)) {
                    $months[$row->month] -= (float) $row->amount;
                }
            }
        }

        return collect($months)->map(fn ($amount, $month) => [
            'month' => $month,
            'amount' => round($amount, 2),
        ])->values()->all();
    }

    private function roleMetrics($user, array $roles): array
    {
        $db = DB::connection('tenant');
        $items = [];

        if (in_array('student', $roles, true) && $this->hasTable('students')) {
            $studentId = $db->table('students')
                ->where('user_id', $user->id)->value('id');

            if ($studentId) {
                $items[] = [
                    'label' => 'My invoices',
                    'value' => $this->countRows('fee_invoices', [
                        'student_id' => $studentId,
                    ]),
                    'icon' => '🧾',
                ];
                $items[] = [
                    'label' => 'Published results',
                    'value' => $this->countRows('course_results', [
                        'student_id' => $studentId,
                        'status' => 'published',
                    ]),
                    'icon' => '🏆',
                ];
                $items[] = [
                    'label' => 'Attendance records',
                    'value' => $this->countRows('attendance_records', [
                        'student_id' => $studentId,
                    ]),
                    'icon' => '📋',
                ];
                $items[] = [
                    'label' => 'Clinical log entries',
                    'value' => $this->countRows('clinical_log_entries', [
                        'student_id' => $studentId,
                    ]),
                    'icon' => '🏥',
                ];
            }
        }

        if (in_array('parent', $roles, true)) {
            $items[] = [
                'label' => 'Linked students',
                'value' => $this->countRows('parent_student_links', [
                    'parent_user_id' => $user->id,
                    'status' => 'approved',
                ]),
                'icon' => '👨‍👩‍👧',
            ];
        }

        if (in_array('teacher', $roles, true)) {
            $items[] = [
                'label' => 'Assigned courses',
                'value' => $this->countRows('teacher_assignments', [
                    'teacher_user_id' => $user->id,
                ]),
                'icon' => '📚',
            ];
        }

        if (in_array('clinical_instructor', $roles, true)) {
            $items[] = [
                'label' => 'Assigned clinical sessions',
                'value' => $this->countRows('clinical_rotation_sessions', [
                    'instructor_user_id' => $user->id,
                ]),
                'icon' => '🏥',
            ];
        }

        if (in_array('hospital_coordinator', $roles, true)) {
            $items[] = [
                'label' => 'Active clinical rotations',
                'value' => $this->countRows('clinical_rotations', [
                    'status' => 'active',
                ]),
                'icon' => '🏥',
            ];
            $items[] = [
                'label' => 'Partner hospitals',
                'value' => $this->countRows('hospital_sites'),
                'icon' => '🏨',
            ];
        }

        if (in_array('examination_controller', $roles, true)) {
            $items[] = [
                'label' => 'Awaiting approval',
                'value' => $this->countRows('course_results', [
                    'status' => 'submitted',
                ]),
                'icon' => '📝',
            ];
            $items[] = [
                'label' => 'Ready to publish',
                'value' => $this->countRows('course_results', [
                    'status' => 'approved',
                ]),
                'icon' => '🏆',
            ];
        }

        if (in_array('accountant', $roles, true)) {
            $metrics = $this->collegeMetrics();
            foreach (array_slice($metrics, 3, 2) as $metric) {
                $items[] = [
                    'label' => $metric['label'],
                    'value' => $metric['value'],
                    'icon' => $metric['icon'],
                ];
            }
        }

        if (in_array('hr', $roles, true)) {
            $items[] = [
                'label' => 'Pending leave reviews',
                'value' => $this->countRows('staff_leave_requests', [
                    'status' => 'pending',
                ]),
                'icon' => '🗓️',
            ];
        }

        if (in_array('librarian', $roles, true)) {
            $items[] = [
                'label' => 'Books currently issued',
                'value' => $this->countRows('library_loans', [
                    'status' => 'issued',
                ]),
                'icon' => '📖',
            ];
            $items[] = [
                'label' => 'Overdue loans',
                'value' => $this->overdueLoans(),
                'icon' => '⏰',
            ];
        }

        if (in_array('principal', $roles, true) || in_array('hod', $roles, true) || in_array('inspector', $roles, true)) {
            $items[] = [
                'label' => 'Active students',
                'value' => $this->countRows('students', ['academic_status' => 'active']),
                'icon' => '🎓',
            ];
            $items[] = [
                'label' => 'Academic programs',
                'value' => $this->countRows('programs'),
                'icon' => '📚',
            ];
            $items[] = [
                'label' => 'Published results',
                'value' => $this->countRows('course_results', ['status' => 'published']),
                'icon' => '🏆',
            ];
            $items[] = [
                'label' => 'Departments',
                'value' => $this->countRows('departments'),
                'icon' => '🏛️',
            ];
        }

        return $items;
    }

    private function roleQuickActions(array $roles): array
    {
        $actions = [];

        if (in_array('accountant', $roles, true)) {
            $actions[] = ['label' => 'Manage fee challans', 'icon' => '💳', 'url' => route('tenant.finance.index')];
            $actions[] = ['label' => 'Download fee ledger CSV', 'icon' => '📥', 'url' => route('tenant.finance.reports.export')];
        }

        if (in_array('examination_controller', $roles, true)) {
            $actions[] = ['label' => 'Approve & publish results', 'icon' => '🏆', 'url' => route('tenant.exams.index')];
            $actions[] = ['label' => 'Exam merit analytics', 'icon' => '📊', 'url' => route('tenant.exams.analytics')];
        }

        if (in_array('teacher', $roles, true) || in_array('clinical_instructor', $roles, true)) {
            $actions[] = ['label' => 'Mark attendance', 'icon' => '📋', 'url' => route('tenant.attendance.index')];
            $actions[] = ['label' => 'Quizzes, assignments & marks', 'icon' => '📝', 'url' => route('tenant.exams.index')];
        }

        if (in_array('clinical_instructor', $roles, true) || in_array('hospital_coordinator', $roles, true)) {
            $actions[] = ['label' => 'Clinical placements', 'icon' => '🏥', 'url' => route('tenant.clinical.index')];
        }

        if (in_array('hr', $roles, true)) {
            $actions[] = ['label' => 'Staff & leave requests', 'icon' => '🧑‍💼', 'url' => route('tenant.hr.index')];
            $actions[] = ['label' => 'Monthly payroll', 'icon' => '💵', 'url' => route('tenant.hr.payroll')];
            $actions[] = ['label' => 'Biometric devices', 'icon' => '📟', 'url' => route('tenant.hr.biometric')];
        }

        if (in_array('librarian', $roles, true)) {
            $actions[] = ['label' => 'Library catalog & loans', 'icon' => '📖', 'url' => route('tenant.library.index')];
        }

        if (in_array('principal', $roles, true) || in_array('hod', $roles, true) || in_array('inspector', $roles, true)) {
            $actions[] = ['label' => 'Academic reports', 'icon' => '📊', 'url' => route('tenant.admin.academics.reports')];
            $actions[] = ['label' => 'Attendance analytics', 'icon' => '📈', 'url' => route('tenant.admin.attendance.analytics.index')];
            $actions[] = ['label' => 'Exam analytics', 'icon' => '🏆', 'url' => route('tenant.exams.analytics')];
        }

        if (in_array('student', $roles, true)) {
            $actions[] = ['label' => 'My fee challans', 'icon' => '💰', 'url' => route('tenant.student.finance')];
            $actions[] = ['label' => 'My exam results', 'icon' => '🏆', 'url' => route('tenant.student.results')];
            $actions[] = ['label' => 'My attendance history', 'icon' => '📋', 'url' => route('tenant.student.attendance')];
            $actions[] = ['label' => 'My profile & status', 'icon' => '🪪', 'url' => route('tenant.student.profile')];
        }

        if (in_array('parent', $roles, true)) {
            $actions[] = ['label' => 'Child results, attendance & fees', 'icon' => '👨‍👩‍👧', 'url' => route('tenant.parent.results')];
        }

        return collect($actions)->unique('url')->values()->all();
    }
}
