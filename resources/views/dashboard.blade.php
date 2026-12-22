@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('content')
<style>
    .welcome{display:flex;justify-content:space-between;align-items:end;margin-bottom:24px}.welcome h2{margin:0;font-size:24px}.welcome p{margin:7px 0 0;color:var(--muted);font-size:13px}
    .stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-bottom:22px}.stat{padding:20px;display:flex;align-items:center;gap:14px}.stat-icon{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;font-size:20px}.stat strong{display:block;font-size:24px}.stat span{color:var(--muted);font-size:12px}
    .grid{display:grid;grid-template-columns:1.6fr 1fr;gap:18px}.section-head{display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid var(--line)}.section-head h3{margin:0;font-size:15px}.section-head a{color:var(--purple);font-size:12px;font-weight:700}
    .employee-row{display:grid;grid-template-columns:minmax(180px,1.4fr) 1fr 1fr 36px;align-items:center;padding:13px 20px;border-bottom:1px solid var(--line);font-size:12px}.employee-row:last-child{border-bottom:0}.employee-person{display:flex;align-items:center;gap:10px}.mini-avatar{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;color:#fff;font-size:11px;font-weight:800}.employee-person strong{display:block;font-size:12px}.employee-person span{color:var(--muted);font-size:10px}.dept-pill{display:inline-block;padding:6px 9px;border-radius:8px;background:#eef8ff;color:#5797bd;font-weight:700}
    .activity{padding:8px 20px}.activity-item{display:flex;gap:11px;padding:13px 0}.activity-dot{width:8px;height:8px;border-radius:50%;background:#8c72df;margin-top:5px}.activity-item strong{display:block;font-size:12px}.activity-item span{color:var(--muted);font-size:10px}
    @media(max-width:900px){.grid{grid-template-columns:1fr}.stats{grid-template-columns:repeat(3,1fr)}}@media(max-width:600px){.stats{grid-template-columns:1fr}.welcome{align-items:flex-start}.employee-row{grid-template-columns:minmax(150px,1fr) 1fr 34px}.employee-row>div:nth-child(3){display:none}}
</style>
<div class="welcome"><div><h2>Hello, {{ auth()->user()->name }}!</h2><p>Here is what is happening with your team today.</p></div></div>
<div class="stats">
    <div class="card stat"><div class="stat-icon" style="background:#eeeafd;color:#8068e8">♙</div><div><strong>{{ $employeeCount }}</strong><span>Total employees</span></div></div>
    <div class="card stat"><div class="stat-icon" style="background:#eaf7ff;color:#63aadc">◫</div><div><strong>{{ $departmentCount }}</strong><span>Departments</span></div></div>
    <div class="card stat"><div class="stat-icon" style="background:#fff1f5;color:#df7c9a">✓</div><div><strong>100%</strong><span>Profile complete</span></div></div>
</div>
<div class="grid">
    <section class="card"><div class="section-head"><h3>Recent employees</h3><a href="{{ route('employees.index') }}">View all →</a></div>
        @forelse($recentEmployees as $employee)
        <div class="employee-row">
            <div class="employee-person"><div class="mini-avatar" style="background:linear-gradient(135deg,#65bff7,#a479df)">{{ strtoupper(substr($employee->name,0,2)) }}</div><div><strong>{{ $employee->name }}</strong><span>{{ $employee->email }}</span></div></div>
            <div><span class="dept-pill">{{ $employee->department ?: 'General' }}</span></div>
            <div style="color:var(--muted)">{{ $employee->designation ?: 'Employee' }}</div>
            <a href="{{ route('employees.edit',['employee'=>$employee->id]) }}" title="Edit">⋯</a>
        </div>
        @empty
        <div style="padding:30px;text-align:center;color:var(--muted)">No employees yet.</div>
        @endforelse
    </section>
    <section class="card"><div class="section-head"><h3>Team activity</h3></div><div class="activity">
        @foreach($recentEmployees->take(4) as $employee)
        <div class="activity-item"><div class="activity-dot"></div><div><strong>{{ $employee->name }} joined the directory</strong><span>{{ $employee->created_at->diffForHumans() }}</span></div></div>
        @endforeach
        @if($recentEmployees->isEmpty())<div style="padding:20px 0;color:var(--muted);font-size:12px">No recent activity.</div>@endif
    </div></section>
</div>
@endsection
