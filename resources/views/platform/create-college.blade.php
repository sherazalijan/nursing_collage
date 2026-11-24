<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create College | NEXUS Platform</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f6f9;color:#172033;font-family:Arial,sans-serif}
        .wrap{max-width:760px;margin:45px auto;padding:20px}.card{background:white;border:1px solid #e5e9f0;border-radius:14px;padding:30px}
        h1{margin-top:0}.muted{color:#667085;line-height:1.6}.field{margin:20px 0}
        label{display:block;font-weight:600;margin-bottom:8px}input{width:100%;padding:13px;border:1px solid #ccd3df;border-radius:8px;font-size:15px}
        button,.link{display:inline-block;border:0;border-radius:8px;padding:12px 18px;background:#172033;color:white;text-decoration:none;font-weight:600;cursor:pointer}
        .link{background:#e9edf3;color:#172033;margin-left:8px}.error{color:#b42318;margin-top:8px}.notice{background:#fff4e5;padding:12px;border-radius:8px;margin:15px 0}
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <p class="muted">NEXUS PLATFORM / COLLEGE MANAGEMENT</p>
        <h1>Provision a new college</h1>
        <p class="muted">This creates a separate PostgreSQL database and restricted database role for the college.</p>

        @if ($errors->any())
            <div class="notice">
                @foreach ($errors->all() as $error)
                    <div class="error">{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('platform.colleges.store') }}">
            @csrf
            <div class="field">
                <label for="name">College name</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Swat Nursing College">
            </div>
            <div class="field">
                <label for="slug">Unique college slug</label>
                <input id="slug" name="slug" value="{{ old('slug') }}" required maxlength="80" placeholder="swat-nursing">
            </div>
            <div class="field">
                <label for="email">College email (optional)</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@example.com">
            </div>
            <div class="field">
                <label for="hostname">College domain</label>
                <input id="hostname" name="hostname" value="{{ old('hostname') }}" required maxlength="253" placeholder="swat-nursing.localhost">
                <p class="muted">For local development, use a hostname ending in .localhost. Production domains require DNS TXT verification.</p>
            </div>
            <button type="submit">Create college and database</button>
            <a class="link" href="{{ route('platform.dashboard') }}">Cancel</a>
        </form>
    </div>
</div>
</body>
</html>
