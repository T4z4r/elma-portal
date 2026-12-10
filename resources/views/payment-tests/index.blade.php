@extends('layouts.app')
@section('title','GEPG & LUKU operations')
@section('heading','GEPG & LUKU operations')
@section('content')
@php($showHistoryTab=session()->has('payment_test_operation_id'))
<div class="mb-3"><h4 class="fw-bold mb-1">Payment and callback operations</h4><div class="small-muted">Unique IDs are generated for you. Each request and response is saved in your operation history.</div></div>
<div class="alert alert-warning"><strong>Payment actions can initiate transactions.</strong> Callback actions can change gateway payment status. Check account and reference values before submitting.</div>
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
<ul class="nav portal-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link {{ $showHistoryTab?'':'active' }}" data-bs-toggle="tab" data-bs-target="#gepg-operations" type="button">GEPG <span class="badge rounded-pill">5</span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#luku-operations" type="button">LUKU <span class="badge rounded-pill">6</span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#nmb-operations" type="button">NMB <span class="badge rounded-pill">1</span></button></li>
    <li class="nav-item"><button class="nav-link {{ $showHistoryTab?'active':'' }}" data-bs-toggle="tab" data-bs-target="#saved-operations" type="button">Saved requests <span class="badge rounded-pill">{{ $history->count() }}</span></button></li>
