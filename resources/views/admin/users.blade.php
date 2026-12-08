@extends('layouts.admin')
@section('title', 'Manage Users')
@section('content')
<h1 class="h3 mb-4">Manage Users</h1>

<div class="card mb-4"><div class="card-body">
<h2 class="h5 fw-bold mb-3">Create Admin Account</h2>
<form method="POST" action="{{ route('admin.users.store') }}" class="row g-3">
@csrf
<div class="col-md-6"><label class="form-label" for="admin_full_name">Full Name</label><input id="admin_full_name" class="form-control" name="full_name" value="{{ old('full_name') }}" required></div>
<div class="col-md-6"><label class="form-label" for="admin_email">Email</label><input id="admin_email" type="email" class="form-control" name="email" value="{{ old('email') }}" required></div>
<div class="col-md-4"><label class="form-label" for="admin_phone">Phone</label><input id="admin_phone" class="form-control" name="phone" value="{{ old('phone') }}" required></div>
<div class="col-md-4"><label class="form-label" for="admin_password">Password</label><div class="input-group"><input id="admin_password" type="password" class="form-control" name="password" minlength="12" required autocomplete="new-password"><button class="btn btn-outline-secondary" type="button" data-password-toggle="admin_password" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
<div class="col-md-4"><label class="form-label" for="admin_password_confirmation">Confirm Password</label><div class="input-group"><input id="admin_password_confirmation" type="password" class="form-control" name="password_confirmation" minlength="12" required autocomplete="new-password"><button class="btn btn-outline-secondary" type="button" data-password-toggle="admin_password_confirmation" aria-label="Show confirm password" aria-pressed="false" title="Show confirm password"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
<div class="col-12"><button class="btn btn-jq" type="submit">Create Admin</button></div>
</form>
</div></div>

<div class="card mb-4"><div class="card-body">
<form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end" data-autosubmit role="search">
<div class="col-md-5"><label class="form-label" for="user_search">Search users &amp; customers</label><input id="user_search" type="search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Name, email, or phone"></div>
<div class="col-sm-6 col-md-3"><label class="form-label" for="user_role">Role</label><select id="user_role" class="form-select" name="role"><option value="">All roles</option>@foreach(['Customer', 'Admin', 'Owner'] as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>@endforeach</select></div>
<div class="col-sm-6 col-md-2"><label class="form-label" for="user_status">Status</label><select id="user_status" class="form-select" name="status"><option value="">All</option><option value="Active" @selected(request('status') === 'Active')>Active</option><option value="Inactive" @selected(request('status') === 'Inactive')>Inactive</option></select></div>
<div class="col-md-2 d-grid"><button class="btn btn-jq" type="submit">Filter</button></div>
</form>
</div></div>

<div class="card"><div class="card-body table-responsive">
<table class="table align-middle">
<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
@forelse($users as $user)
<tr>
<td>{{ $user->full_name }}</td><td>{{ $user->email }}</td>
<td>
@if($user->role->role_name === 'Owner')
<span class="badge text-bg-dark">Owner</span>
@else
<form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex gap-2">
@csrf @method('PATCH')
<select class="form-select form-select-sm" name="role_id" aria-label="Role">
@foreach($roles as $role)<option value="{{ $role->role_id }}" @selected($user->role_id === $role->role_id)>{{ $role->role_name }}</option>@endforeach
</select>
<button class="btn btn-sm btn-outline-dark" type="submit">Save</button>
</form>
@endif
</td>
<td>{{ $user->status }}</td>
<td>
@if($user->role->role_name !== 'Owner')
<form method="POST" action="{{ route('admin.users.status', $user) }}">
@csrf @method('PATCH')
<input type="hidden" name="status" value="{{ $user->status === 'Active' ? 'Inactive' : 'Active' }}">
<button class="btn btn-sm {{ $user->status === 'Active' ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">
{{ $user->status === 'Active' ? 'Deactivate' : 'Activate' }}
</button>
</form>
@endif
</td>
</tr>
@empty
<tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>
@endforelse
</tbody>
</table>
</div></div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
