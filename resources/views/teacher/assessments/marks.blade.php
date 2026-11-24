<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Enter Assessment Marks | NEXUS</title>
    <style>
        body{font-family:Arial;background:#f4f5f7;color:#20242b;margin:0}
        header{background:#20242b;color:white;padding:20px 5%}
        main{max-width:1000px;margin:30px auto;padding:0 20px}
        .card{background:white;padding:24px;border-radius:12px;margin-bottom:20px}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:12px;border-bottom:1px solid #eee}
        input{padding:10px;border:1px solid #d1d5db;border-radius:7px;max-width:160px}
        button{background:#20242b;color:white;padding:12px 17px;border:0;border-radius:7px;cursor:pointer}
        .muted{color:#697386;font-size:13px}
        .notice{padding:12px;background:#eef8f0;border-radius:8px}
        .scroll{overflow-x:auto}
    </style>
</head>
<body>
<header><strong>NEXUS — Teacher Assessment Portal</strong></header>
<main>
    <div class="card">
        <h1>{{ $component->name }}</h1>
        <p>{{ $component->offering->subject->name }} — {{ $component->offering->offering_code }}</p>
        <p class="muted">Maximum marks: {{ $component->max_marks }}. Enter marks for every student enrolled in this course.</p>
        @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div style="color:#b42318">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
    </div>

    <section class="card">
        <h2>Student marks</h2>
        @if($students->isEmpty())
            <p>No students are enrolled in this course's academic term.</p>
        @else
            <form method="POST" action="{{ route('tenant.exams.marks.store', $component) }}">
                @csrf
                <div class="scroll"><table>
                    <thead><tr><th>Student</th><th>Roll number</th><th>Marks obtained / {{ $component->max_marks }}</th></tr></thead>
                    <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td>{{ $student->user->name }}</td>
                            <td>{{ $student->user->username }}</td>
                            <td>
                                <input type="number" name="marks[{{ $student->id }}]"
                                    min="0" max="{{ $component->max_marks }}"
                                    step="0.01" required
                                    value="{{ old('marks.'.$student->id, $existingMarks->get($student->id)?->marks_obtained) }}">
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                <p><button type="submit">Save student marks</button></p>
            </form>

            <form method="POST" action="{{ route('tenant.exams.results.submit', $component->offering) }}">
                @csrf
                <p class="muted">Once every component has marks for every enrolled student, submit the course results for Examination Controller review.</p>
                <button type="submit">Calculate and submit course results</button>
            </form>
        @endif
    </section>
</main>
</body>
</html>
