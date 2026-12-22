@extends('layouts.app')
@section('title','Dashboard')
@section('page-title','Dashboard')
@section('content')
<style>
.welcome h2{margin:0;font-size:24px}.welcome p{margin:7px 0 24px;color:var(--muted);font-size:13px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.stat{padding:18px}.stat-icon{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;margin-bottom:12px}.stat strong{display:block;font-size:22px}.stat span{font-size:11px;color:var(--muted)}.panels{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:18px}.panel{padding:20px}.panel h3{margin:0 0 16px;font-size:15px}.balance-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-top:1px solid var(--line)}.balance-row strong{color:var(--purple)}.quick{display:inline-flex}.table-row{display:grid;grid-template-columns:1fr 1fr 1fr}.status{padding:5px 8px;border-radius:7px;font-size:10px;font-weight:700}.pending{background:#fff3d6;color:#a77a20}.approved{background:#e7f8ef;color:#228657}.rejected{background:#ffe9ed;color:#bd4f62}@media(max-width:900px){.stats{grid-template-columns:1fr 1fr}.panels{grid-template-columns:1fr}}@media(max-width:600px){.stats{grid-template-columns:1fr}}
</style>
<div class="welcome"><h2>Hello, {{ auth()->user()->name }}!</h2><p>Manage your leave requests and available balance.</p></div>
<form method="GET" action="{{ route('dashboard') }}" class="card" style="display:flex;gap:10px;align-items:end;padding:12px;margin-bottom:18px">
<div style="font-size:11px;font-weight:700">Year<select name="year" style="display:block;margin-top:6px;padding:8px;border:1px solid var(--line);border-radius:8px">@for($year=now()->year-5;$year<=now()->year+2;$year++)<option value="{{ $year }}" {{ $selectedYear==$year?'selected':'' }}>{{ $year }}</option>@endfor</select></div>
<div style="font-size:11px;font-weight:700">Month<select name="month" style="display:block;margin-top:6px;padding:8px;border:1px solid var(--line);border-radius:8px"><option value="">All months</option>@for($month=1;$month<=12;$month++)<option value="{{ $month }}" {{ (string)$selectedMonth==(string)$month?'selected':'' }}>{{ \Illuminate\Support\Carbon::create()->month($month)->format('F') }}</option>@endfor</select></div>
<button class="btn btn-secondary" type="submit">Filter</button><a class="btn" href="{{ route('dashboard') }}" style="background:transparent;color:var(--muted)">Clear</a></form>
<div class="stats">
<div class="card stat"><div class="stat-icon" style="background:#eeeafd;color:#8068e8">◷</div><strong>{{ $totalLeaves }}</strong><span>Total applications</span></div>
<div class="card stat"><div class="stat-icon" style="background:#fff3d6;color:#b58a30">⌛</div><strong>{{ $pendingLeaves }}</strong><span>Pending leaves</span></div>
<div class="card stat"><div class="stat-icon" style="background:#e7f8ef;color:#228657">✓</div><strong>{{ $approvedLeaves }}</strong><span>Approved leaves</span></div>
<div class="card stat"><div class="stat-icon" style="background:#ffe9ed;color:#bd4f62">×</div><strong>{{ $rejectedLeaves }}</strong><span>Rejected leaves</span></div>
</div>
<div class="panels">
<div class="card panel"><h3>Available leave balance — {{ $selectedYear }}</h3>
@foreach($balances as $code=>$days)<div class="balance-row"><span>{{ $code }}</span><strong>{{ $days }} day(s)</strong></div>@endforeach
</div>
<div class="card panel"><h3>Quick action</h3><p style="color:var(--muted);font-size:12px">Need time away? Submit a new leave application for approval.</p><a class="btn btn-primary" href="{{ route('leaves.index') }}">Apply for leave</a></div>
</div>
@endsection
