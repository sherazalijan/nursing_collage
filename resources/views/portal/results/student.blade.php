<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Results | NEXUS</title>
    <style>
        body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%}
        main{max-width:1000px;margin:35px auto;padding:0 20px}
        .card{background:white;padding:22px;border:1px solid #e5e7eb;border-radius:12px;margin:18px 0}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:13px 10px;border-bottom:1px solid #eee}
        .muted{color:#697386;font-size:13px}
        .pass{color:#18733a}.fail{color:#b42318}
        .scroll{overflow-x:auto}
    </style>
</head>
<body>
<header><strong>NEXUS — {{ $college->name }}</strong></header>
<main>
    <h1>My examination results</h1>
    <p class="muted">{{ $student->user->name }} · {{ $student->user->username }}</p>

    <section class="card">
        <h2>Published results</h2>
        <p class="muted">Only results officially published by the Examination Controller appear here.</p>

        @if($results->isEmpty())
            <p>No results have been published yet.</p>
        @else
            <div class="scroll"><table>
                <thead>
                    <tr><th>Subject</th><th>Program</th><th>Semester</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Outcome</th></tr>
                </thead>
                <tbody>
                @foreach($results as $result)
                    <tr>
                        <td>{{ $result->offering->subject->name }}</td>
                        <td>{{ $result->offering->term->program->name }}</td>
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

    <p><a href="{{ route('tenant.dashboard') }}">Back to dashboard</a></p>
</main>
</body>
</html>
