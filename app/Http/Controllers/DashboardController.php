<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function index(): RedirectResponse
    {
        $user = request()->user();

        abort_unless($user->is_active, 403);

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            default => $user->isOrganizer() ? redirect()->route('organizer.dashboard') : redirect()->route('student.dashboard'),
        };
    }
}
