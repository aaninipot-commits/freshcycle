@extends('layouts.app')
@section('title', $vendor->stall_name)
@section('content')
    <p style="margin-bottom:10px"><a href="{{ route('admin.vendors.index') }}" style="color:#E8620A">← Vendor Accounts</a></p>
    <div class="card" style="display:flex;align-items:center;gap:14px">
        @include('partials.avatar', ['u' => $vendor, 'size' => 'lg'])
        <div style="flex:1"><h1 style="font-size:20.5px">{{ $vendor->stall_name }}</h1><div class="muted small">{{ $vendor->name }} · Vendor</div></div>
        <span class="pill st-{{ $vendor->status }}">{{ ucfirst($vendor->status) }}</span>
    </div>
    @if ($vendor->status_reason && in_array($vendor->status, ['suspended', 'rejected']))
        <div class="flash info"><i class="bi bi-info-circle-fill"></i><span>Reason: {{ $vendor->status_reason }}</span></div>
    @endif

    <div class="rep-grid" style="grid-template-columns:1fr 1fr">
        <div class="card">
            <h2 class="sec">Account details</h2>
            <div class="kv" style="grid-template-columns:130px 1fr;font-size:14px">
                <span class="muted">Email</span><span style="word-break:break-all">{{ $vendor->email }}</span>
                <span class="muted">Contact number</span><span>{{ $vendor->contact_number ?: '—' }}</span>
                <span class="muted">Registered</span><span>{{ $vendor->created_at->format('M j, Y') }}</span>
                <span class="muted">Last login</span><span>{{ $vendor->last_login_at ? $vendor->last_login_at->format('M j, Y · g:i A') : 'Never' }}</span>
            </div>
        </div>
        <div class="card">
            <h2 class="sec">Usage summary</h2>
            <div class="row2">
                <div class="mini" style="display:block;margin:0"><div class="box">batches recorded<b>{{ $batchCount }}</b></div></div>
                <div class="mini" style="display:block;margin:0"><div class="box">fruit types<b>{{ $fruitCount }}</b></div></div>
            </div>
            <p class="muted small mt">Inventory, sales, and waste records stay private to the vendor.</p>
        </div>
    </div>

    <div class="card">
        <h2 class="sec">Account actions</h2>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            @if ($vendor->status === 'pending')
                <form method="POST" action="{{ route('admin.vendors.approve', $vendor) }}">@csrf<button class="btn btn-orange" type="submit">Approve registration</button></form>
                <button class="btn btn-outline" data-open="rejectModal">Reject registration</button>
            @endif
            @if ($vendor->status === 'active')
                <button class="btn btn-outline" data-open="resetModal">Reset password</button>
                <button class="btn btn-outline" data-open="suspendModal">Suspend account</button>
            @endif
            @if ($vendor->status === 'suspended')
                <form method="POST" action="{{ route('admin.vendors.reactivate', $vendor) }}">@csrf<button class="btn btn-orange" type="submit">Reactivate account</button></form>
            @endif
            <button class="btn btn-danger" data-open="deleteModal">Delete account</button>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="resetModal">
        <div class="modal confirm">
            <div class="big-ico" style="background:#FFC184;color:#a5560a"><i class="bi bi-key-fill"></i></div>
            <h3>Reset password?</h3>
            <p>A temporary password will be created for {{ $vendor->email }}. The vendor must choose a new one at next login.</p>
            <form method="POST" action="{{ route('admin.vendors.reset', $vendor) }}">@csrf
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Cancel</button><button type="submit" class="btn btn-primary">Reset</button></div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="suspendModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-person-slash"></i></div>
            <h3>Suspend {{ $vendor->stall_name }}?</h3>
            <p>They cannot log in until you reactivate the account.</p>
            @include('partials.errors', ['modal' => 'suspendModal'])
            <form method="POST" action="{{ route('admin.vendors.suspend', $vendor) }}">@csrf
                <input type="hidden" name="_modal" value="suspendModal">
                <label style="text-align:left">Reason</label>
                <select class="input" name="reason">
                    @foreach (['Broke the terms of use', 'Suspicious activity', 'Requested by the vendor', 'Other'] as $r)<option>{{ $r }}</option>@endforeach
                </select>
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Cancel</button><button type="submit" class="btn btn-primary">Suspend</button></div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="rejectModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-x-lg"></i></div>
            <h3>Reject registration?</h3>
            <p>The vendor will see the reason when they try to log in.</p>
            @include('partials.errors', ['modal' => 'rejectModal'])
            <form method="POST" action="{{ route('admin.vendors.reject', $vendor) }}">@csrf
                <input type="hidden" name="_modal" value="rejectModal">
                <label style="text-align:left">Reason for rejection</label>
                <input class="input" name="reason" maxlength="150" required placeholder="e.g. Could not verify the stall">
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Cancel</button><button type="submit" class="btn btn-primary">Reject</button></div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="deleteModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <h3>Delete {{ $vendor->stall_name }}?</h3>
            <p>This permanently deletes the account with all its inventory, sales, and waste records. This cannot be undone.</p>
            <form method="POST" action="{{ route('admin.vendors.destroy', $vendor) }}">@csrf @method('DELETE')
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Cancel</button><button type="submit" class="btn btn-primary">Delete account</button></div>
            </form>
        </div>
    </div>
@endsection
