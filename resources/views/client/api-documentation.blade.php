@extends('layouts.client')
@section('title','API documentation')
@section('heading','API documentation')
@section('content')
<div class="mb-3"><h2 class="h5 fw-bold mb-1">API documentation</h2><div class="small-muted">Gateway operations used by your client portal account: {{ $clientId }}.</div></div>

<div class="alert alert-info"><strong>Access and security:</strong> the portal makes gateway requests on your behalf and scopes transaction and billing data to your client account. Gateway credentials stay on the server. This page does not issue API credentials for direct integrations.</div>

<section class="panel p-3 p-lg-4 mb-3">
    <h3 class="section-title mb-1">Payment search</h3>
    <div class="small-muted mb-3">The portal uses this operation to list your transactions. Date filters are inclusive.</div>
    <div class="font-monospace bg-light border rounded p-2 mb-3">GET /api/v1/payments</div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Parameter</th><th>Meaning</th></tr></thead><tbody>
        <tr><td><code>clientId</code></td><td>Set by the portal from your signed-in client account.</td></tr>
        <tr><td><code>service</code></td><td><code>GEPG</code>, <code>LUKU</code>, or <code>ALL</code>.</td></tr>
        <tr><td><code>status</code></td><td>Filter by payment status, such as <code>SUCCESS</code>, <code>PENDING</code>, or <code>FAILED</code>.</td></tr>
        <tr><td><code>fromDate</code>, <code>toDate</code></td><td>Inclusive dates in <code>YYYY-MM-DD</code> format.</td></tr>
        <tr><td><code>page</code>, <code>pageSize</code></td><td>Page number and page size. The gateway accepts up to 200 records per page.</td></tr>
    </tbody></table></div>
</section>

<section class="panel p-3 p-lg-4 mb-3">
    <h3 class="section-title mb-1">Billing statement</h3>
    <div class="small-muted mb-3">The portal retrieves your monthly statement, including the current month when available.</div>
    <div class="font-monospace bg-light border rounded p-2">GET /api/v1/billing?clientId={{ $clientId }}&amp;period=YYYY-MM</div>
</section>

<section class="panel p-3 p-lg-4">
    <h3 class="section-title mb-1">Transaction charge quote</h3>
    <div class="small-muted mb-3">Returns a live quote for a GEPG or LUKU transaction.</div>
    <div class="font-monospace bg-light border rounded p-2 mb-3">GET /api/v1/charges?service=GEPG&amp;amount=25000.00</div>
    <div class="small-muted">The portal shows the transaction charge, total payable, and available Craft/client fee portions. It does not display internal bank fee allocations.</div>
</section>

<div class="small-muted mt-3">For a direct API integration, ask your client administrator about access provisioning and the applicable API contract.</div>
@endsection
