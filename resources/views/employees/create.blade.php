@extends('layouts.app')
@section('title','Add Employee')
@section('page-title','Add employee')
@section('content')
<style>.form-card{max-width:760px;margin:0 auto;padding:26px}.form-card h2{margin:0 0 6px;font-size:18px}.form-card>p{margin:0 0 24px;color:var(--muted);font-size:12px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.field label{display:block;font-size:12px;font-weight:700;margin-bottom:8px}.field input{width:100%;height:46px;border:1px solid var(--line);border-radius:9px;padding:0 12px;outline:none}.field input:focus{border-color:#8068e8;box-shadow:0 0 0 3px #8068e812}.field-error{color:#d84d66;font-size:11px;margin-top:6px}.form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:24px;padding-top:18px;border-top:1px solid var(--line)}@media(max-width:600px){.form-grid{grid-template-columns:1fr}.form-card{padding:18px}}</style>
<div class="card form-card"><h2>Employee details</h2><p>Add a new member to the company directory.</p>
<form class="ajax-form" method="POST" action="{{ route('employees.store') }}">@csrf
<div class="form-grid">
<div class="field"><label for="name">Full name <span style="color:#d84d66">*</span></label><input id="name" name="name" value="{{ old('name') }}" placeholder="e.g. Alex Morgan" required>@error('name')<div class="field-error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="email">Email address <span style="color:#d84d66">*</span></label><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="alex@company.com" required>@error('email')<div class="field-error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="department">Department <span style="color:#d84d66">*</span></label><input id="department" name="department" value="{{ old('department') }}" placeholder="e.g. Engineering" required>@error('department')<div class="field-error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="designation">Designation <span style="color:#d84d66">*</span></label><input id="designation" name="designation" value="{{ old('designation') }}" placeholder="e.g. Frontend Developer" required>@error('designation')<div class="field-error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="password">Password <span style="color:#d84d66">*</span></label><input id="password" type="password" name="password" placeholder="Minimum 8 characters" required>@error('password')<div class="field-error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="password_confirmation">Confirm password <span style="color:#d84d66">*</span></label><input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repeat password" required></div>
</div>
<div class="form-actions"><a class="btn btn-secondary" href="{{ route('employees.index') }}">Cancel</a><button class="btn btn-primary" type="submit">Add employee</button></div>
</form></div>
@endsection
