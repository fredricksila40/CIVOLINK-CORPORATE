<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Contact controller — form remains inert until delivery authorized.
 *
 * Per CORPORATE_WEBSITE_DECISIONS_REGISTER.md G-02: contact form delivery
 * activation requires external email configuration and a data-handling
 * commitment. The GET page renders the governed contact content; any POST
 * returns a clear interim status (nothing is stored, logged or transmitted).
 */
class ContactController extends Controller
{
    public function __construct(private PageController $pages)
    {
    }

    /**
     * Display the contact page (governed content + SEO from PageController).
     */
    public function index(): View
    {
        return $this->pages->contact();
    }

    /**
     * Refuse contact form submission (G-02 — inert until approved).
     *
     * Nothing is stored, logged or transmitted onward. Returns a clear
     * interim status rather than dispatching mail or persisting the payload.
     */
    public function store(Request $request): Response
    {
        $email = app(\App\Support\ContentResolver::class)->get('contact', 'general_email', 'info@civolink.co.ke');

        return response(
            'Contact form delivery is pending approval. Nothing has been sent. Please contact us directly at '.$email.'.',
            200
        )->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
