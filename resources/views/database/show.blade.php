@extends('layouts.app')
@section('title',$table['name'])
@section('heading','Source database browser')
@push('styles')
<style>
    .db-browser .db-grid{font-size:.78rem;white-space:nowrap}
    .db-browser .db-grid th{position:sticky;top:0;background:#f0f1f2;z-index:1}
    .db-browser .db-grid td{max-width:340px;overflow:hidden;text-overflow:ellipsis}
    .db-browser .db-cell{display:block;max-width:320px;overflow:hidden;text-overflow:ellipsis}
    .db-browser .db-redacted{color:#777;font-style:italic}
</style>
@endpush
@section('content')
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div><a class="small text-decoration-none" href="{{ route('database.index') }}"><i class="bi bi-arrow-left me-1"></i>All tables</a><h2 class="h4 fw-bold mt-2 mb-1">{{ $table['schema'] }}.{{ $table['name'] }}</h2><div class="small-muted">Read-only table view · values over 2,000 characters are truncated</div></div>
    <span class="badge text-bg-warning"><i class="bi bi-eye me-1"></i>Read only</span>
</div>
<div class="alert alert-warning py-2 small">Credential, token, account-number, and payload-like columns are redacted. This browser has no SQL editor or data modification actions.</div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if(!$error)
<div class="panel p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-lg-5"><label for="q" class="form-label small">Search text columns</label><input id="q" class="form-control" name="q" value="{{ $input['q'] ?? '' }}" maxlength="100" placeholder="Search this table"></div>
        <div class="col-6 col-lg-3"><label for="sort" class="form-label small">Sort by</label><select id="sort" class="form-select" name="sort">@foreach($columns as $column)<option value="{{ $column }}" @selected(($input['sort'] ?? $columns[0] ?? '')===$column)>{{ $column }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label for="direction" class="form-label small">Direction</label><select id="direction" class="form-select" name="direction"><option value="desc" @selected(($input['direction'] ?? 'desc')==='desc')>Descending</option><option value="asc" @selected(($input['direction'] ?? '')==='asc')>Ascending</option></select></div>
        <div class="col-6 col-lg-1"><label for="perPage" class="form-label small">Rows</label><select id="perPage" class="form-select" name="perPage">@foreach([25,50,100,200] as $size)<option value="{{ $size }}" @selected(($input['perPage'] ?? 50)==$size)>{{ $size }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-1 d-grid"><button class="btn btn-primary">Go</button></div>
    </form>
</div>
<div class="db-browser panel p-0 overflow-hidden">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-3 border-bottom"><div class="section-title">Rows</div><div class="small-muted">Page {{ $records->currentPage() }} · {{ count($rows) }} rows shown{{ !empty($input['q']) ? ' · filtered' : '' }}</div></div>
    @if($rows)
    <div class="table-responsive" style="max-height:70vh"><table class="table table-sm table-hover db-grid mb-0"><thead><tr>@foreach($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead><tbody>
        @foreach($rows as $row)<tr>@foreach($columns as $column)@php($value=$row[$column] ?? null)<td>@if($value === '[REDACTED]')<span class="db-cell db-redacted">[REDACTED]</span>@elseif($value === null)<span class="db-cell text-muted">NULL</span>@else<span class="db-cell" title="{{ is_scalar($value) ? (string)$value : '' }}">{{ is_scalar($value) ? $value : json_encode($value) }}</span>@endif</td>@endforeach</tr>@endforeach
    </tbody></table></div>
    @else
    <div class="text-center py-5 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2"></i>No rows found for this page or search.</div>
    @endif
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-top"><span class="small-muted">{{ $records->hasMorePages() ? 'More rows are available.' : 'End of results.' }}</span><div class="d-flex gap-2">@if($records->previousPageUrl())<a class="btn btn-sm btn-outline-secondary" href="{{ $records->previousPageUrl() }}">Previous</a>@endif @if($records->nextPageUrl())<a class="btn btn-sm btn-outline-primary" href="{{ $records->nextPageUrl() }}">Next</a>@endif</div></div>
</div>
@endif
@endsection
