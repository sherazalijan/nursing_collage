<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Parent Access | NEXUS</title>
    <style>
        body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%}
        main{max-width:1100px;margin:35px auto;padding:0 20px}
        .card{background:white;padding:24px;border:1px solid #e5e7eb;border-radius:12px;margin:20px 0}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        label{font-weight:600;font-size:13px;display:block;margin-bottom:6px}
        input,select{width:100%;padding:12px;border:1px solid #d1d5db;border-radius:7px}
        button{padding:11px 16px;background:#20242b;color:white;border:0;border-radius:7px;cursor:pointer}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{text-align:left;padding:12px;border-bottom:1px solid #eee}
        .notice{background:#eef8f0;padding:12px;border-radius:8px}
        .muted{color:#697386;font-size:13px}
        .scroll{overflow-x:auto}
        @media(max-width:650px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header><strong>NEXUS — Parent access management</strong></header>
<main>
    <h1>Parent–student links</h1>
    <p class="muted">Approve which parents can access a student's published results.</p>

    @if(session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @if($errors->any())
        <div style="color:#b42318">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    <section class="card">
        <h2>Approve parent access</h2>
        <form method="POST" action="{{ route('tenant.admin.parents.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label>Parent account</label>
                    <select name="parent_user_id" required>
                        <option value="">Select parent</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}">{{ $parent->name }} — {{ $parent->username }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Student</label>
                    <select name="student_id" required>
                        <option value="">Select student</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}">{{ $student->user->name }} — {{ $student->user->username }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Relationship</label>
                    <select name="relationship" required>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Guardian">Guardian</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <p class="muted">By approving, the college confirms it has verified the parent–student relationship.</p>
            <button type="submit">Approve access</button>
        </form>
    </section>

    <section class="card">
        <h2>Existing relationships</h2>
        <div class="scroll"><table>
            <thead><tr><th>Parent</th><th>Student</th><th>Relationship</th><th>Status</th><th>Approved by</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($links as $link)
                <tr>
                    <td>{{ $link->parent->name }}</td>
                    <td>{{ $link->student->user->name }} ({{ $link->student->user->username }})</td>
                    <td>{{ $link->relationship }}</td>
                    <td>{{ ucfirst($link->status) }}</td>
                    <td>{{ $link->approver?->name ?? '—' }}</td>
                    <td>
                        @if($link->status === 'approved')
                            <form method="POST" action="{{ route('tenant.admin.parents.revoke', $link) }}">
                                @csrf
                                <button type="submit">Revoke access</button>
                            </form>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No parent links yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</main>
</body>
</html>
