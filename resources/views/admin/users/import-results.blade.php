@extends('layouts.tenant')

@section('title', 'Admission Import Results | NEXUS')
@section('crumb', 'Administration / Bulk Import Results')

@section('content')
<div class="panel" style="margin-bottom:18px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
            <h1 style="font-size:22px;font-weight:800;margin:0 0 6px;">Admission Import Completed</h1>
            <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:13.5px;">
                <span style="color:#059669;font-weight:700;">✓ {{ collect($results)->where('success', true)->count() }} accounts created</span>
                <span style="color:#b42318;font-weight:700;">✕ {{ collect($results)->where('success', false)->count() }} accounts failed</span>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('tenant.admin.users.import') }}" class="btn gray">+ Import More</a>
            <a href="{{ route('tenant.admin.users.index') }}" class="btn">View All Students &amp; Users →</a>
        </div>
    </div>
    <p style="margin:10px 0 0;color:#475569;font-size:13px;">Share temporary passwords securely. Each student must change their password on first login.</p>
</div>

<section class="panel" style="margin-bottom:18px;">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Row</th><th>Login Username / Email</th><th>Status</th><th>Initial Credentials</th></tr></thead>
            <tbody>
            @foreach($results as $index => $result)
                <tr>
                    <td>{{ $result['line'] }}</td>
                    <td><code>{{ $result['username'] }}</code></td>
                    <td>
                        @if($result['success'])
                            <span style="color:#059669;font-weight:700;">Created</span>
                        @else
                            <span style="color:#b42318;font-weight:700;">Failed</span>
                        @endif
                    </td>
                    <td>
                        @if($result['success'] && $result['temporary_password'])
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <input readonly id="pass{{ $index }}" value="{{ $result['temporary_password'] }}" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:6px;width:120px;font-family:monospace;">
                                <button type="button" class="btn gray" style="padding:5px 10px;font-size:12px;" onclick="navigator.clipboard.writeText(document.getElementById('pass{{ $index }}').value)">Copy password</button>
                            </div>
                        @elseif($result['success'])
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <input readonly id="link{{ $index }}" value="{{ $result['activation_url'] }}" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:6px;width:260px;font-family:monospace;">
                                <button type="button" class="btn gray" style="padding:5px 10px;font-size:12px;" onclick="navigator.clipboard.writeText(document.getElementById('link{{ $index }}').value)">Copy activation link</button>
                            </div>
                        @else
                            <span style="color:#b42318">{{ $result['error'] }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

@if(count($invalid))
<section class="panel" style="border-color:#fecaca;">
    <h2 style="font-size:16px;font-weight:750;color:#b91c1c;margin:0 0 10px;">Skipped Rows</h2>
    @foreach($invalid as $row)
        <p style="color:#b91c1c;margin:4px 0;font-size:13px;">Row {{ $row['line'] }}: {{ implode(' ', $row['errors']) }}</p>
    @endforeach
</section>
@endif
@endsection
