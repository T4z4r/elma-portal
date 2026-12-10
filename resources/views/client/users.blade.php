@extends('layouts.client')
@section('title','Manage client users')
@section('content')
<div class="mb-3"><h1 class="h4 fw-bold mb-1">Manage users</h1><div class="small-muted">Manage accounts belonging to {{ auth('client')->user()->client_id }}. New or reset passwords must be changed at first sign-in.</div></div>
<div class="row g-3 align-items-start">
    <div class="col-lg-5"><section class="panel p-3"><h2 class="h6 fw-bold mb-3">Add client user</h2><form method="POST" action="{{ route('client.users.store') }}">@csrf
        <div class="mb-2"><label class="form-label small" for="user-name">Full name</label><input class="form-control" id="user-name" name="name" value="{{ old('name') }}" required></div>
        <div class="mb-2"><label class="form-label small" for="user-email">Email</label><input class="form-control" id="user-email" type="email" name="email" value="{{ old('email') }}" required></div>
        <div class="mb-2"><label class="form-label small" for="user-title">Title</label><input class="form-control" id="user-title" name="title" value="{{ old('title') }}"></div>
        <div class="mb-2"><label class="form-label small" for="user-phone">Phone</label><input class="form-control" id="user-phone" name="phone" value="{{ old('phone') }}"></div>
        <div class="mb-2"><label class="form-label small" for="user-password">Temporary password</label><input class="form-control" id="user-password" type="password" name="password" minlength="12" required></div>
        <div class="mb-3"><label class="form-label small" for="user-password-confirmation">Confirm temporary password</label><input class="form-control" id="user-password-confirmation" type="password" name="password_confirmation" minlength="12" required></div>
        <button class="btn btn-primary">Create user</button>
    </form></section></div>
    <div class="col-lg-7"><section class="panel p-3"><h2 class="h6 fw-bold mb-3">Client accounts</h2><form method="GET" action="{{ route('client.users.index') }}" class="row g-2 align-items-end mb-3"><div class="col-md-7"><label class="form-label small" for="user-search">Search users</label><input class="form-control" id="user-search" name="search" value="{{ $search }}" placeholder="Name, email or title"></div><div class="col-md-3"><label class="form-label small" for="user-status">Status</label><select class="form-select" id="user-status" name="status"><option value="all" @selected($status==='all')>All</option><option value="active" @selected($status==='active')>Active</option><option value="inactive" @selected($status==='inactive')>Inactive</option></select></div><div class="col-auto d-flex gap-2"><button class="btn btn-primary">Filter</button><a class="btn btn-outline-secondary" href="{{ route('client.users.index') }}">Reset</a></div></form><div class="table-responsive"><table class="table align-middle"><thead><tr><th>User</th><th>Access</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td><div class="fw-semibold">{{ $user->name }}</div><div class="small-muted">{{ $user->email }}</div></td><td>{{ ucfirst($user->client_role) }}</td><td><span class="badge {{ $user->is_active?'text-bg-success':'text-bg-secondary' }}">{{ $user->is_active?'Active':'Inactive' }}</span></td><td><details><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="panel p-2 mt-2" method="POST" action="{{ route('client.users.update',$user) }}">@csrf @method('PUT')
                <input class="form-control form-control-sm mb-2" name="name" value="{{ $user->name }}" required aria-label="Name">
                <input class="form-control form-control-sm mb-2" type="email" name="email" value="{{ $user->email }}" required aria-label="Email">
                <input class="form-control form-control-sm mb-2" name="title" value="{{ $user->title }}" placeholder="Title">
                <input class="form-control form-control-sm mb-2" name="phone" value="{{ $user->phone }}" placeholder="Phone">
                <select class="form-select form-select-sm mb-2" name="is_active"><option value="1" @selected($user->is_active)>Active</option><option value="0" @selected(!$user->is_active)>Inactive</option></select>
                <input class="form-control form-control-sm mb-2" type="password" name="password" minlength="12" placeholder="New temporary password (optional)">
                <input class="form-control form-control-sm mb-2" type="password" name="password_confirmation" minlength="12" placeholder="Confirm temporary password">
                <button class="btn btn-primary btn-sm">Save user</button>
            </form></details></td></tr>
        @empty<tr><td colspan="4" class="text-center text-secondary">No client users found.</td></tr>@endforelse
    </tbody></table></div>@if($users->hasPages()){{ $users->links() }}@endif</section></div>
</div>
@endsection
