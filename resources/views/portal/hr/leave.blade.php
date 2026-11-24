<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Leave Requests | NEXUS</title>
</head>
<body style="font-family:Arial;background:#f4f5f7;color:#20242b;margin:0">
<header style="background:#20242b;color:white;padding:20px 5%"><strong>NEXUS — Staff Leave Portal</strong></header>
<main style="max-width:900px;margin:30px auto;padding:20px">
    <h1>My leave requests</h1>
    <p>{{ $profile->user->name }} — {{ $profile->employee_number }}</p>

    @if(session('status'))<p style="background:#eef8f0;padding:12px">{{ session('status') }}</p>@endif
    @if($errors->any())
        <div style="color:#b42318">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    <section style="background:white;padding:22px;border-radius:12px">
        <h2>Submit leave request</h2>
        <form method="POST" action="{{ route('tenant.staff.leave.store') }}">
            @csrf
            <p><label>Leave type<br>
                <select name="leave_type_id" required style="padding:10px;width:100%">
                    @foreach($leaveTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </label></p>
            <p><label>From date<br><input type="date" name="from_date" required style="padding:10px;width:100%"></label></p>
            <p><label>To date<br><input type="date" name="to_date" required style="padding:10px;width:100%"></label></p>
            <p><label>Reason<br><textarea name="reason" required rows="3" style="padding:10px;width:100%"></textarea></label></p>
            <button type="submit" style="padding:12px 18px;background:#20242b;color:white;border:0;border-radius:7px">Submit request</button>
        </form>
    </section>

    <section style="background:white;padding:22px;border-radius:12px;margin-top:20px">
        <h2>Request history</h2>
        @forelse($requests as $item)
            <p>
                <strong>{{ $item->leaveType->name }}</strong> —
                {{ $item->from_date->format('d M Y') }} to {{ $item->to_date->format('d M Y') }}
                · {{ $item->days }} days
                · <strong>{{ ucfirst($item->status) }}</strong>
            </p>
            <p>{{ $item->reason }}</p>
            @if($item->review_note)<p>HR note: {{ $item->review_note }}</p>@endif
            <hr>
        @empty
            <p>No leave requests submitted yet.</p>
        @endforelse
    </section>
    <p><a href="{{ route('tenant.dashboard') }}">Back to dashboard</a></p>
</main>
</body>
</html>
