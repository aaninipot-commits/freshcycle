@extends('layouts.app')
@section('title', 'Profile')
@section('content')
    <div class="card">
        <div class="page-head"><h1>Profile</h1></div>
        <div class="profile-top">
            @include('partials.avatar', ['u' => $user, 'size' => 'lg'])
            <div class="who"><div class="nm">{{ $user->name }}</div><div class="muted small">Vendor</div></div>
            <button class="btn btn-outline" data-open="editProfileModal">Edit Profile</button>
        </div>
        <div class="set-box">
            <h3>Account Details</h3>
            <div class="kv">
                <span>Stall Name</span><span>{{ $user->stall_name }}</span>
                <span>Email</span><span>{{ $user->email }}</span>
                <span>Contact Number</span><span>{{ $user->contact_number ?: '—' }}</span>
                <span>Fruits Sold</span><span>{{ $fruits->isEmpty() ? 'Added automatically when you record batches' : $fruits->implode(', ') }}</span>
            </div>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="editProfileModal">
        <div class="modal">
            <button type="button" class="x" data-close aria-label="Close">&times;</button>
            <h3>Edit profile</h3>
            @include('partials.errors', ['modal' => 'editProfileModal'])
            <form method="POST" action="{{ route('vendor.profile.update') }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="editProfileModal">
                <div class="avatar-edit">
                    @include('partials.avatar', ['u' => $user, 'size' => 'lg'])
                    <div style="flex:1">
                        <label style="margin:0 0 4px">Profile picture</label>
                        <input class="input" type="file" name="avatar" accept="image/png,image/jpeg,image/webp">
                        <div class="muted small" style="margin-top:4px">JPG, PNG or WEBP, up to 2 MB.</div>
                        @if ($user->avatar)<label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove current picture</label>@endif
                    </div>
                </div>
                <label>Vendor name</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required>
                <label>Stall name</label><input class="input" name="stall_name" value="{{ old('stall_name', $user->stall_name) }}" required>
                <label>Contact number</label><input class="input" name="contact_number" value="{{ old('contact_number', $user->contact_number) }}">
                <label>Fruits sold</label><input class="input" value="{{ $fruits->implode(', ') ?: 'Updated automatically from your inventory' }}" readonly>
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection
