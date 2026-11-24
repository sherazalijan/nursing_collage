<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Cohort;
use App\Models\Room;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TimetableController extends Controller
{
    public function index()
    {
        return view('admin.timetable.index', [
            'rooms' => Room::orderBy('name')->get(),
            'offerings' => CourseOffering::with([
                'subject', 'term.program', 'cohort',
            ])->orderBy('offering_code')->get(),
            'cohorts' => Cohort::with('program')->orderBy('name')->get(),
            'teachers' => TenantUser::where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                    'teacher', 'clinical_instructor',
                ]))->orderBy('name')->get(),
            'entries' => TimetableEntry::with([
                'offering.subject',
                'offering.term.program',
                'cohort',
                'teacher',
                'room',
            ])->where('status', 'active')
                ->orderBy('day_of_week')
                ->orderBy('starts_at')
                ->get(),
        ]);
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:tenant.rooms,code'],
            'name' => ['required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'room_type' => ['required', 'in:classroom,laboratory,clinical_lab,auditorium,meeting_room'],
            'location' => ['nullable', 'string', 'max:190'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));

        Room::create($data);

        return back()->with('status', 'Room created successfully.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_offering_id' => [
                'required', 'exists:tenant.course_offerings,id',
            ],
            'cohort_id' => ['required', 'exists:tenant.cohorts,id'],
            'teacher_user_id' => ['required', 'exists:tenant.users,id'],
            'room_id' => ['required', 'exists:tenant.rooms,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => [
                'nullable', 'date', 'after_or_equal:effective_from',
            ],
        ]);

        $offering = CourseOffering::with('term')->findOrFail(
            $data['course_offering_id']
        );

        $cohort = Cohort::findOrFail($data['cohort_id']);

        if ((int) $cohort->program_id !== (int) $offering->term->program_id) {
            throw ValidationException::withMessages([
                'cohort_id' => 'The cohort does not belong to the course program.',
            ]);
        }

        if ($offering->cohort_id &&
            (int) $offering->cohort_id !== (int) $cohort->id) {
            throw ValidationException::withMessages([
                'cohort_id' => 'The cohort does not match this course offering.',
            ]);
        }

        $teacher = TenantUser::whereKey($data['teacher_user_id'])
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                'teacher', 'clinical_instructor',
            ]))->first();

        if (!$teacher) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Select an active teacher or clinical instructor.',
            ]);
        }

        $teacherAssigned = $offering->teachers()
            ->where('users.id', $teacher->id)->exists();

        if (!$teacherAssigned) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Assign the teacher to this course offering in Academic Management first.',
            ]);
        }

        $room = Room::whereKey($data['room_id'])
            ->where('status', 'active')->firstOrFail();

        if ($room->capacity < ($offering->capacity ?? 1)) {
            throw ValidationException::withMessages([
                'room_id' => 'Room capacity is lower than the course offering capacity.',
            ]);
        }

        $this->checkConflicts($data);

        TimetableEntry::create([
            ...$data,
            'status' => 'active',
        ]);

        return back()->with('status', 'Timetable entry created successfully.');
    }

    public function cancel(TimetableEntry $entry)
    {
        $entry->update(['status' => 'cancelled']);

        return back()->with('status', 'Timetable entry cancelled.');
    }

    private function checkConflicts(array $data): void
    {
        $query = TimetableEntry::where('day_of_week', $data['day_of_week'])
            ->where('status', 'active')
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at']);

        // Existing schedule period must overlap the requested period.
        if (!empty($data['effective_until'])) {
            $query->where(fn ($q) =>
                $q->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $data['effective_until'])
            );
        }

        if (!empty($data['effective_from'])) {
            $query->where(fn ($q) =>
                $q->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $data['effective_from'])
            );
        }

        $conflicts = (clone $query)->where(function ($q) use ($data) {
            $q->where('room_id', $data['room_id'])
                ->orWhere('teacher_user_id', $data['teacher_user_id'])
                ->orWhere('cohort_id', $data['cohort_id']);
        })->with(['room', 'teacher', 'cohort'])->get();

        if ($conflicts->isEmpty()) {
            return;
        }

        $reasons = [];

        foreach ($conflicts as $conflict) {
            if ($conflict->room_id == $data['room_id']) {
                $reasons[] = 'Room conflict: ' . $conflict->room->name;
            }

            if ($conflict->teacher_user_id == $data['teacher_user_id']) {
                $reasons[] = 'Teacher conflict: ' . $conflict->teacher->name;
            }

            if ($conflict->cohort_id == $data['cohort_id']) {
                $reasons[] = 'Student cohort already has a class at this time.';
            }
        }

        throw ValidationException::withMessages([
            'starts_at' => implode(' ', array_unique($reasons)),
        ]);
    }
}
