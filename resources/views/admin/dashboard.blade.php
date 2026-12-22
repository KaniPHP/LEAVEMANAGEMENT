@extends('layouts.app')
@section('title','Admin Dashboard')
@section('page-title','Admin Dashboard')
@section('content')
<style>.welcome h2{margin:0;font-size:24px}.welcome p{margin:7px 0 24px;color:var(--muted);font-size:13px}.stats{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}.stat{padding:17px}.stat strong{display:block;font-size:22px;margin:10px 0 3px}.stat span{font-size:11px;color:var(--muted)}.stat-icon{width:38px;height:38px;border-radius:10px;display:grid;place-items:center}.content-grid{display:grid;grid-template-columns:1.6fr 1fr;gap:16px;margin-top:18px}.panel{overflow:hidden}.panel-head{display:flex;justify-content:space-between;padding:16px 18px;border-bottom:1px solid var(--line)}.panel-head h3{margin:0;font-size:15px}.panel-head a{font-size:11px;color:var(--purple);font-weight:700}.request-row{display:grid;grid-template-columns:1.5fr 1fr 1fr;padding:13px 18px;border-bottom:1px solid var(--line);font-size:11px}.request-row:last-child{border-bottom:0}.status{padding:5px 8px;border-radius:7px;font-size:10px;font-weight:700}.pending{background:#fff3d6;color:#a77a20}.approved{background:#e7f8ef;color:#228657}.rejected{background:#ffe9ed;color:#bd4f62}@media(max-width:1000px){.stats{grid-template-columns:repeat(3,1fr)}.content-grid{grid-template-columns:1fr}}@media(max-width:600px){.stats{grid-template-columns:1fr 1fr}.request-row{grid-template-columns:1fr 1fr}}
</style>
<div class="welcome"><h2>Good morning, {{ auth()->user()->name }}</h2><p>Review leave activity and team information.</p></div>
<form method="GET" action="{{ route('dashboard') }}" class="card" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;padding:12px;margin-bottom:18px">
<div style="font-size:11px;font-weight:700">Year<select name="year" style="display:block;margin-top:6px;padding:8px;border:1px solid var(--line);border-radius:8px">@for($year=now()->year-5;$year<=now()->year+2;$year++)<option value="{{ $year }}" {{ $selectedYear==$year?'selected':'' }}>{{ $year }}</option>@endfor</select></div>
<div style="font-size:11px;font-weight:700">Month<select name="month" style="display:block;margin-top:6px;padding:8px;border:1px solid var(--line);border-radius:8px"><option value="">All months</option>@for($month=1;$month<=12;$month++)<option value="{{ $month }}" {{ (string)$selectedMonth==(string)$month?'selected':'' }}>{{ \Illuminate\Support\Carbon::create()->month($month)->format('F') }}</option>@endfor</select></div>
<button class="btn btn-secondary" type="submit">Filter</button><a class="btn" href="{{ route('dashboard') }}" style="background:transparent;color:var(--muted)">Clear</a></form>
<div class="stats">
<div class="card stat"><div class="stat-icon" style="background:#eeeafd;color:#8068e8">♙</div><strong>{{ $employeeCount }}</strong><span>Employees</span></div>
<div class="card stat"><div class="stat-icon" style="background:#eaf7ff;color:#63aadc">◷</div><strong>{{ $totalLeaves }}</strong><span>Total applications</span></div>
<div class="card stat"><div class="stat-icon" style="background:#fff3d6;color:#b58a30">⌛</div><strong>{{ $pendingLeaves }}</strong><span>Pending</span></div>
<div class="card stat"><div class="stat-icon" style="background:#e7f8ef;color:#228657">✓</div><strong>{{ $approvedLeaves }}</strong><span>Approved</span></div>
<div class="card stat"><div class="stat-icon" style="background:#ffe9ed;color:#bd4f62">×</div><strong>{{ $rejectedLeaves }}</strong><span>Rejected</span></div>
</div>
<div class="content-grid">
<div class="card panel"><div class="panel-head"><h3>Recent leave requests</h3><a href="{{ route('leave-requests.index') }}">View all →</a></div>
@forelse($applications as $application)<div class="request-row"><strong>{{ $application->user->name }}</strong><span>{{ $application->leaveType->code }} · {{ $application->from_date->format('M d') }}</span><span class="status {{ $application->status }}">{{ ucfirst($application->status) }}</span></div>@empty<div style="padding:28px;text-align:center;color:var(--muted);font-size:12px">No leave requests yet.</div>@endforelse
<div style="padding:12px 18px">{{ $applications->links() }}</div>
</div>
<div class="card panel"><div class="panel-head"><h3>Recent employees</h3><a href="{{ route('employees.index') }}">View all →</a></div>
@foreach($recentEmployees as $employee)<div class="request-row" style="grid-template-columns:1fr 1fr"><strong>{{ $employee->name }}</strong><span>{{ $employee->department ?: 'General' }}</span></div>@endforeach
</div>
</div>
@endsection
