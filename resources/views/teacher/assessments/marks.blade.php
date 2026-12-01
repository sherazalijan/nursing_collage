@extends('layouts.tenant')

@section('title', 'Enter Assessment Marks | NEXUS')
@section('crumb')
    <a href="{{ route('tenant.exams.index') }}" style="color:var(--muted);">Examinations</a>
    <span>›</span>
    <strong>Enter Marks — {{ $component->name }}</strong>
@endsection

@section('content')
    <div style="margin-bottom:12px;">
        <a href="{{ route('tenant.exams.index') }}" style="font-size:12px;color:var(--blue);font-weight:600;">← Back to Examinations</a>
    </div>

    <div class="panel" style="margin-bottom:18px;">
        <h1 style="font-size:21px;font-weight:800;margin:0 0 6px;color:#172a46;">{{ $component->name }}</h1>
        <p style="margin:0 0 8px;font-size:13px;font-weight:600;color:#334155;">
            {{ $component->offering->subject->name }} ({{ $component->offering->offering_code }})
        </p>
        <p style="margin:0;color:var(--muted);font-size:12px;">
            Maximum marks: <strong>{{ $component->max_marks }}</strong> · Tip: Press <strong>Enter</strong> or <strong>Tab</strong> to jump quickly to the next student row.
        </p>
        @if(session('status'))<div class="notice" style="margin-top:12px;">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div class="notice err" style="margin-top:12px;">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
    </div>

    <section class="panel">
        <h2 style="font-size:16px;font-weight:750;margin:0 0 14px;">Student Marks Sheet ({{ $students->count() }} Enrolled)</h2>
        @if($students->isEmpty())
            <p style="color:var(--muted);">No students are enrolled in this course's academic term.</p>
        @else
            <form method="POST" action="{{ route('tenant.exams.marks.store', $component) }}">
                @csrf
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>#</th><th>Student</th><th>Roll number</th><th>Marks obtained / {{ $component->max_marks }}</th></tr></thead>
                        <tbody>
                        @foreach($students as $index => $student)
                            <tr>
                                <td style="color:var(--muted);font-size:12px;">{{ $index + 1 }}</td>
                                <td><strong>{{ $student->user->name }}</strong></td>
                                <td><code>{{ $student->user->username }}</code></td>
                                <td>
                                    <input type="number" class="mark-input" name="marks[{{ $student->id }}]"
                                        min="0" max="{{ $component->max_marks }}"
                                        step="0.01" required
                                        style="padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;width:140px;font-size:13px;"
                                        value="{{ old('marks.'.$student->id, $existingMarks->get($student->id)?->marks_obtained) }}">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                    <button type="submit" class="btn">💾 Save Student Marks</button>
                </div>
            </form>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--line);">
                <form method="POST" action="{{ route('tenant.exams.results.submit', $component->offering) }}">
                    @csrf
                    <p style="color:var(--muted);font-size:12px;margin:0 0 10px;">Once every component has marks for every enrolled student, submit the course results for Examination Controller approval.</p>
                    <button type="submit" class="btn gray sm">🚀 Calculate & Submit Course Results</button>
                </form>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.mark-input').forEach((input, idx, all) => {
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (all[idx + 1]) {
                all[idx + 1].focus();
                all[idx + 1].select();
            }
        }
    });
});
</script>
@endpush
