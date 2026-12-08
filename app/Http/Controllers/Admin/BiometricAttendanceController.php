<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\BiometricDevice;
use App\Models\BiometricPunchLog;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BiometricAttendanceController extends Controller
{
    /**
     * Web UI for HR / College Admin to manage biometric devices and view live punches (Faculty & Students).
     */
    public function index(Request $request)
    {
        $devices = BiometricDevice::withCount('punchLogs')->latest()->get();
        $recentPunches = BiometricPunchLog::with(['staffProfile.user', 'student.user', 'device'])
            ->latest('punched_at')
            ->take(50)
            ->get();

        $staffWithoutBiometric = StaffProfile::with('user')
            ->whereNull('biometric_id')
            ->where('status', 'active')
            ->get();

        $staffWithBiometric = StaffProfile::with('user')
            ->whereNotNull('biometric_id')
            ->where('status', 'active')
            ->orderBy('biometric_id')
            ->get();

        $studentsWithoutBiometric = Student::with(['user', 'identifiers', 'cohort'])
            ->whereNull('biometric_id')
            ->where('academic_status', 'active')
            ->orderBy('id')
            ->get();

        $studentsWithBiometric = Student::with(['user', 'identifiers', 'cohort'])
            ->whereNotNull('biometric_id')
            ->where('academic_status', 'active')
            ->orderBy('biometric_id')
            ->get();

        return view('admin.hr.biometric', [
            'college' => $request->attributes->get('tenant'),
            'devices' => $devices,
            'recentPunches' => $recentPunches,
            'staffWithoutBiometric' => $staffWithoutBiometric,
            'staffWithBiometric' => $staffWithBiometric,
            'studentsWithoutBiometric' => $studentsWithoutBiometric,
            'studentsWithBiometric' => $studentsWithBiometric,
        ]);
    }

    /**
     * Register a new biometric device.
     */
    public function storeDevice(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'device_model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['required', 'string', 'max:100', 'unique:tenant.biometric_devices,serial_number'],
            'ip_address' => ['nullable', 'ip'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'location' => ['nullable', 'string', 'max:190'],
        ]);

        $data['api_key'] = Str::random(40);
        $data['port'] = $data['port'] ?? 4370;
        $data['status'] = 'online';
        $data['last_heartbeat_at'] = now();

        BiometricDevice::create($data);

        return back()->with('status', 'Biometric device registered successfully. Device API Key generated.');
    }

    /**
     * Map a staff member to a biometric machine User ID.
     */
    public function mapStaffBiometric(Request $request)
    {
        $data = $request->validate([
            'staff_profile_id' => ['required', 'exists:tenant.staff_profiles,id'],
            'biometric_id' => ['required', 'string', 'max:50', 'unique:tenant.staff_profiles,biometric_id'],
        ]);

        $staff = StaffProfile::findOrFail($data['staff_profile_id']);
        $staff->update(['biometric_id' => trim($data['biometric_id'])]);

        return back()->with('status', "Mapped {$staff->user->name} to Biometric ID: {$data['biometric_id']}");
    }

    /**
     * Map a student to a biometric machine User ID (fingerprint / face / card).
     */
    public function mapStudentBiometric(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:tenant.students,id'],
            'biometric_id' => ['required', 'string', 'max:50', 'unique:tenant.students,biometric_id'],
        ]);

        $student = Student::with('user')->findOrFail($data['student_id']);
        $student->update(['biometric_id' => trim($data['biometric_id'])]);

        return back()->with('status', "Mapped student {$student->user->name} to Biometric ID: {$data['biometric_id']}");
    }

    /**
     * API endpoint for Biometric Machine push/webhook/agent (supports both Faculty and Students).
     * Authenticated via Header: X-Device-Key or payload api_key.
     */
    public function pushPunches(Request $request): JsonResponse
    {
        $apiKey = trim((string) ($request->header('X-Device-Key') ?? $request->input('api_key', '')));

        if ($apiKey === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing biometric device API key.',
            ], 401);
        }

        $device = BiometricDevice::where('api_key', $apiKey)
            ->where('status', 'online')
            ->first();

        if (! $device) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or inactive biometric device API key.',
            ], 401);
        }

        $device->update([
            'last_heartbeat_at' => now(),
            'ip_address' => $request->ip() ?? $device->ip_address,
        ]);

        $punches = $request->input('punches');

        if (! is_array($punches)) {
            $punches = [
                [
                    'biometric_id' => (string) $request->input('biometric_id'),
                    'punched_at' => $request->input('punched_at') ?? now()->toDateTimeString(),
                    'punch_type' => $request->input('punch_type', 'auto'),
                    'verification_mode' => $request->input('verification_mode', 'fingerprint'),
                ],
            ];
        }

        if (count($punches) > 200) {
            return response()->json([
                'status' => 'error',
                'message' => 'Maximum 200 punches permitted per batch request.',
            ], 422);
        }

        $processed = 0;
        $errors = [];

        foreach ($punches as $index => $punch) {
            $biometricId = trim((string) ($punch['biometric_id'] ?? ''));
            if ($biometricId === '') {
                $errors[] = "Punch #{$index} is missing biometric_id";
                continue;
            }

            $punchedAt = isset($punch['punched_at'])
                ? Carbon::parse($punch['punched_at'])
                : now();

            $staff = StaffProfile::where('biometric_id', $biometricId)->first();
            $student = Student::where('biometric_id', $biometricId)->first();

            DB::connection('tenant')->transaction(function () use ($device, $biometricId, $staff, $student, $punchedAt, $punch) {
                $synced = false;

                $log = BiometricPunchLog::create([
                    'device_id' => $device->id,
                    'biometric_id' => $biometricId,
                    'staff_profile_id' => $staff?->id,
                    'student_id' => $student?->id,
                    'punched_at' => $punchedAt,
                    'punch_type' => $punch['punch_type'] ?? 'auto',
                    'verification_mode' => $punch['verification_mode'] ?? 'fingerprint',
                    'raw_payload' => $punch,
                    'synced_to_attendance' => false,
                ]);

                if ($staff && $staff->status === 'active') {
                    self::processPunchToAttendance($staff, $punchedAt, $device->id, $punch['punch_type'] ?? 'auto');
                    $synced = true;
                }

                if ($student && $student->academic_status === 'active') {
                    if (self::processStudentPunchToAttendance($student, $punchedAt, $device->id) > 0) {
                        $synced = true;
                    }
                }

                if ($synced) {
                    $log->update(['synced_to_attendance' => true]);
                }
            });

            $processed++;
        }

        return response()->json([
            'status' => 'success',
            'processed_count' => $processed,
            'device_recognized' => true,
            'errors' => $errors,
        ]);
    }

    /**
     * Process an individual faculty/staff punch and update daily staff attendance.
     */
    public static function processPunchToAttendance(
        StaffProfile $staff,
        Carbon $punchedAt,
        ?int $deviceId = null,
        string $punchType = 'auto'
    ): void {
        $attendanceDate = $punchedAt->toDateString();
        $time = $punchedAt->format('H:i:s');

        $attendance = StaffAttendance::where('staff_profile_id', $staff->id)
            ->whereDate('attendance_date', $attendanceDate)
            ->where('shift', 'day')
            ->first();

        if (! $attendance) {
            $attendance = new StaffAttendance([
                'staff_profile_id' => $staff->id,
                'attendance_date' => $attendanceDate,
                'shift' => 'day',
            ]);
        }

        if (! $attendance->exists) {
            $status = $punchedAt->format('H:i') > '09:15' ? 'late' : 'present';

            $attendance->status = $status;
            $attendance->check_in = $time;
            $attendance->recorded_via = 'biometric';
            $attendance->biometric_device_id = $deviceId;
            $attendance->remarks = 'Biometric punch recorded';
            $attendance->save();
        } else {
            if ($punchType === 'check_in' || empty($attendance->check_in) || $time < $attendance->check_in) {
                $attendance->check_in = $time;
            } else {
                $attendance->check_out = $time;
            }

            $attendance->recorded_via = 'biometric';
            if ($deviceId) {
                $attendance->biometric_device_id = $deviceId;
            }
            $attendance->save();
        }
    }

    /**
     * Apply a student biometric punch to all matching open class AttendanceSessions on that date.
     */
    public static function processStudentPunchToAttendance(
        Student $student,
        Carbon $punchedAt,
        ?int $deviceId = null
    ): int {
        $sessions = AttendanceSession::with('offering')
            ->whereDate('attendance_date', $punchedAt->toDateString())
            ->where('status', 'open')
            ->get();

        $updatedCount = 0;

        foreach ($sessions as $session) {
            $enrolledIds = AttendanceController::enrolledStudentsForSession($session)->pluck('id')->all();
            if (! in_array($student->id, $enrolledIds, true)) {
                continue;
            }

            if (self::upsertStudentBiometricRecord($session, $student->id, $punchedAt, $deviceId)) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Pull same-day biometric gate/machine punches for all enrolled students into an open class session.
     */
    public static function syncSessionFromBiometricLogs(AttendanceSession $session): int
    {
        if ($session->status !== 'open') {
            return 0;
        }

        $students = AttendanceController::enrolledStudentsForSession($session)
            ->filter(fn ($s) => filled($s->biometric_id));

        if ($students->isEmpty()) {
            return 0;
        }

        $bioIdToStudent = $students->keyBy('biometric_id');
        $logs = BiometricPunchLog::query()
            ->whereIn('biometric_id', $bioIdToStudent->keys()->all())
            ->whereDate('punched_at', $session->attendance_date->toDateString())
            ->orderBy('punched_at')
            ->get();

        $synced = 0;

        foreach ($logs as $log) {
            $student = $bioIdToStudent->get($log->biometric_id);
            if (! $student) {
                continue;
            }

            if (self::upsertStudentBiometricRecord($session, $student->id, $log->punched_at, $log->device_id)) {
                $synced++;
            }

            if (! $log->synced_to_attendance || ! $log->student_id) {
                $log->update([
                    'student_id' => $student->id,
                    'synced_to_attendance' => true,
                ]);
            }
        }

        return $synced;
    }

    private static function upsertStudentBiometricRecord(
        AttendanceSession $session,
        int $studentId,
        Carbon $punchedAt,
        ?int $deviceId = null
    ): bool {
        $existing = AttendanceRecord::query()
            ->where('attendance_session_id', $session->id)
            ->where('student_id', $studentId)
            ->first();

        // Respect explicit manual or QR marks placed by teacher/QR scan.
        if ($existing && in_array($existing->method, ['manual', 'qr'], true)) {
            return false;
        }

        $lateCutoff = Carbon::parse(
            $session->attendance_date->toDateString().' '.$session->starts_at
        )->addMinutes((int) ($session->late_after_minutes ?? 15));

        $status = $punchedAt->gt($lateCutoff) ? 'late' : 'present';

        AttendanceRecord::updateOrCreate(
            [
                'attendance_session_id' => $session->id,
                'student_id' => $studentId,
            ],
            [
                'status' => $status,
                'method' => 'biometric',
                'biometric_device_id' => $deviceId,
                'check_in_at' => $punchedAt,
                'remarks' => 'Biometric device punch',
            ]
        );

        return true;
    }

    /**
     * Manual sync trigger from raw logs for unlinked faculty AND students after mapping biometric IDs.
     */
    public function syncPendingLogs()
    {
        $unsynced = BiometricPunchLog::where('synced_to_attendance', false)->get();
        $staffCount = 0;
        $studentCount = 0;

        foreach ($unsynced as $log) {
            $staff = StaffProfile::where('biometric_id', $log->biometric_id)->first();
            $student = Student::where('biometric_id', $log->biometric_id)->first();

            DB::connection('tenant')->transaction(function () use ($log, $staff, $student, &$staffCount, &$studentCount) {
                $synced = false;

                if ($staff && $staff->status === 'active') {
                    self::processPunchToAttendance($staff, $log->punched_at, $log->device_id, $log->punch_type);
                    $staffCount++;
                    $synced = true;
                }

                if ($student && $student->academic_status === 'active') {
                    if (self::processStudentPunchToAttendance($student, $log->punched_at, $log->device_id) > 0) {
                        $studentCount++;
                        $synced = true;
                    }
                }

                if ($synced || $student || $staff) {
                    $log->update([
                        'staff_profile_id' => $staff?->id,
                        'student_id' => $student?->id,
                        'synced_to_attendance' => $synced,
                    ]);
                }
            });
        }

        return back()->with(
            'status',
            "Synchronized {$staffCount} staff punch(es) and {$studentCount} student class record(s) from biometric logs."
        );
    }
}
