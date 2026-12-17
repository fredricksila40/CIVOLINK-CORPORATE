<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

abstract class AdminController extends Controller
{
    protected function requireAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin() === true, 403);
    }

    protected function flashSuccess(string $message): void
    {
        session()->flash('flash_success', $message);
    }

    protected function flashError(string $message): void
    {
        session()->flash('flash_error', $message);
    }
}
