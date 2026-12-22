@extends('layouts.app')
@section('title','Employees')
@section('page-title','Employees')
@section('content')
<style>
    .toolbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px}.toolbar h2{margin:0;font-size:20px}.search{display:flex;align-items:center;gap:8px}.search input{width:230px;height:40px;border:1px solid var(--line);border-radius:9px;padding:0 12px;background:#fff}.table-wrap{overflow-x:auto}.employee-table{width:100%;border-collapse:collapse}.employee-table th{padding:14px 18px;text-align:left;color:#9aa0af;font-size:10px;text-transform:uppercase;letter-spacing:.08em;border-bottom:1px solid var(--line)}.employee-table td{padding:14px 18px;border-bottom:1px solid var(--line);font-size:12px}.employee-table tr:last-child td{border-bottom:0}.person{display:flex;align-items:center;gap:10px}.person-avatar{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;color:#fff;font-size:11px;font-weight:800;background:linear-gradient(135deg,#70b9ed,#9b75dc)}.person strong{display:block}.person span{display:block;color:var(--muted);font-size:10px;margin-top:3px}.pill{display:inline-block;padding:6px 9px;border-radius:8px;background:#f0edfb;color:#715bc2;font-size:10px;font-weight:700}.actions{display:flex;justify-content:flex-end;gap:6px}.icon-action{width:32px;height:32px;border:1px solid var(--line);border-radius:8px;background:#fff;display:grid;place-items:center;color:#7d8498}.delete-action{border:0;background:none;color:#dc6d82;cursor:pointer}
    @media(max-width:700px){.toolbar{align-items:flex-start;gap:12px}.toolbar form{display:none}.employee-table th:nth-child(3),.employee-table td:nth-child(3){display:none}.employee-table th,.employee-table td{padding:12px 10px}}
</style>
<div class="toolbar"><h2>All employees <span style="color:#a5aabc;font-size:13px">({{ $employees->total() }})</span></h2><div style="display:flex;gap:8px"><form class="search" method="GET" action="{{ route('employees.index') }}"><input type="search" name="search" value="{{ request('search') }}" placeholder="Search employees"><button class="btn btn-secondary" type="submit">Search</button></form><a class="btn btn-primary" href="{{ route('employees.create') }}">+ Add employee</a></div></div>
<div class="card table-wrap">
    <table class="employee-table"><thead><tr><th>Employee</th><th>Department</th><th>Designation</th><th style="text-align:right">Actions</th></tr></thead><tbody>
    @forelse($employees as $employee)
    <tr><td><div class="person"><div class="person-avatar">{{ strtoupper(substr($employee->name,0,2)) }}</div><div><strong>{{ $employee->name }}</strong><span>{{ $employee->email }}</span></div></div></td><td><span class="pill">{{ $employee->department ?: 'General' }}</span></td><td>{{ $employee->designation ?: 'Employee' }}</td><td><div class="actions"><a class="icon-action" href="{{ route('employees.show',['employee'=>$employee->id]) }}" title="View">◉</a><a class="icon-action" href="{{ route('employees.edit',['employee'=>$employee->id]) }}" title="Edit">✎</a><form class="delete-confirm" data-confirm-text="The employee will be soft deleted." method="POST" action="{{ route('employees.destroy',['employee'=>$employee->id]) }}">@csrf @method('DELETE')<button class="delete-action icon-action" title="Delete">⌫</button></form></div></td></tr>
    @empty
    <tr><td colspan="4" style="text-align:center;padding:36px;color:var(--muted)">No employees found.</td></tr>
    @endforelse
    </tbody></table>
</div>
{{ $employees->links() }}
@endsection
