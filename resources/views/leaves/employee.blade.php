@extends('layouts.app')
@section('title','My Leave')
@section('page-title','My leave')
@section('content')
<style>.leave-grid{display:grid;grid-template-columns:320px 1fr;gap:18px}.card-pad{padding:22px}.card-pad h3{margin:0 0 18px;font-size:15px}.field{margin-bottom:14px}.field label{display:block;font-size:11px;font-weight:700;margin-bottom:7px}.field input,.field select,.field textarea{width:100%;border:1px solid var(--line);border-radius:9px;padding:10px 12px;outline:none}.field textarea{min-height:85px;resize:vertical}.field input:focus,.field select:focus,.field textarea:focus{border-color:#8068e8}.balance-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:16px}.balance{padding:14px 8px;border-radius:12px;text-align:center;background:linear-gradient(135deg,#f8f7ff,#f3f7ff);border:1px solid #eeeafa}.balance strong{display:block;font-size:20px;color:#7259d9}.balance span{font-size:10px;color:var(--muted)}.balance-period{display:flex;align-items:center;justify-content:space-between;margin:-6px 0 14px}.balance-period strong{font-size:13px}.balance-period span{font-size:11px;color:var(--muted)}.duration-summary{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:9px;background:#f7f8fc;border:1px solid var(--line);font-size:12px;margin:-3px 0 14px}.duration-summary strong{color:#7259d9;font-size:14px}.table-wrap{overflow-x:auto}.leave-table{width:100%;border-collapse:collapse}.leave-table th{padding:13px;text-align:left;font-size:10px;text-transform:uppercase;color:#9aa0af;border-bottom:1px solid var(--line)}.leave-table td{padding:13px;border-bottom:1px solid var(--line);font-size:11px}.status{padding:5px 8px;border-radius:7px;font-size:10px;font-weight:700}.pending{background:#fff3d6;color:#a77a20}.approved{background:#e7f8ef;color:#228657}.rejected{background:#ffe9ed;color:#bd4f62}.error{color:#d84d66;font-size:10px;margin-top:5px}@media(max-width:900px){.leave-grid{grid-template-columns:1fr}}@media(max-width:600px){.balance-grid{grid-template-columns:1fr}.balance-period{align-items:flex-start;flex-direction:column;gap:4px}}</style>
<form method="GET" action="{{ route('leaves.index') }}" class="card card-pad" style="margin-bottom:18px;display:flex;gap:10px;align-items:end;flex-wrap:wrap">
<div class="field" style="margin:0;min-width:150px"><label>Year</label><select name="year">@for($year=now()->year-5;$year<=now()->year+2;$year++)<option value="{{ $year }}" {{ $selectedYear==$year?'selected':'' }}>{{ $year }}</option>@endfor</select></div>
<div class="field" style="margin:0;min-width:150px"><label>Month</label><select name="month"><option value="">All months</option>@for($month=1;$month<=12;$month++)<option value="{{ $month }}" {{ (string)$selectedMonth==(string)$month?'selected':'' }}>{{ \Illuminate\Support\Carbon::create()->month($month)->format('F') }}</option>@endfor</select></div>
<button class="btn btn-secondary" type="submit">Filter</button>
<a class="btn" href="{{ route('leaves.index') }}" style="background:transparent;color:var(--muted)">Clear</a>
</form>
<div class="leave-grid">
<div class="card card-pad"><h3>Apply for leave</h3><form class="ajax-form" method="POST" action="{{ route('leaves.store') }}">@csrf
<div class="field"><label>Leave type <span style="color:#d84d66">*</span></label><select name="leave_type_id" required><option value="">Select leave type</option>@foreach($leaveTypes as $type)<option value="{{ $type->id }}" {{ old('leave_type_id')==$type->id?'selected':'' }}>{{ $type->name }} ({{ $type->code }})</option>@endforeach</select>@error('leave_type_id')<div class="error">{{ $message }}</div>@enderror</div>
<div class="field"><label>Duration <span style="color:#d84d66">*</span></label><select name="duration_type" id="durationType" required onchange="toggleHalfDay(this)"><option value="full">Full day</option><option value="half">Half day (0.5)</option></select></div>
<div class="field" id="halfDayPeriodField" style="display:none"><label>Half-day period <span style="color:#d84d66">*</span></label><select name="half_day_period" id="halfDayPeriod"><option value="">Select period</option><option value="morning">Forenoon (Morning)</option><option value="afternoon">Afternoon</option></select></div>
<div class="field"><label>From date <span style="color:#d84d66">*</span></label><input type="date" name="from_date" value="{{ old('from_date') }}" required>@error('from_date')<div class="error">{{ $message }}</div>@enderror</div>
<div class="field"><label>To date <span style="color:#d84d66">*</span></label><input type="date" name="to_date" value="{{ old('to_date') }}" required>@error('to_date')<div class="error">{{ $message }}</div>@enderror</div>
<div class="duration-summary"><span>Calculated leave days</span><strong id="applyLeaveDays">0 day(s)</strong></div>
<div class="field"><label>Reason <span style="color:#d84d66">*</span></label><textarea name="reason" placeholder="Enter your reason" required>{{ old('reason') }}</textarea>@error('reason')<div class="error">{{ $message }}</div>@enderror</div>
<button class="btn btn-primary" style="width:100%" type="submit">Submit application</button></form></div>
<div>
<div class="card card-pad" style="margin-bottom:18px"><h3>Available leave balance</h3><div class="balance-period"><strong>{{ $selectedMonthName }}</strong><span>Balance period</span></div><div class="balance-grid">@foreach($balances as $code=>$days)<div class="balance"><strong>{{ rtrim(rtrim(number_format((float)$days,1,'.',''),'0'),'.') }}</strong><span>{{ $code }} days available</span></div>@endforeach</div>
@if($selectedMonth)<div style="font-size:11px;color:var(--muted);margin-top:8px">Monthly approved usage: @foreach($monthlyUsage as $code=>$months)<strong>{{ $code }} {{ $months[str_pad($selectedMonth,2,'0',STR_PAD_LEFT)] ?? 0 }} days</strong>@endforeach</div>@endif
</div>
<div class="card table-wrap"><table class="leave-table"><thead><tr><th>Leave type</th><th>Dates</th><th>Days</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse($applications as $application)
<tr><td><strong>{{ $application->leaveType->code }}</strong></td><td>{{ $application->from_date->format('M d') }} - {{ $application->to_date->format('M d, Y') }}</td><td><strong>{{ rtrim(rtrim(number_format((float)($application->leave_days ?? ($application->from_date->diffInDays($application->to_date)+1)),1,'.',''),'0'),'.') }} day(s)</strong>@if($application->duration_type==='half')<div style="color:var(--muted);font-size:10px">{{ ucfirst($application->half_day_period ?? '') }}</div>@endif</td><td><span class="status {{ $application->status }}">{{ ucfirst($application->status) }}</span>@if($application->rejection_remarks)<div style="color:var(--muted);margin-top:5px">{{ $application->rejection_remarks }}</div>@endif</td><td>@if($application->status==='pending')<div style="display:flex;gap:6px"><button type="button" class="btn btn-secondary" onclick="openLeaveEdit({{ $application->id }},{{ $application->leave_type_id }},'{{ $application->from_date->format('Y-m-d') }}','{{ $application->to_date->format('Y-m-d') }}',@js($application->reason),'{{ $application->duration_type }}','{{ $application->half_day_period }}')">Edit</button><form class="delete-confirm" data-confirm-text="This pending leave application will be soft deleted." method="POST" action="{{ route('leaves.destroy',$application) }}">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Delete</button></form></div>@else — @endif</td></tr>
@empty<tr><td colspan="5" style="text-align:center;padding:30px;color:var(--muted)">No leave applications.</td></tr>@endforelse</tbody></table></div>{{ $applications->links() }}
</div></div>
<div id="leaveEditModal" class="card" style="display:none;position:fixed;z-index:100;inset:50% auto auto 50%;transform:translate(-50%,-50%);width:min(420px,calc(100% - 28px));padding:22px;box-shadow:0 20px 60px rgba(30,38,70,.24)">
<h3 style="margin-top:0">Edit leave application</h3>
<form id="leaveEditForm" class="ajax-form" method="POST">@csrf @method('PUT')
<div class="field"><label>Leave type <span style="color:#d84d66">*</span></label><select name="leave_type_id" id="editLeaveType" required>@foreach($leaveTypes as $type)<option value="{{ $type->id }}">{{ $type->name }} ({{ $type->code }})</option>@endforeach</select></div>
<div class="field"><label>From date <span style="color:#d84d66">*</span></label><input type="date" name="from_date" id="editFromDate" required></div>
<div class="field"><label>To date <span style="color:#d84d66">*</span></label><input type="date" name="to_date" id="editToDate" required></div>
<div class="duration-summary"><span>Calculated leave days</span><strong id="editLeaveDays">0 day(s)</strong></div>
<div class="field"><label>Reason <span style="color:#d84d66">*</span></label><textarea name="reason" id="editReason" required></textarea></div>
<div class="field"><label>Duration <span style="color:#d84d66">*</span></label><select name="duration_type" id="editDurationType" required onchange="toggleHalfDay(this,true)"><option value="full">Full day</option><option value="half">Half day (0.5)</option></select></div>
<div class="field" id="editHalfDayPeriodField" style="display:none"><label>Half-day period <span style="color:#d84d66">*</span></label><select name="half_day_period" id="editHalfDayPeriod"><option value="">Select period</option><option value="morning">Forenoon (Morning)</option><option value="afternoon">Afternoon</option></select></div>
<div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btn btn-secondary" onclick="closeLeaveEdit()">Cancel</button><button type="submit" class="btn btn-primary">Save changes</button></div>
</form></div>
<script>
function toggleHalfDay(select,edit=false){
    const suffix=edit?'edit':'';
    const toDate=document.querySelector(edit?'#editToDate':'input[name=\"to_date\"]');
    const fromDate=document.querySelector(edit?'#editFromDate':'input[name=\"from_date\"]');
    const periodField=document.querySelector(edit?'#editHalfDayPeriodField':'#halfDayPeriodField');
    const period=document.querySelector(edit?'#editHalfDayPeriod':'#halfDayPeriod');
    if(select.value==='half' && fromDate && toDate){
        toDate.value=fromDate.value;
        if(periodField) periodField.style.display='block';
        if(period) period.required=true;
    } else {
        if(periodField) periodField.style.display='none';
        if(period){period.required=false;period.value='';}
    }
    calculateLeaveDays(edit);
}
function calculateLeaveDays(edit=false){
    const prefix=edit?'edit':'';
    const from=document.querySelector(edit?'#editFromDate':'input[name=\"from_date\"]');
    const to=document.querySelector(edit?'#editToDate':'input[name=\"to_date\"]');
    const duration=document.querySelector(edit?'#editDurationType':'#durationType');
    const output=document.querySelector(edit?'#editLeaveDays':'#applyLeaveDays');
    if(!output) return;
    if(duration?.value==='half'){
        output.textContent='0.5 day(s)';
        return;
    }
    if(!from?.value || !to?.value){
        output.textContent='0 day(s)';
        return;
    }
    const start=new Date(from.value+'T00:00:00');
    const end=new Date(to.value+'T00:00:00');
    const diff=Math.floor((end-start)/86400000)+1;
    output.textContent=(diff>0?diff:0)+' day(s)';
}
function openLeaveEdit(id,typeId,fromDate,toDate,reason,durationType,halfDayPeriod){
    document.getElementById('leaveEditModal').style.display='block';
    document.getElementById('leaveEditForm').action='/leaves/'+id;
    document.getElementById('editLeaveType').value=typeId;
    document.getElementById('editFromDate').value=fromDate;
    document.getElementById('editToDate').value=toDate;
    document.getElementById('editReason').value=reason;
    document.getElementById('editDurationType').value=durationType||'full';
    document.getElementById('editHalfDayPeriod').value=halfDayPeriod||'';
    toggleHalfDay(document.getElementById('editDurationType'),true);
    calculateLeaveDays(true);
}
function closeLeaveEdit(){document.getElementById('leaveEditModal').style.display='none';}
document.querySelectorAll('input[name="from_date"]').forEach(function(input){
    input.addEventListener('change',function(){
        const duration=document.querySelector('#durationType');
        if(duration&&duration.value==='half'){
            const toDate=document.querySelector('input[name="to_date"]');
            if(toDate) toDate.value=this.value;
        }
        calculateLeaveDays(false);
    });
});
document.querySelector('input[name="to_date"]')?.addEventListener('change',function(){calculateLeaveDays(false);});
document.querySelector('#durationType')?.addEventListener('change',function(){calculateLeaveDays(false);});
document.querySelector('#editFromDate')?.addEventListener('change',function(){
    if(document.querySelector('#editDurationType')?.value==='half'){
        document.querySelector('#editToDate').value=this.value;
    }
    calculateLeaveDays(true);
});
document.querySelector('#editToDate')?.addEventListener('change',function(){calculateLeaveDays(true);});
document.querySelector('#editDurationType')?.addEventListener('change',function(){calculateLeaveDays(true);});
</script>
@endsection
