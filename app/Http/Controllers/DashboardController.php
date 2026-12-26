<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('dashboard', [
            'user' => $user,
            'stats' => [
                'users' => User::count(),
                'active_workers' => Employee::where('status', 'active')->count(),
                'inactive_workers' => Employee::where('status', '!=', 'active')->count(),
            ],
        ]);
    }
}