</ul>
<div class="tab-content">
    @foreach(['gepg'=>'GEPG','luku'=>'LUKU','payout'=>'NMB'] as $prefix=>$groupLabel)
    <div class="tab-pane fade {{ $loop->first && !$showHistoryTab?'show active':'' }}" id="{{ $prefix==='payout'?'nmb':$prefix }}-operations" role="tabpanel">
        <div class="row g-3">
            @foreach($operations as $key=>$operation)
                @if(str_starts_with($key,$prefix.'.'))
                @php($form=$forms[$key])
                @php($formKey=str_replace('.','_',$key))
                <div class="col-xl-6"><div class="panel h-100 p-3 operation-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2"><div class="section-title">{{ $operation['label'] }}</div><span class="badge text-bg-light border">{{ $operation['verb'] }}</span></div>
                    <div class="small-muted font-monospace mb-3">{{ $operation['path'] }}</div>
                    <form id="{{ $formKey }}" method="POST" action="{{ route('payment-tests.send') }}">@csrf<input type="hidden" name="operation" value="{{ $key }}">
                        @if(($presets[$key] ?? collect())->isNotEmpty())
                        <div class="d-flex flex-wrap align-items-end gap-2 mb-3"><div class="flex-grow-1"><label class="form-label small fw-semibold" for="preset-{{ $formKey }}">Saved variable sets</label><select class="form-select form-select-sm" id="preset-{{ $formKey }}" data-load-preset><option value="">Choose a saved set</option>@foreach($presets[$key] as $preset)<option value="{{ $preset->id }}" data-fields="{{ json_encode($preset->fields, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_TAG) }}">{{ $preset->name }}</option>@endforeach</select></div><button type="button" class="btn btn-sm btn-outline-primary" data-apply-preset>Reuse variables</button></div>
                        @else
                        <div class="d-flex flex-wrap align-items-end gap-2 mb-3"><div class="flex-grow-1"><label class="form-label small fw-semibold" for="preset-{{ $formKey }}">Saved variable sets</label><select class="form-select form-select-sm" id="preset-{{ $formKey }}" data-load-preset disabled><option value="">No saved sets yet</option></select></div><button type="button" class="btn btn-sm btn-outline-primary" data-apply-preset disabled>Reuse variables</button></div>
                        @endif
                        <div class="row g-2">
                            @foreach($form['fields'] as $field)
                            @php($oldKey='fields.'.$formKey.'.'.$field['name'])
                            <div class="col-md-6"><label class="form-label small fw-semibold" for="{{ $formKey }}-{{ $field['name'] }}">{{ $field['label'] }}</label><input class="form-control form-control-sm" id="{{ $formKey }}-{{ $field['name'] }}" name="fields[{{ $formKey }}][{{ $field['name'] }}]" type="{{ $field['type'] }}" value="{{ old($oldKey,$field['default']) }}" @if($field['type']==='number' && $field['step']!=='') step="{{ $field['step'] }}" @endif @if(in_array('required',$field['rules'],true)) required @endif></div>
                            @endforeach
                        </div>
                        @foreach($form['repeaters'] ?? [] as $repeater)
                        @php($repeaterName='fields['.$formKey.']['.$repeater['name'].']')
                        @php($repeaterOld='fields.'.$formKey.'.'.$repeater['name'])
                        <div class="form-repeater mt-3" data-repeater data-next-index="{{ count($repeater['defaults']) }}">
                            <div class="d-flex justify-content-between align-items-center mb-2"><div class="small fw-semibold">{{ $repeater['label'] }}</div><button type="button" class="btn btn-outline-secondary btn-sm" data-add-row><i class="bi bi-plus-lg me-1"></i>Add row</button></div>
                            <div data-rows>
                                @foreach(old($repeaterOld,$repeater['defaults']) as $rowIndex=>$row)
                                <div class="row g-2 align-items-end repeater-row mb-2">
                                    @foreach($repeater['fields'] as $field)
                                    @php($oldKey=$repeaterOld.'.'.$rowIndex.'.'.$field['name'])
                                    <div class="col"><label class="form-label small">{{ $field['label'] }}</label><input class="form-control form-control-sm" name="{{ $repeaterName }}[{{ $rowIndex }}][{{ $field['name'] }}]" type="{{ $field['type'] }}" value="{{ old($oldKey,$row[$field['name']] ?? $field['default']) }}" @if($field['type']==='number' && $field['step']!=='') step="{{ $field['step'] }}" @endif @if(in_array('required',$field['rules'],true)) required @endif></div>
                                    @endforeach
                                    <div class="col-auto"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row aria-label="Remove row"><i class="bi bi-trash"></i></button></div>
                                </div>
                                @endforeach
                            </div>
                            <template data-row-template><div class="row g-2 align-items-end repeater-row mb-2">@foreach($repeater['fields'] as $field)<div class="col"><label class="form-label small">{{ $field['label'] }}</label><input class="form-control form-control-sm" name="{{ $repeaterName }}[__INDEX__][{{ $field['name'] }}]" type="{{ $field['type'] }}" @if($field['type']==='number' && $field['step']!=='') step="{{ $field['step'] }}" @endif @if(in_array('required',$field['rules'],true)) required @endif></div>@endforeach<div class="col-auto"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row aria-label="Remove row"><i class="bi bi-trash"></i></button></div></div></template>
                        </div>
                        @endforeach
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-3"><span class="small-muted">{{ $operation['changes_state']?'May change payment records':'Lookup request' }}</span><div class="d-flex flex-wrap align-items-end gap-2"><div><label class="form-label small mb-1" for="preset-name-{{ $formKey }}">Save variables as</label><input class="form-control form-control-sm" id="preset-name-{{ $formKey }}" name="preset_name" maxlength="80" placeholder="e.g. Test client"></div><button class="btn btn-sm btn-outline-primary" type="submit" formaction="{{ route('payment-tests.presets.store') }}" formmethod="POST" name="save_preset" value="1"><i class="bi bi-bookmark-plus me-1"></i>Save variables</button><button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-play-fill me-1"></i>Run operation</button></div></div>
                    </form>
                </div></div>
                @endif
            @endforeach
        </div>
    </div>
    @endforeach
    <div class="tab-pane fade {{ $showHistoryTab?'show active':'' }}" id="saved-operations" role="tabpanel">
        <div class="panel p-3"><div class="section-title mb-3">Saved requests and responses</div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Date</th><th>Operation</th><th>Unique ID</th><th>Operation ID</th><th>Status</th><th>Action</th></tr></thead><tbody>
        @forelse($history as $operationLog)
            <tr><td class="text-nowrap">{{ $operationLog->created_at->format('d M Y H:i:s') }}</td><td>{{ $operations[$operationLog->operation]['label'] ?? $operationLog->operation }}</td><td class="font-monospace small">{{ $operationLog->unique_id ? \\App\\Support\\TransactionReference::display($operationLog->unique_id, str_starts_with($operationLog->operation, 'gepg.') ? 'GEPG' : 'LUKU') : '—' }}</td><td class="font-monospace small">{{ $operationLog->operation_id }}</td><td><span class="badge {{ $operationLog->success?'text-bg-success':'text-bg-danger' }}">{{ $operationLog->http_status ? 'HTTP '.$operationLog->http_status : 'No response' }}</span></td><td><button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#operation-log-{{ $operationLog->id }}">Show</button></td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-4">No saved operations yet.</td></tr>@endforelse
        </tbody></table></div></div>
    </div>
