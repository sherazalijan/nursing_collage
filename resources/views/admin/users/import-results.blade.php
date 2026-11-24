<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admission Import Results | NEXUS</title>
</head>
<body style="font-family:Arial;background:#f4f5f7;color:#20242b;padding:25px">
<main style="max-width:1100px;margin:20px auto;background:white;padding:25px;border-radius:12px">
    <h1>Admission import completed</h1>
    <p style="color:green">{{ collect($results)->where('success', true)->count() }} accounts created.</p>
    <p style="color:#b42318">{{ collect($results)->where('success', false)->count() }} accounts failed.</p>
    <p>Distribute temporary passwords securely. Each student must change their password at first login.</p>

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse">
            <thead><tr><th>Row</th><th>Username / Roll no.</th><th>Status</th><th>Initial credentials</th></tr></thead>
            <tbody>
            @foreach($results as $index => $result)
                <tr>
                    <td>{{ $result['line'] }}</td>
                    <td>{{ $result['username'] }}</td>
                    <td>{{ $result['success'] ? 'Created' : 'Failed' }}</td>
                    <td style="padding:10px;border-bottom:1px solid #eee">
                        @if($result['success'] && $result['temporary_password'])
                            <input readonly id="pass{{ $index }}" value="{{ $result['temporary_password'] }}">
                            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('pass{{ $index }}').value)">Copy temporary password</button>
                        @elseif($result['success'])
                            <input readonly id="link{{ $index }}" value="{{ $result['activation_url'] }}">
                            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('link{{ $index }}').value)">Copy activation link</button>
                        @else
                            <span style="color:#b42318">{{ $result['error'] }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if(count($invalid))
        <h2>Skipped rows</h2>
        @foreach($invalid as $row)
            <p style="color:#b42318">Row {{ $row['line'] }}: {{ implode(' ', $row['errors']) }}</p>
        @endforeach
    @endif

    <p><a href="{{ route('tenant.admin.users.index') }}">Return to user management</a></p>
</main>
</body>
</html>
