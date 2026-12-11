@extends('layouts.app')
@section('title','Invoice branding')
@section('heading','Invoice branding')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Invoice branding</h4><div class="small-muted">These details appear on generated and shared invoices.</div></div>
<form method="POST" action="{{ route('settings.invoice-branding.update') }}" enctype="multipart/form-data" class="panel p-3 p-lg-4">@csrf @method('PUT')
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="company-name">Company name</label><input class="form-control" id="company-name" name="company_name" maxlength="150" required value="{{ old('company_name',$settings->company_name) }}"></div>
        <div class="col-md-6"><label class="form-label" for="tagline">Tagline</label><input class="form-control" id="tagline" name="tagline" maxlength="180" value="{{ old('tagline',$settings->tagline) }}"></div>
        <div class="col-md-6"><label class="form-label" for="brand-email">Contact email</label><input class="form-control" id="brand-email" type="email" name="email" value="{{ old('email',$settings->email) }}"></div>
        <div class="col-md-6"><label class="form-label" for="brand-phone">Contact phone</label><input class="form-control" id="brand-phone" name="phone" maxlength="60" value="{{ old('phone',$settings->phone) }}"></div>
        <div class="col-12"><label class="form-label" for="brand-address">Address</label><textarea class="form-control" id="brand-address" name="address" rows="2" maxlength="1000">{{ old('address',$settings->address) }}</textarea></div>
        <div class="col-md-6"><label class="form-label" for="tax-identification-number">Tax identification number</label><input class="form-control" id="tax-identification-number" name="tax_identification_number" maxlength="80" value="{{ old('tax_identification_number',$settings->tax_identification_number) }}" placeholder="Biller TIN"></div>
        <div class="col-md-6"><label class="form-label" for="vat-registration-number">VAT registration number</label><input class="form-control" id="vat-registration-number" name="vat_registration_number" maxlength="80" value="{{ old('vat_registration_number',$settings->vat_registration_number) }}" placeholder="Biller VAT number"></div>
        <div class="col-12"><label class="form-label" for="recipient-address">NMB billing address</label><textarea class="form-control" id="recipient-address" name="recipient_address" rows="2" maxlength="1000" placeholder="Recipient address shown on Craft-to-NMB invoices">{{ old('recipient_address',$settings->recipient_address) }}</textarea></div>
        <div class="col-12"><h3 class="h6 fw-bold mb-0 mt-2">Invoice bank details</h3><div class="form-text">Optional. These details are shown on Craft-to-NMB invoices when configured.</div></div>
        <div class="col-md-6"><label class="form-label" for="bank-account-name">Account name</label><input class="form-control" id="bank-account-name" name="bank_account_name" maxlength="150" value="{{ old('bank_account_name',$settings->bank_account_name) }}" placeholder="Bank account holder"></div>
        <div class="col-md-6"><label class="form-label" for="bank-name">Bank name</label><input class="form-control" id="bank-name" name="bank_name" maxlength="150" value="{{ old('bank_name',$settings->bank_name) }}" placeholder="Bank name"></div>
        <div class="col-md-6"><label class="form-label" for="bank-account-number">Account number</label><input class="form-control" id="bank-account-number" name="bank_account_number" maxlength="80" value="{{ old('bank_account_number',$settings->bank_account_number) }}" placeholder="Account number"></div>
        <div class="col-md-6"><label class="form-label" for="bank-swift">SWIFT / BIC</label><input class="form-control" id="bank-swift" name="bank_swift" maxlength="30" value="{{ old('bank_swift',$settings->bank_swift) }}" placeholder="SWIFT / BIC code"></div>
        <div class="col-md-6"><label class="form-label" for="primary-color">Primary color</label><div class="input-group"><input class="form-control form-control-color" id="primary-color" type="color" name="primary_color" value="{{ old('primary_color',$settings->primary_color??'#175b8c') }}"><span class="input-group-text">Invoice headings</span></div></div>
        <div class="col-md-6"><label class="form-label" for="accent-color">Accent color</label><div class="input-group"><input class="form-control form-control-color" id="accent-color" type="color" name="accent_color" value="{{ old('accent_color',$settings->accent_color??'#e89125') }}"><span class="input-group-text">Highlights</span></div></div>
        <div class="col-md-8"><label class="form-label" for="logo">Invoice logo</label><input class="form-control" id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"><div class="form-text">PNG, JPG, or WebP up to 2 MB.</div></div>
        @if($settings->logo_path)<div class="col-md-4 d-flex align-items-end gap-2"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings->logo_path) }}" alt="Current invoice logo" style="max-width:150px;max-height:64px;object-fit:contain"><label class="form-check"><input class="form-check-input" type="checkbox" name="remove_logo" value="1"><span class="form-check-label">Remove logo</span></label></div>@endif
        <div class="col-12"><label class="form-label" for="footer-note">Invoice footer note</label><textarea class="form-control" id="footer-note" name="footer_note" rows="3" maxlength="1000">{{ old('footer_note',$settings->footer_note) }}</textarea></div>
    </div>
    <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save branding</button></div>
</form>
@endsection
