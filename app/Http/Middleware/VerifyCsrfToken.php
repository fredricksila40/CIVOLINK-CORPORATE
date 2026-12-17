<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * /contact is excluded because the endpoint is inert by design (G-02):
     * it stores nothing, logs nothing, transmits nothing and returns only a
     * plain-text interim status. There is no state change to protect.
     *
     * @var array<int, string>
     */
    protected $except = [
        'contact',
    ];
}
