@extends('layouts.app')
@section('title','Source DB Browser')
@section('heading','Source database browser')
@section('content')
<div class="mb-3"><h2 class="h4 fw-bold mb-1">Source database browser</h2><p class="small-muted mb-0">Read-only access to configured SQL Server tables · separate connection</p></div>
<div class="alert alert-warning"><strong>Read-only mode.</strong> This module cannot insert, update, delete, or run SQL commands. Credential-like fields and request/response payload fields are redacted.</div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
<div class="panel p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3 class="section-title mb-1">Available tables</h3><div class="small-muted">Only the table names configured for this module are shown.</div></div><span class="badge text-bg-light border">{{ count($tables) }} available</span></div>
    @if($tables)
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Schema</th><th>Table</th><th>Type</th><th class="text-end">Action</th></tr></thead><tbody>
            @foreach($tables as $key=>$target)
                <tr><td><span class="text-muted">{{ $target['schema'] }}</span></td><td class="fw-semibold">{{ $target['name'] }}</td><td><span class="badge text-bg-light border">Table</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('database.show',$key) }}">Browse rows <i class="bi bi-arrow-right ms-1"></i></a></td></tr>
            @endforeach
        </tbody></table></div>
    @elseif(!$error)
        <div class="text-center py-5 text-muted"><i class="bi bi-database-x fs-2 d-block mb-2"></i>No configured tables were found on the source server.</div>
    @endif
</div>
<div class="small-muted mt-3">This browser uses a separate SQL Server connection. Configure `SOURCE_DB_*` values and grant that SQL account SELECT access only.</div>
@endsection
