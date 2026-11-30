@extends('layouts.app')
@section('title','GEPG & LUKU operations')
@section('heading','GEPG & LUKU operations')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Payment and callback operations</h4><div class="small-muted">Each request from the Postman collection has its own operation card.</div></div>
<div class="alert alert-warning"><strong>Payment actions can initiate transactions.</strong> Callback actions can change gateway payment status. Review the request body and gateway response for each operation.</div>
@if($result)<div class="panel p-3 mb-3"><div class="d-flex justify-content-between align-items-center mb-2"><div class="section-title">Most recent gateway response</div><span class="badge text-bg-success">HTTP {{ $result['status'] }}</span></div>@if($result['correlation_id'])<div class="small-muted mb-2">Reference: {{ $result['correlation_id'] }}</div>@endif<pre class="response-json mb-0">{{ json_encode($result['body'], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE) }}</pre></div>@endif
<ul class="nav nav-tabs operation-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#gepg-operations" type="button">GEPG <span class="badge rounded-pill">5</span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#luku-operations" type="button">LUKU <span class="badge rounded-pill">6</span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#nmb-operations" type="button">NMB <span class="badge rounded-pill">1</span></button></li>
</ul>
<div class="tab-content">
    @foreach(['gepg'=>'GEPG','luku'=>'LUKU','payout'=>'NMB'] as $prefix=>$groupLabel)
    <div class="tab-pane fade {{ $loop->first?'show active':'' }}" id="{{ $prefix==='payout'?'nmb':$prefix }}-operations" role="tabpanel">
        <div class="row g-3">
            @foreach($operations as $key=>$operation)
                @if(str_starts_with($key,$prefix.'.'))
                <div class="col-xl-6"><div class="panel h-100 p-3 operation-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2"><div class="section-title">{{ $operation['label'] }}</div><span class="badge text-bg-light border">{{ $operation['verb'] }}</span></div>
                    <div class="small-muted font-monospace mb-3">{{ $operation['path'] }}</div>
                    <form method="POST" action="{{ route('payment-tests.send') }}">@csrf<input type="hidden" name="operation" value="{{ $key }}">
                        <label class="form-label small fw-semibold" for="payload-{{ $key }}">Request body (JSON)</label>
                        <textarea id="payload-{{ $key }}" name="payloads[{{ $key }}]" class="form-control font-monospace payload-editor" rows="11" spellcheck="false" required>{{ old('payloads.'.$key, json_encode($examples[$key], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)) }}</textarea>
                        @error('payload_'.$key)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @error('payloads.'.$key)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        <div class="d-flex justify-content-between align-items-center gap-2 mt-3"><span class="small-muted">{{ $operation['changes_state']?'May change payment records':'Lookup request' }}</span><button class="btn btn-sm btn-primary"><i class="bi bi-play-fill me-1"></i>Run operation</button></div>
                    </form>
                </div></div>
                @endif
            @endforeach
        </div>
    </div>
    @endforeach
</div>
@endsection
@push('styles')<style>
.operation-tabs{border-bottom:1px solid #c8cacc;gap:.45rem}.operation-tabs .nav-link{color:#68737c;border:1px solid #d3d8dc;border-radius:.35rem .35rem 0 0;background:#edf0f2;padding:.7rem 1rem;font-weight:650}.operation-tabs .nav-link.active{color:#27323a;background:#fff;border-color:#c8cacc #c8cacc #fff;box-shadow:inset 0 3px 0 var(--elma-orange)}.operation-tabs .badge{background:#dfe5e8;color:#51606a;margin-left:.35rem}.operation-card{border-top:3px solid #e0a13e}.payload-editor{font-size:.78rem;min-height:210px}.response-json{white-space:pre-wrap;overflow-wrap:anywhere;background:#20272d;color:#e7edf2;padding:1rem;border-radius:.35rem;max-height:560px;overflow:auto}
</style>@endpush
