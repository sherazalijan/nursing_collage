@extends('layouts.tenant')

@section('title', 'Review Bulk Import | NEXUS')
@section('crumb', 'Administration / Bulk Import Preview')

@section('content')
<div class="panel" style="margin-bottom:18px;">
    <h1 style="font-size:21px;font-weight:800;margin:0 0 8px;">Review Bulk Student &amp; User Import</h1>
    <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:13px;">
        <span style="color:#059669;font-weight:700;">✓ {{ count($valid) }} valid rows ready</span>
        <span style="color:#dc2626;font-weight:700;">✕ {{ count($invalid) }} rows with errors</span>
        @if(!empty($defaultClassLabel))
            <span style="background:#eff6ff;color:#1d4ed8;padding:2px 10px;border-radius:12px;font-weight:700;">
                🏫 Default Target Class: {{ $defaultClassLabel }}
            </span>
        @endif
    </div>
</div>

<section class="panel" style="margin-bottom:18px;">
    <h2 style="font-size:16px;font-weight:750;margin:0 0 12px;">Valid Accounts</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>CSV Row</th><th>Name</th><th>Username</th><th>Role</th><th>Identifier</th><th>Target Class &amp; Section</th></tr></thead>
            <tbody>
            @foreach($valid as $row)
                <tr>
                    <td>{{ $row['line'] }}</td>
                    <td><strong>{{ $row['data']['name'] }}</strong></td>
                    <td><code>{{ $row['data']['username'] }}</code></td>
                    <td>{{ ucfirst($row['data']['role']) }}</td>
                    <td>{{ $row['data']['identifier'] ?: '—' }}</td>
                    <td>{{ $row['data']['resolved_class_label'] ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

@if(count($invalid))
<section class="panel" style="margin-bottom:18px;border-color:#fecaca;">
    <h2 style="font-size:16px;font-weight:750;color:#b91c1c;margin:0 0 12px;">Rows Requiring Correction</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>CSV Row</th><th>Username</th><th>Problems</th></tr></thead>
            <tbody>
            @foreach($invalid as $row)
                <tr>
                    <td>{{ $row['line'] }}</td>
                    <td>{{ $row['data']['username'] ?? '—' }}</td>
                    <td style="color:#b91c1c;">{{ implode(' ', $row['errors']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
    @if(count($valid))
        <form method="POST" action="{{ route('tenant.admin.users.import.confirm') }}">
            @csrf
            <button type="submit" class="btn green">✓ Confirm &amp; Create {{ count($valid) }} Accounts</button>
        </form>
    @else
        <span style="color:#b91c1c;font-weight:700;">No valid accounts to import. Correct the CSV and upload again.</span>
    @endif
    <a href="{{ route('tenant.admin.users.import') }}" class="btn gray">← Cancel / Upload Another File</a>
</div>
@endsection
