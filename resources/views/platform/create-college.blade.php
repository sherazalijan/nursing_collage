@extends('layouts.platform')

@section('title', 'Provision New College | NEXUS SuperAdmin')

@section('content')
<div style="max-width:780px; margin:0 auto;">
    <div style="margin-bottom:20px;">
        <a href="{{ route('platform.colleges') }}" class="muted" style="font-size:13px;">← Back to College Registry</a>
        <h1 style="font-size:24px; font-weight:800; color:var(--ink); margin:6px 0 4px 0;">Provision a New College Tenant</h1>
        <p class="muted" style="margin:0;">
            This automatically provisions a separate, isolated PostgreSQL database and restricted database role for the institution.
        </p>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('platform.colleges.store') }}">
            @csrf

            <div style="margin-bottom:18px;">
                <label for="name" style="display:block; font-weight:700; margin-bottom:6px; font-size:13px;">College / Institution Name <span style="color:var(--red);">*</span></label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Peshawar Institute of Nursing Sciences" style="width:100%; padding:11px 14px; border:1px solid var(--line); border-radius:7px; font-size:13.5px; outline:none;" oninput="suggestSlug(this.value)">
            </div>

            <div style="margin-bottom:18px;">
                <label for="slug" style="display:block; font-weight:700; margin-bottom:6px; font-size:13px;">Unique Tenant Identifier (Slug) <span style="color:var(--red);">*</span></label>
                <input id="slug" name="slug" value="{{ old('slug') }}" required maxlength="80" placeholder="e.g. peshawar-nursing" style="width:100%; padding:11px 14px; border:1px solid var(--line); border-radius:7px; font-size:13.5px; outline:none; font-family:monospace;">
                <div class="muted" style="margin-top:4px; font-size:11.5px;">Lowercase letters, numbers, and hyphens only. Used internally for database role naming.</div>
            </div>

            <div style="margin-bottom:18px;">
                <label for="email" style="display:block; font-weight:700; margin-bottom:6px; font-size:13px;">Official Contact Email (Optional)</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="e.g. info@peshawarnursing.edu.pk" style="width:100%; padding:11px 14px; border:1px solid var(--line); border-radius:7px; font-size:13.5px; outline:none;">
            </div>

            <div style="margin-bottom:22px;">
                <label for="hostname" style="display:block; font-weight:700; margin-bottom:6px; font-size:13px;">Initial College Domain / Hostname <span style="color:var(--red);">*</span></label>
                <input id="hostname" name="hostname" value="{{ old('hostname') }}" required maxlength="253" placeholder="e.g. peshawar.localhost or portal.peshawarnursing.edu.pk" style="width:100%; padding:11px 14px; border:1px solid var(--line); border-radius:7px; font-size:13.5px; outline:none; font-family:monospace;">
                <div class="muted" style="margin-top:4px; font-size:11.5px;">For local testing on your machine, use a hostname ending in <code>.localhost</code> (e.g. <code>peshawar.localhost</code>). Additional custom domains can be added later!</div>
            </div>

            <!-- Initial College Admin Login -->
            <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:16px; margin-bottom:20px;">
                <div style="font-weight:700; font-size:13px; color:#1e3a8a; margin-bottom:4px;">🔐 Initial College Admin Account (Must Change Password on 1st Login)</div>
                <div class="muted" style="margin-bottom:12px; font-size:11.5px;">
                    Creates the Admin account using their email as username with starter password <code>12345678</code> (or custom password). They will be forced to set a new password upon first login.
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px;">
                    <div>
                        <label for="admin_name" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Admin Name</label>
                        <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" placeholder="e.g. Principal / Admin" style="width:100%; padding:9px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px; background:#fff;">
                    </div>
                    <div>
                        <label for="admin_username" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Admin Email / Username</label>
                        <input id="admin_username" name="admin_username" value="{{ old('admin_username') }}" placeholder="Leave blank -> admin@domain (or enter email)" style="width:100%; padding:9px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px; background:#fff; font-family:monospace;">
                    </div>
                    <div>
                        <label for="admin_password" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Starter Password</label>
                        <input id="admin_password" name="admin_password" type="text" value="{{ old('admin_password') }}" placeholder="Leave blank -> 12345678 (easy starter)" style="width:100%; padding:9px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px; background:#fff; font-family:monospace;">
                    </div>
                </div>
            </div>

            <!-- Pre-seeding and activation options -->
            <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:16px; margin-bottom:24px;">
                <div style="font-weight:700; font-size:13px; color:var(--ink); margin-bottom:10px;">Setup & Onboarding Preferences</div>

                <div style="margin-bottom:10px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer; font-weight:600; color:var(--ink);">
                        <input type="checkbox" name="seed_demo" value="1" style="width:auto;">
                        ⚡ Pre-populate with comprehensive mock data (~1,000 students, 35 faculty, timetable, fee challans)
                    </label>
                    <div class="muted" style="margin-left:24px; font-size:11px;">Ideal for client demonstrations and training. Creates realistic clinical schedules, class rosters, and fee vouchers.</div>
                </div>

                <div>
                    <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer; font-weight:600; color:var(--ink);">
                        <input type="checkbox" name="activate_now" value="1" checked style="width:auto;">
                        Approve and activate tenant access immediately
                    </label>
                </div>
            </div>

            <div style="display:flex; gap:12px; align-items:center;">
                <button type="submit" class="btn" style="background:var(--blue); padding:11px 22px; font-size:14px; font-weight:700;">
                    🚀 Provision College & Create Database
                </button>
                <a href="{{ route('platform.colleges') }}" class="btn gray" style="padding:11px 18px; font-size:14px;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function suggestSlug(val) {
    const slugInput = document.getElementById('slug');
    const hostInput = document.getElementById('hostname');
    if (!slugInput.value || slugInput.dataset.touched !== 'true') {
        const slug = val.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        slugInput.value = slug;
        if (!hostInput.value || hostInput.dataset.touched !== 'true') {
            hostInput.value = slug ? (slug + '.localhost') : '';
        }
    }
}
document.getElementById('slug').addEventListener('input', function() {
    this.dataset.touched = 'true';
});
document.getElementById('hostname').addEventListener('input', function() {
    this.dataset.touched = 'true';
});
</script>
@endpush
