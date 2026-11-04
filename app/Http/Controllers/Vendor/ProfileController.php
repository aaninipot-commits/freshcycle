<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();
        $fruits = $u->batches()->with('fruitType')->get()->pluck('fruitType.name')->unique()->sort()->values();

        return view('vendor.profile', ['user' => $u, 'fruits' => $fruits]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'stall_name' => 'required|string|max:100',
            'contact_number' => 'nullable|string|max:30',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.image' => 'The picture must be a JPG, PNG or WEBP image.',
            'avatar.mimes' => 'The picture must be a JPG, PNG or WEBP image.',
            'avatar.max' => 'The picture must be 2 MB or smaller.',
            'avatar.uploaded' => 'The picture could not be uploaded. Try a smaller image (2 MB or less).',
        ]);
        $user = $request->user();
        $user->update(['name' => $data['name'], 'stall_name' => $data['stall_name'], 'contact_number' => $data['contact_number'] ?? null]);
        if ($request->boolean('remove_avatar')) {
            $user->removeAvatar();
        }
        if ($request->hasFile('avatar')) {
            $user->storeAvatar($request->file('avatar'));
        }
        ActivityLog::record($request->user(), 'Updated profile');

        return redirect()->route('vendor.profile')->with('success', 'Profile updated.');
    }
}
