<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportRequest;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'total' => User::vendors()->whereIn('status', ['active', 'suspended'])->count(),
            'pending' => User::vendors()->where('status', 'pending')->count(),
            'open' => SupportRequest::where('status', '!=', 'resolved')->count(),
            'suspended' => User::vendors()->where('status', 'suspended')->count(),
            'recent' => User::vendors()->latest()->limit(3)->get(),
            'requests' => SupportRequest::with('user')->latest()->limit(3)->get(),
        ]);
    }
}
