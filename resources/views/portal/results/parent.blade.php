<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Children's Results | NEXUS</title>
    <style>
        body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%}
        main{max-width:1050px;margin:35px auto;padding:0 20px}
        .card{background:white;padding:22px;border:1px solid #e5e7eb;border-radius:12px;margin:20px 0}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{text-align:left;padding:12px;border-bottom:1px solid #eee}
        .muted{color:#697386;font-size:13px}
        .pass{color:#18733a}.fail{color:#b42318}
        .scroll{overflow-x:auto}
    </style>
</head>
<body>
<header><strong>NEXUS — {{ $college->name }}</strong></header>
<main>
    <h1>Student results</h1>
    <p class="muted">Only students whose relationship has been approved by the college are shown.</p>

    @forelse($links as $link)
        <section class="card">
            <h2>{{ $link->student->user->name }}</h2>
            <p class="muted">
                Roll number: {{ $link->student->user->username }}
                · Relationship: {{ $link->relationship }}
            </p>

            @php($studentResults = $results->get($link->student_id, collect()))

            @if($studentResults->isEmpty())
                <p>No results have been published for this student yet.</p>
            @else
                <div class="scroll"><table>
                    <thead>
                        <tr><th>Subject</th><th>Semester</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Outcome</th></tr>
                    </thead>
                    <tbody>
                    @foreach($studentResults as $result)
                        <tr>
                            <td>{{ $result->offering->subject->name }}</td>
                            <td>{{ $result->offering->term->semester_number }}</td>
                            <td>{{ $result->total_marks }} / {{ $result->total_possible }}</td>
                            <td>{{ $result->percentage }}%</td>
                            <td>{{ $result->grade }}</td>
                            <td class="{{ $result->is_pass ? 'pass' : 'fail' }}">{{ $result->is_pass ? 'Pass' : 'Fail' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    @empty
        <section class="card">
            <p>No student has been linked to your parent account yet. Please contact the college administration.</p>
        </section>
    @endforelse

    <p><a href="{{ route('tenant.dashboard') }}">Back to dashboard</a></p>
</main>
</body>
</html>
