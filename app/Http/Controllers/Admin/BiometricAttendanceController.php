<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiometricDevice;
use App\Models\BiometricPunchLog;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BiometricAttendanceController extends Controller
{
    /**
     * Web UI for HR / College Admin to manage biometric devices and view live punches.
     */
    public function index(Request $request)
    {
        $devices = BiometricDevice::withCount('punchLogs')->latest()->get();
        $recentPunches = BiometricPunchLog::with(['staffProfile.user', 'device'])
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

        return view('admin.hr.biometric', [
            'college' => $request->attributes->get('tenant'),
            'devices' => $devices,
            'recentPunches' => $recentPunches,
            'staffWithoutBiometric' => $staffWithoutBiometric,
            'staffWithBiometric' => $staffWithBiometric,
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
        $staff->update(['biometric_id' => $data['biometric_id']]);

        return back()->with('status', "Mapped {$staff->user->name} to Biometric ID: {$data['biometric_id']}");
    }

    /**
     * API endpoint for Biometric Machine push/webhook/agent.
     * Authenticated via Header: X-Device-Key or payload device_key.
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

        // Allow single punch or batch punches
        if (!is_array($punches)) {
            $punches = [
                [
                    'biometric_id' => (string) $request->input('biometric_id'),
                    'punched_at' => $request->input('punched_at') ?? now()->toDateTimeString(),
                    'punch_type' => $request->input('punch_type', 'auto'),
                    'verification_mode' => $request->input('verification_mode', 'fingerprint'),
                ]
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
            $biometricId = (string) ($punch['biometric_id'] ?? '');
            if (empty($biometricId)) {
                $errors[] = "Punch #{$index} is missing biometric_id";
                continue;
            }

            $punchedAt = isset($punch['punched_at']) 
                ? Carbon::parse($punch['punched_at']) 
                : now();

            $staff = StaffProfile::where('biometric_id', $biometricId)->first();

            DB::connection('tenant')->transaction(function () use ($device, $biometricId, $staff, $punchedAt, $punch) {
                // Record raw punch log
                $log = BiometricPunchLog::create([
                    'device_id' => $device?->id,
                    'biometric_id' => $biometricId,
                    'staff_profile_id' => $staff?->id,
                    'punched_at' => $punchedAt,
                    'punch_type' => $punch['punch_type'] ?? 'auto',
                    'verification_mode' => $punch['verification_mode'] ?? 'fingerprint',
                    'raw_payload' => $punch,
                    'synced_to_attendance' => false,
                ]);

                // If staff profile is mapped, auto-sync to Daily Staff Attendance!
                if ($staff && $staff->status === 'active') {
                    self::processPunchToAttendance($staff, $punchedAt, $device?->id, $punch['punch_type'] ?? 'auto');
                    $log->update(['synced_to_attendance' => true]);
                }
            });

            $processed++;
        }

        return response()->json([
            'status' => 'success',
            'processed_count' => $processed,
            'device_recognized' => $device !== null,
            'errors' => $errors,
        ]);
    }

    /**
     * Process an individual punch and intelligently update or create daily attendance.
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

        if (!$attendance) {
            $attendance = new StaffAttendance([
                'staff_profile_id' => $staff->id,
                'attendance_date' => $attendanceDate,
                'shift' => 'day',
            ]);
        }

        if (!$attendance->exists) {
            // First punch of the day: Check-in
            $status = 'present';
            // If checking in after 09:15 AM, mark as late
            if ($punchedAt->format('H:i') > '09:15') {
                $status = 'late';
            }

            $attendance->status = $status;
            $attendance->check_in = $time;
            $attendance->recorded_via = 'biometric';
            $attendance->biometric_device_id = $deviceId;
            $attendance->remarks = 'Biometric punch recorded';
            $attendance->save();
        } else {
            // Existing record: determine if this punch updates check_in or check_out
            if ($punchType === 'check_in' || (empty($attendance->check_in) || $time < $attendance->check_in)) {
                $attendance->check_in = $time;
            } else {
                // Later punch is check_out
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
     * Manual sync trigger from raw logs for unlinked staff after mapping biometric IDs.
     */
    public function syncPendingLogs()
    {
        $unsynced = BiometricPunchLog::where('synced_to_attendance', false)->get();
        $count = 0;

        foreach ($unsynced as $log) {
            $staff = StaffProfile::where('biometric_id', $log->biometric_id)->first();
            if ($staff && $staff->status === 'active') {
                DB::connection('tenant')->transaction(function () use ($log, $staff) {
                    self::processPunchToAttendance($staff, $log->punched_at, $log->device_id, $log->punch_type);
                    $log->update([
                        'staff_profile_id' => $staff->id,
                        'synced_to_attendance' => true,
                    ]);
                });
                $count++;
            }
        }

        return back()->with('status', "Synchronized {$count} punch log(s) to official staff attendance.");
    }
}
