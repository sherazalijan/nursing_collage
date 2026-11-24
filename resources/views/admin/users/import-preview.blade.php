<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Import Preview | NEXUS</title>
    <style>
        body{font-family:Arial;background:#f4f5f7;color:#20242b;padding:25px}
        main{max-width:1100px;margin:20px auto;background:white;padding:25px;border-radius:12px}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{text-align:left;padding:11px;border-bottom:1px solid #eee}
        .error{color:#b42318}.ok{color:#18733a}
        button,a{display:inline-block;padding:12px 17px;background:#20242b;color:white;border:0;border-radius:7px;text-decoration:none;cursor:pointer}
        .muted{color:#697386}
        .scroll{overflow-x:auto}
    </style>
</head>
<body>
<main>
    <h1>Review import</h1>
    <p class="ok"><strong>{{ count($valid) }} valid rows</strong></p>
    <p class="error"><strong>{{ count($invalid) }} rows with errors</strong></p>

    <h2>Valid accounts</h2>
    <div class="scroll">
        <table>
            <thead><tr><th>CSV row</th><th>Name</th><th>Username</th><th>Role</th><th>Identifier</th></tr></thead>
            <tbody>
            @foreach($valid as $row)
                <tr>
                    <td>{{ $row['line'] }}</td>
                    <td>{{ $row['data']['name'] }}</td>
                    <td>{{ $row['data']['username'] }}</td>
                    <td>{{ $row['data']['role'] }}</td>
                    <td>{{ $row['data']['identifier'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if(count($invalid))
        <h2 class="error">Rows requiring correction</h2>
        <div class="scroll">
            <table>
                <thead><tr><th>CSV row</th><th>Username</th><th>Problems</th></tr></thead>
                <tbody>
                @foreach($invalid as $row)
                    <tr>
                        <td>{{ $row['line'] }}</td>
                        <td>{{ $row['data']['username'] ?? '—' }}</td>
                        <td class="error">{{ implode(' ', $row['errors']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if(count($valid))
        <form method="POST" action="{{ route('tenant.admin.users.import.confirm') }}">
            @csrf
            <p class="muted">Only the valid rows above will be created. Each account gets a one-time activation link.</p>
            <button type="submit">Confirm and create {{ count($valid) }} accounts</button>
        </form>
    @else
        <p class="error">No valid accounts to import. Correct the CSV and upload it again.</p>
    @endif

    <p><a href="{{ route('tenant.admin.users.import') }}">Cancel / upload another file</a></p>
</main>
</body>
</html>
