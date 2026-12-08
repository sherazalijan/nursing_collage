@extends('layouts.tenant')

@section('title', 'Timetable Management | NEXUS')
@section('crumb', 'Administration / Timetable')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    .top-actions-bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    h1{font-size:23px;margin:0 0 5px}
    h2{font-size:16px;margin:0 0 14px}
    h3{font-size:14px;margin:18px 0 10px}
    .muted{color:var(--muted);font-size:13px}
    .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}
    label{display:block;font-size:12px;font-weight:650;margin-bottom:5px;color:#58677d}
    input,select,textarea{width:100%;border:1px solid #dce3ed;border-radius:7px;padding:9px 10px;font:inherit;font-size:13px;background:#fff}
    .section-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .section-head h2{margin:0}
    .filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .pill{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;background:#eef4ff;color:#2456a6}
    .pill.draft{background:#fff4e6;color:#9a5800}
    .pill.published,.pill.active{background:#e8f7ef;color:#12643e}
    .pill.cancelled{background:#fff0ed;color:#a83225}
    .pill.sub{background:#f1edff;color:#5b3cc4}
    .actions-cell{display:flex;flex-direction:column;gap:6px;min-width:190px}
    details summary{cursor:pointer;list-style:none}
    details summary::-webkit-details-marker{display:none}
    .inline-form{margin-top:8px;padding:12px;background:#f8fafc;border:1px solid var(--line);border-radius:8px;display:grid;gap:8px}
    @media(max-width:900px){.grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Timetable and Class Scheduling</h1>
            <div class="muted">Manage rooms, assign weekly classes, publish drafts, and record teacher substitutions.</div>
        </div>
        <div class="top-actions-bar">
            <span class="pill draft">{{ $draftCount }} Draft{{ $draftCount === 1 ? '' : 's' }}</span>
            <span class="pill published">{{ $publishedCount }} Published</span>
            <form method="POST" action="{{ route('tenant.timetable.publish') }}">
                @csrf
                <button type="submit" class="btn green">Publish All Drafts</button>
            </form>
        </div>
    </div>

    @if(session('status'))
        <div class="notice">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="notice err">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="card">
        <h2>1. Add classroom / laboratory</h2>
        <form method="POST" action="{{ route('tenant.timetable.rooms.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label for="room_code">Room code</label>
                    <input id="room_code" name="code" placeholder="LAB-01" value="{{ old('code') }}" required>
                </div>
                <div>
                    <label for="room_name">Room name</label>
                    <input id="room_name" name="name" placeholder="Nursing Skills Lab" value="{{ old('name') }}" required>
                </div>
                <div>
                    <label for="room_capacity">Capacity</label>
                    <input id="room_capacity" type="number" name="capacity" min="1" value="{{ old('capacity', 40) }}" required>
                </div>
                <div>
                    <label for="room_type">Room type</label>
                    <select id="room_type" name="room_type">
                        <option value="classroom">Classroom</option>
                        <option value="laboratory">Laboratory</option>
                        <option value="clinical_lab">Clinical skills lab</option>
                        <option value="auditorium">Auditorium</option>
                        <option value="meeting_room">Meeting room</option>
                    </select>
                </div>
                <div>
                    <label for="room_location">Location</label>
                    <input id="room_location" name="location" placeholder="First floor" value="{{ old('location') }}">
                </div>
            </div>
            <button type="submit" class="btn">Create room</button>
        </form>

        <h3>Available rooms</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Capacity</th>
                        <th>Location</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                        <tr>
                            <td><strong>{{ $room->code }}</strong></td>
                            <td>{{ $room->name }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $room->room_type)) }}</td>
                            <td>{{ $room->capacity }}</td>
                            <td>{{ $room->location ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No rooms created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>2. Schedule a recurring weekly class</h2>
        <form method="POST" action="{{ route('tenant.timetable.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label for="course_offering_id">Course offering</label>
                    <select id="course_offering_id" name="course_offering_id" required>
                        <option value="">Select course</option>
                        @foreach($offerings as $item)
                            <option value="{{ $item->id }}" @selected((string) old('course_offering_id') === (string) $item->id)>
                                {{ $item->offering_code }} — {{ $item->subject?->name }} ({{ $item->term?->program?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cohort_id">Student batch</label>
                    <select id="cohort_id" name="cohort_id" required>
                        <option value="">Select batch</option>
                        @foreach($cohorts as $item)
                            <option value="{{ $item->id }}" @selected((string) old('cohort_id') === (string) $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="teacher_user_id">Teacher</label>
                    <select id="teacher_user_id" name="teacher_user_id" required>
                        <option value="">Select teacher</option>
                        @foreach($teachers as $item)
                            <option value="{{ $item->id }}" @selected((string) old('teacher_user_id') === (string) $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="room_id">Classroom</label>
                    <select id="room_id" name="room_id" required>
                        <option value="">Select room</option>
                        @foreach($rooms->where('status', 'active') as $item)
                            <option value="{{ $item->id }}" @selected((string) old('room_id') === (string) $item->id)>{{ $item->name }} ({{ $item->capacity }} seats)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="day_of_week">Weekday</label>
                    <select id="day_of_week" name="day_of_week" required>
                        <option value="1" @selected(old('day_of_week') == 1)>Monday</option>
                        <option value="2" @selected(old('day_of_week') == 2)>Tuesday</option>
                        <option value="3" @selected(old('day_of_week') == 3)>Wednesday</option>
                        <option value="4" @selected(old('day_of_week') == 4)>Thursday</option>
                        <option value="5" @selected(old('day_of_week') == 5)>Friday</option>
                        <option value="6" @selected(old('day_of_week') == 6)>Saturday</option>
                        <option value="7" @selected(old('day_of_week') == 7)>Sunday</option>
                    </select>
                </div>
                <div>
                    <label for="starts_at">Start time</label>
                    <input id="starts_at" type="time" name="starts_at" value="{{ old('starts_at') }}" required>
                </div>
                <div>
                    <label for="ends_at">End time</label>
                    <input id="ends_at" type="time" name="ends_at" value="{{ old('ends_at') }}" required>
                </div>
                <div>
                    <label for="effective_from">Effective from</label>
                    <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from') }}">
                </div>
                <div>
                    <label for="effective_until">Effective until</label>
                    <input id="effective_until" type="date" name="effective_until" value="{{ old('effective_until') }}">
                </div>
                <div>
                    <label for="entry_status">Schedule status</label>
                    <select id="entry_status" name="status">
                        <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                        <option value="published" @selected(old('status') === 'published')>Published</option>
                    </select>
                </div>
                <div style="grid-column:span 2">
                    <label for="revision_notes">Revision notes</label>
                    <input id="revision_notes" type="text" name="revision_notes" placeholder="Optional note on schedule version or room change" value="{{ old('revision_notes') }}">
                </div>
            </div>
            <p class="muted">The scheduler checks for overlapping room, teacher, and student-batch schedules on the same weekday and within overlapping effective dates.</p>
            <button type="submit" class="btn">Save timetable entry</button>
        </form>
    </section>

    <section class="card">
        <div class="section-head" style="flex-wrap:wrap;gap:10px;">
            <h2>3. Weekly timetable (Semester Folders)</h2>
            <div class="filters" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <form method="GET" action="{{ route('tenant.timetable.index') }}" style="display:inline-flex;gap:6px;align-items:center;">
                    @if($statusFilter)<input type="hidden" name="status" value="{{ $statusFilter }}">@endif
                    <select name="academic_term_id" onchange="this.form.submit()" style="min-width:190px;">
                        <option value="">All Semesters</option>
                        @foreach($academicTerms ?? [] as $term)
                            <option value="{{ $term->id }}" @selected((int) ($selectedTermId ?? 0) === (int) $term->id)>
                                {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }}
                            </option>
                        @endforeach
                    </select>
                </form>
                <a class="btn sm {{ !$statusFilter ? '' : 'gray' }}" href="{{ route('tenant.timetable.index', array_filter(['academic_term_id' => $selectedTermId])) }}">All Active</a>
                <a class="btn sm {{ $statusFilter === 'draft' ? '' : 'gray' }}" href="{{ route('tenant.timetable.index', array_filter(['status' => 'draft', 'academic_term_id' => $selectedTermId])) }}">Drafts ({{ $draftCount }})</a>
                <a class="btn sm {{ $statusFilter === 'published' ? '' : 'gray' }}" href="{{ route('tenant.timetable.index', array_filter(['status' => 'published', 'academic_term_id' => $selectedTermId])) }}">Published ({{ $publishedCount }})</a>
                <a class="btn sm {{ $statusFilter === 'cancelled' ? '' : 'gray' }}" href="{{ route('tenant.timetable.index', array_filter(['status' => 'cancelled', 'academic_term_id' => $selectedTermId])) }}">Cancelled</a>
            </div>
        </div>
        @php($days = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'])
        @forelse($entriesBySemester as $semesterGroup)
            <details open style="margin-top:14px;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;">
                <summary style="cursor:pointer;padding:12px 16px;background:#f8fafc;font-weight:700;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <span>📁 {{ $semesterGroup['label'] }}</span>
                    <span class="pill">{{ $semesterGroup['entries']->count() }} class slot(s)</span>
                </summary>
                <div class="table-wrap" style="padding:10px 14px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Subject</th>
                                <th>Batch</th>
                                <th>Teacher</th>
                                <th>Room</th>
                                <th>Effective period</th>
                                <th>Status</th>
                                <th>Revision / Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($semesterGroup['entries'] as $entry)
                        <tr>
                            <td><strong>{{ $days[$entry->day_of_week] ?? $entry->day_of_week }}</strong></td>
                            <td>{{ substr($entry->starts_at, 0, 5) }}–{{ substr($entry->ends_at, 0, 5) }}</td>
                            <td>{{ $entry->offering?->subject?->name ?? '—' }}</td>
                            <td>{{ $entry->cohort?->name ?? '—' }}</td>
                            <td>
                                <div>{{ $entry->teacher?->name ?? '—' }}</div>
                                @foreach($entry->substitutions->take(2) as $sub)
                                    <div class="muted" style="margin-top:4px">
                                        <span class="pill sub">Sub</span>
                                        {{ $sub->substituteTeacher?->name ?? '—' }} ({{ $sub->substitution_date?->format('d M Y') }})
                                    </div>
                                @endforeach
                            </td>
                            <td>{{ $entry->room?->name ?? '—' }}</td>
                            <td>{{ $entry->effective_from?->format('d M Y') ?? 'No start' }} – {{ $entry->effective_until?->format('d M Y') ?? 'Ongoing' }}</td>
                            <td>
                                <span class="pill {{ $entry->status }}">{{ ucfirst($entry->status) }}</span>
                                @if($entry->published_at)
                                    <div class="muted" style="margin-top:4px">{{ $entry->published_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="muted">Created {{ $entry->created_at?->format('d M Y H:i') }}</div>
                                @if($entry->revision_notes)
                                    <div style="margin-top:3px">{{ $entry->revision_notes }}</div>
                                @endif
                            </td>
                            <td>
                                @if($entry->status !== 'cancelled')
                                    <div class="actions-cell">
                                        <details>
                                            <summary class="btn sm">Substitute</summary>
                                            <form method="POST" action="{{ route('tenant.timetable.substitute', $entry) }}" class="inline-form">
                                                @csrf
                                                <div>
                                                    <label for="sub_teacher_{{ $entry->id }}">Substitute teacher</label>
                                                    <select id="sub_teacher_{{ $entry->id }}" name="substitute_teacher_id" required>
                                                        <option value="">Select substitute teacher</option>
                                                        @foreach($teachers as $teacher)
                                                            @if((int) $teacher->id !== (int) $entry->teacher_user_id)
                                                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="sub_date_{{ $entry->id }}">Date</label>
                                                    <input id="sub_date_{{ $entry->id }}" type="date" name="substitution_date" value="{{ now()->toDateString() }}" required>
                                                </div>
                                                <div>
                                                    <label for="sub_reason_{{ $entry->id }}">Reason</label>
                                                    <input id="sub_reason_{{ $entry->id }}" type="text" name="reason" placeholder="Reason for substitution">
                                                </div>
                                                <button type="submit" class="btn green sm">Save substitute</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('tenant.timetable.cancel', $entry) }}">
                                            @csrf
                                            <button type="submit" class="btn gray sm">Cancel</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="muted">Cancelled</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
    @empty
        <div class="notice">No timetable entries created yet.</div>
    @endforelse
    </section>

    <section class="card">
        <h2>4. Teacher substitutions</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subject</th>
                        <th>Schedule</th>
                        <th>Original teacher</th>
                        <th>Substitute teacher</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($substitutions as $sub)
                        <tr>
                            <td><strong>{{ $sub->substitution_date?->format('d M Y') }}</strong></td>
                            <td>
                                {{ $sub->entry?->offering?->subject?->name ?? '—' }}
                                <div class="muted">{{ $sub->entry?->cohort?->name ?? '—' }} · {{ $sub->entry?->room?->name ?? '—' }}</div>
                            </td>
                            <td>
                                {{ $days[$sub->entry?->day_of_week] ?? '—' }}
                                @if($sub->entry)
                                    {{ substr($sub->entry->starts_at, 0, 5) }}–{{ substr($sub->entry->ends_at, 0, 5) }}
                                @endif
                            </td>
                            <td>{{ $sub->originalTeacher?->name ?? '—' }}</td>
                            <td><strong>{{ $sub->substituteTeacher?->name ?? '—' }}</strong></td>
                            <td>{{ $sub->reason ?? '—' }}</td>
                            <td><span class="pill published">{{ ucfirst($sub->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">No teacher substitutions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
