<?php

namespace App\Http\Controllers;

use App\Support\ContentResolver;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private ContentResolver $resolver)
    {
    }

    /**
     * Render a governed page: SEO metadata comes from the page record
     * (falling back to config defaults), body content from the page's
     * published sections. Preview mode is enabled upstream by
     * Admin\PreviewController before delegating here.
     */
    private function renderPage(string $page, string $view, ?string $canonicalPath = null): View
    {
        $pageRecord = $this->resolver->page($page);

        $metaTitle = $pageRecord?->meta_title
            ?? config("corporate.pages.$page.title")
            ?? config('corporate.title');
        $metaDescription = $pageRecord?->meta_description
            ?? config("corporate.pages.$page.description")
            ?? config('corporate.meta_description');

        $path = $canonicalPath ?? '/'.ltrim(request()->path(), '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');
        $canonical = config('corporate.canonical_base').($path === '/' ? '' : $path);

        return view($view, [
            'pageTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => $canonical,
            'ogImage' => config('corporate.canonical_base').config('corporate.og_image'),
            'navCurrent' => $pageRecord?->slug ?? $page,
            'pageRecord' => $pageRecord,
            'sections' => $pageRecord ? $this->resolver->sections($pageRecord) : collect(),
            'previewMode' => $this->resolver->isPreview(),
        ]);
    }

    public function home(): View
    {
        return $this->renderPage('home', 'pages.home');
    }

    public function about(): View
    {
        return $this->renderPage('about', 'pages.about');
    }

    public function services(): View
    {
        return $this->renderPage('services', 'pages.services');
    }

    public function solutions(): View
    {
        // /solutions is a kept alias of the canonical /platforms route —
        // the alias page always canonicalizes to /platforms (no duplicate self-canonical).
        return $this->renderPage('platforms', 'pages.platforms', '/platforms');
    }

    public function technology(): View
    {
        return $this->renderPage('technology', 'pages.technology');
    }

    public function contact(): View
    {
        return $this->renderPage('contact', 'pages.contact');
    }

    public function privacyPolicy(): View
    {
        return $this->renderPage('privacy-policy', 'pages.privacy-policy');
    }

    public function terms(): View
    {
        return $this->renderPage('terms', 'pages.terms');
    }
}
