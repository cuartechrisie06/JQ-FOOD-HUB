@extends('layouts.admin')
@section('title', 'Manage Users')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Manage Users</h1>
        <p class="text-muted small mb-0">Admin and Owner role assignments are managed directly in the database for security.</p>
    </div>
</div>

<div class="card mb-4"><div class="card-body">
<form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end" data-autosubmit role="search">
<div class="col-md-5"><label class="form-label" for="user_search">Search users &amp; customers</label><input id="user_search" type="search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Name, email, or phone"></div>
<div class="col-sm-6 col-md-3"><label class="form-label" for="user_role">Role</label><select id="user_role" class="form-select" name="role"><option value="">All roles</option>@foreach(['Customer', 'Admin', 'Owner'] as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>@endforeach</select></div>
<div class="col-sm-6 col-md-2"><label class="form-label" for="user_status">Status</label><select id="user_status" class="form-select" name="status"><option value="">All</option><option value="Active" @selected(request('status') === 'Active')>Active</option><option value="Inactive" @selected(request('status') === 'Inactive')>Inactive</option></select></div>
<div class="col-md-2 d-grid"><button class="btn btn-jq" type="submit">Filter</button></div>
</form>
@if(request()->filled('search') || request()->filled('role') || request()->filled('status'))
<div class="mt-2">
<a class="small text-decoration-none text-danger fw-semibold" href="{{ route('admin.users.index') }}"><i class="bi bi-x-circle" aria-hidden="true"></i> Clear filters</a>
</div>
@endif
</div></div>

<div class="card overflow-hidden"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
<tbody>
@forelse($users as $user)
<tr>
<td>{{ $user->full_name }}</td><td>{{ $user->email }}</td>
<td>
@if($user->role->role_name === 'Owner')
<span class="badge text-bg-dark">Owner</span>
@elseif($user->role->role_name === 'Admin')
<span class="badge text-bg-danger">Admin</span>
@else
<span class="badge text-bg-light border text-dark">Customer</span>
@endif
</td>
<td>
<span class="badge-status {{ $user->status === 'Active' ? 'badge-success' : 'badge-secondary' }}">{{ $user->status }}</span>
</td>
<td class="text-end text-nowrap">
@if($user->role->role_name !== 'Owner')
<form method="POST" action="{{ route('admin.users.status', $user) }}" data-once @if($user->status === 'Active') data-confirm="Deactivate {{ $user->full_name }} ({{ $user->email }})? They will be signed out and unable to log in." data-confirm-label="Yes, deactivate" @endif>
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
<div class="mt-4 d-flex justify-content-center">{{ $users->links() }}</div>
@endsection
