@extends('layouts.tenant')

@section('title', 'Examination Analytics | NEXUS')
@section('crumb', 'Academic Operations / Examinations / Analytics')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    h1{font-size:23px;margin:0 0 5px}
    h2{font-size:17px;margin:0 0 10px}
    h3{font-size:15px;margin:0 0 10px}
    .muted{color:var(--muted);font-size:13px;line-height:1.5}
    .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
    label{display:block;font-size:12px;font-weight:650;margin-bottom:5px;color:#58677d}
    input,select{width:100%;border:1px solid #dce3ed;border-radius:7px;padding:9px 10px;font:inherit;font-size:13px;background:#fff}
    .pill{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;background:#eef4ff;color:#2456a6}
    .pill.warn{background:#fff8eb;color:#8a5200}
    .pill.bad{background:#fff0ed;color:#a83225}
    ol{margin:8px 0;padding-left:20px;font-size:13px;line-height:1.7}
    @media(max-width:800px){.grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Examination Analytics &amp; Reports</h1>
            <div class="muted">Merit rankings, component marks leaderboard, subject pass/fail summaries, grade distribution, and missing marks detection.</div>
        </div>
        <a href="{{ route('tenant.exams.index') }}" class="btn gray">&larr; Examination Management</a>
    </div>

    @include('admin.examinations._analytics')
@endsection
