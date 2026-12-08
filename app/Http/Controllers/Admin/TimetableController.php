<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\CourseOffering;
use App\Models\Room;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSubstitution;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        $selectedTermId = $request->integer('academic_term_id') ?: null;

        $entriesQuery = TimetableEntry::with([
            'offering.subject',
            'offering.term.program',
            'offering.term.session',
            'cohort',
            'teacher',
            'room',
            'publisher',
            'substitutions' => fn ($q) => $q->where('status', 'active')
                ->with(['originalTeacher', 'substituteTeacher'])
                ->orderByDesc('substitution_date'),
        ])->orderBy('day_of_week')
            ->orderBy('starts_at');

        if (in_array($statusFilter, ['draft', 'published', 'active', 'cancelled'], true)) {
            $entriesQuery->where('status', $statusFilter);
        } else {
            $entriesQuery->whereIn('status', ['draft', 'published', 'active']);
        }

        if ($selectedTermId) {
            $entriesQuery->whereHas('offering', fn ($q) => $q->where('academic_term_id', $selectedTermId));
        }

        $entries = $entriesQuery->get();

        $academicTerms = \App\Models\AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $entriesBySemester = $entries
            ->sortBy(fn ($e) => sprintf(
                '%05d-%05d-%02d-%s',
                (int) ($e->offering?->term?->program_id ?? 0),
                (int) ($e->offering?->term?->semester_number ?? 9999),
                (int) ($e->day_of_week ?? 99),
                (string) ($e->starts_at ?? '')
            ))
            ->groupBy(fn ($e) => (string) ($e->offering?->academic_term_id ?? '0'))
            ->map(function ($group) {
                $first = $group->first();
                $term = $first?->offering?->term;
                $label = $term
                    ? (($term->program?->code ?? $term->program?->name ?? 'Program').' · Semester '.$term->semester_number.($term->session ? ' ('.$term->session->name.')' : ''))
                    : 'General / Unassigned Semester';

                return [
                    'term' => $term,
                    'label' => $label,
                    'entries' => $group->values(),
                ];
            })
            ->values();

        return view('admin.timetable.index', [
            'college' => $request->attributes->get('tenant'),
            'statusFilter' => $statusFilter,
            'selectedTermId' => $selectedTermId,
            'academicTerms' => $academicTerms,
            'draftCount' => TimetableEntry::where('status', 'draft')->count(),
            'publishedCount' => TimetableEntry::where('status', 'published')->count(),
            'rooms' => Room::orderBy('name')->get(),
            'offerings' => CourseOffering::with([
                'subject', 'term.program', 'cohort',
            ])->orderBy('offering_code')->get(),
            'cohorts' => Cohort::with('program')->orderBy('name')->get(),
            'teachers' => TenantUser::where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                    'teacher', 'clinical_instructor',
                ]))->orderBy('name')->get(),
            'entries' => $entries,
            'entriesBySemester' => $entriesBySemester,
            'substitutions' => TimetableSubstitution::with([
                'entry.offering.subject',
                'entry.cohort',
                'entry.room',
                'originalTeacher',
                'substituteTeacher',
            ])->where('status', 'active')
                ->orderByDesc('substitution_date')
                ->limit(50)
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
            'status' => ['nullable', 'in:draft,published,active'],
            'revision_notes' => ['nullable', 'string', 'max:1000'],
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

        if (! $teacher) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Select an active teacher or clinical instructor.',
            ]);
        }

        $teacherAssigned = $offering->teachers()
            ->where('users.id', $teacher->id)->exists();

        if (! $teacherAssigned) {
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

        $status = $data['status'] ?? 'draft';
        $revisionNotes = trim((string) ($data['revision_notes'] ?? ''));

        TimetableEntry::create([
            ...$data,
            'status' => $status,
            'revision_notes' => $revisionNotes !== '' ? $revisionNotes : null,
            'published_at' => $status === 'published' ? now() : null,
            'published_by' => $status === 'published' ? Auth::guard('tenant')->id() : null,
        ]);

        return back()->with('status', 'Timetable entry created successfully.');
    }

    public function substitute(Request $request, TimetableEntry $entry)
    {
        if ($entry->status === 'cancelled') {
            throw ValidationException::withMessages([
                'substitution_date' => 'Cannot assign a substitute teacher for a cancelled timetable entry.',
            ]);
        }

        $data = $request->validate([
            'substitute_teacher_id' => ['required', 'integer', 'exists:tenant.users,id'],
            'substitution_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ((int) $data['substitute_teacher_id'] === (int) $entry->teacher_user_id) {
            throw ValidationException::withMessages([
                'substitute_teacher_id' => 'Substitute teacher must be different from the assigned teacher.',
            ]);
        }

        $substituteTeacher = TenantUser::whereKey($data['substitute_teacher_id'])
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                'teacher', 'clinical_instructor',
            ]))->first();

        if (! $substituteTeacher) {
            throw ValidationException::withMessages([
                'substitute_teacher_id' => 'Select an active teacher or clinical instructor as substitute.',
            ]);
        }

        $subDate = Carbon::parse($data['substitution_date'])->toDateString();

        if ($entry->effective_from && $subDate < $entry->effective_from->toDateString()) {
            throw ValidationException::withMessages([
                'substitution_date' => 'Substitution date is before the timetable entry effective start date.',
            ]);
        }

        if ($entry->effective_until && $subDate > $entry->effective_until->toDateString()) {
            throw ValidationException::withMessages([
                'substitution_date' => 'Substitution date is after the timetable entry effective end date.',
            ]);
        }

        $duplicateExists = TimetableSubstitution::where('timetable_entry_id', $entry->id)
            ->whereDate('substitution_date', $subDate)
            ->where('status', 'active')
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'substitution_date' => 'An active substitution already exists for this entry on the selected date.',
            ]);
        }

        $dayOfWeek = Carbon::parse($subDate)->dayOfWeekIso;

        $teacherClassConflict = TimetableEntry::where('teacher_user_id', $substituteTeacher->id)
            ->where('day_of_week', $dayOfWeek)
            ->whereIn('status', ['draft', 'published', 'active'])
            ->where('starts_at', '<', $entry->ends_at)
            ->where('ends_at', '>', $entry->starts_at)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $subDate))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $subDate))
            ->whereDoesntHave('substitutions', fn ($q) => $q->whereDate('substitution_date', $subDate)->where('status', 'active'))
            ->exists();

        $teacherSubConflict = TimetableSubstitution::where('substitute_teacher_id', $substituteTeacher->id)
            ->whereDate('substitution_date', $subDate)
            ->where('status', 'active')
            ->whereHas('entry', function ($q) use ($entry) {
                $q->whereIn('status', ['draft', 'published', 'active'])
                    ->where('starts_at', '<', $entry->ends_at)
                    ->where('ends_at', '>', $entry->starts_at);
            })
            ->exists();

        if ($teacherClassConflict || $teacherSubConflict) {
            throw ValidationException::withMessages([
                'substitute_teacher_id' => 'The selected substitute teacher already has a conflicting class at this time on that date.',
            ]);
        }

        $reason = trim((string) ($data['reason'] ?? ''));

        TimetableSubstitution::create([
            'timetable_entry_id' => $entry->id,
            'original_teacher_id' => $entry->teacher_user_id,
            'substitute_teacher_id' => $substituteTeacher->id,
            'substitution_date' => $subDate,
            'reason' => $reason !== '' ? $reason : null,
            'status' => 'active',
            'created_by' => Auth::guard('tenant')->id(),
        ]);

        return back()->with('status', 'Teacher substitution recorded successfully.');
    }

    public function publishAll(Request $request)
    {
        $data = $request->validate([
            'revision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updates = [
            'status' => 'published',
            'published_at' => now(),
            'published_by' => Auth::guard('tenant')->id(),
        ];

        $notes = trim((string) ($data['revision_notes'] ?? ''));
        if ($notes !== '') {
            $updates['revision_notes'] = $notes;
        }

        $count = TimetableEntry::where('status', 'draft')->update($updates);

        if ($count === 0) {
            return back()->with('status', 'No draft timetable entries to publish.');
        }

        return back()->with(
            'status',
            $count === 1 ? '1 draft timetable entry published.' : "{$count} draft timetable entries published."
        );
    }

    public function cancel(Request $request, TimetableEntry $entry)
    {
        $data = $request->validate([
            'revision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updates = ['status' => 'cancelled'];
        $notes = trim((string) ($data['revision_notes'] ?? ''));
        if ($notes !== '') {
            $updates['revision_notes'] = $notes;
        }

        $entry->update($updates);

        return back()->with('status', 'Timetable entry cancelled.');
    }

    private function checkConflicts(array $data): void
    {
        $query = TimetableEntry::where('day_of_week', $data['day_of_week'])
            ->whereIn('status', ['draft', 'published', 'active'])
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at']);

        // Existing schedule period must overlap the requested period.
        if (! empty($data['effective_until'])) {
            $query->where(fn ($q) => $q->whereNull('effective_from')
                ->orWhereDate('effective_from', '<=', $data['effective_until'])
            );
        }

        if (! empty($data['effective_from'])) {
            $query->where(fn ($q) => $q->whereNull('effective_until')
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
                $reasons[] = 'Room conflict: '.$conflict->room->name;
            }

            if ($conflict->teacher_user_id == $data['teacher_user_id']) {
                $reasons[] = 'Teacher conflict: '.$conflict->teacher->name;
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