</div>
@foreach($history as $operationLog)
<div class="modal fade" id="operation-log-{{ $operationLog->id }}" tabindex="-1" aria-labelledby="operation-log-title-{{ $operationLog->id }}" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><div><h2 class="modal-title fs-5" id="operation-log-title-{{ $operationLog->id }}">{{ $operations[$operationLog->operation]['label'] ?? $operationLog->operation }}</h2><div class="small-muted">{{ $operationLog->created_at->format('d M Y H:i:s') }} · Operation ID: {{ $operationLog->operation_id }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3"><div class="col-lg-6"><div class="fw-semibold mb-2">Request</div><pre class="response-json">{{ json_encode($operationLog->request_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE) }}</pre></div><div class="col-lg-6"><div class="fw-semibold mb-2">Response</div><pre class="response-json">{{ json_encode($operationLog->response_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE) }}</pre></div></div></div><div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button></div></div></div></div>
@endforeach
@endsection
@push('styles')<style>
.operation-card{border-top:3px solid #e0a13e}.repeater-row{padding:.7rem;background:#f1f3f4;border-radius:.35rem}.response-json{white-space:pre-wrap;overflow-wrap:anywhere;background:#20272d;color:#e7edf2;padding:1rem;border-radius:.35rem;max-height:560px;overflow:auto}
</style>@endpush
@push('scripts')<script>
document.addEventListener('click', event => {
    const applyPreset = event.target.closest('[data-apply-preset]');
    if (applyPreset) {
        const form = applyPreset.closest('form');
        const select = form?.querySelector('[data-load-preset]');
        const option = select?.selectedOptions[0];
        if (!option?.dataset.fields) return;
        const fields = JSON.parse(option.dataset.fields);
        const setValue = (name, value) => {
            const input = Array.from(form.querySelectorAll('[name]')).find(candidate => candidate.name === name);
            if (input) input.value = value ?? '';
        };
        Object.entries(fields).forEach(([key, value]) => {
            if (Array.isArray(value)) {
                const repeater = form.querySelector('[data-repeater]');
                if (!repeater) return;
                const rows = repeater.querySelector('[data-rows]');
                const template = repeater.querySelector('[data-row-template]');
                rows.querySelectorAll('.repeater-row').forEach(row => row.remove());
                const savedRows = value.length ? value : [{}];
                savedRows.forEach((row, index) => {
                    const fragment = template.content.cloneNode(true);
                    fragment.querySelectorAll('[name]').forEach(input => {
                        input.name = input.name.replaceAll('__INDEX__', String(index));
                        const match = input.name.match(/\[([a-zA-Z0-9_]+)\]$/);
                        if (match) input.value = row[match[1]] ?? '';
                    });
                    rows.append(fragment);
                });
                repeater.dataset.nextIndex = String(savedRows.length);
            } else {
                setValue(`fields[${form.querySelector('[name="operation"]').value.replaceAll('.', '_')}][${key}]`, value);
            }
        });
        return;
    }
    const add = event.target.closest('[data-add-row]');
    if (add) {
        const repeater = add.closest('[data-repeater]');
        const index = Number(repeater.dataset.nextIndex || 0);
        const fragment = repeater.querySelector('[data-row-template]').content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach(input => input.name = input.name.replaceAll('__INDEX__', String(index)));
        repeater.querySelector('[data-rows]').append(fragment);
        repeater.dataset.nextIndex = String(index + 1);
    }
    const remove = event.target.closest('[data-remove-row]');
    if (remove) remove.closest('.repeater-row').remove();
});
document.querySelectorAll('[data-load-preset]').forEach(select => select.addEventListener('change', () => {
    const button = select.closest('form')?.querySelector('[data-apply-preset]');
    if (button) button.disabled = !select.selectedOptions[0]?.dataset.fields;
}));
</script>@endpush
