<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\PageController;
use App\Models\Page;
use App\Support\ContentResolver;
use Illuminate\View\View;

/**
 * Renders a public page exactly as visitors will see it, but with draft,
 * review and approved content included (preview mode). Internal-only
 * records remain hidden even in preview.
 */
class PreviewController extends AdminController
{
    public function __construct(
        private ContentResolver $resolver,
        private PageController $pages,
    ) {
    }

    public function show(string $slug): View
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        $this->resolver->previewAs(auth()->user());

        $method = match ($slug) {
            'home' => 'home',
            'about' => 'about',
            'services' => 'services',
            'platforms' => 'solutions',
            'technology' => 'technology',
            'contact' => 'contact',
            'privacy-policy' => 'privacyPolicy',
            'terms' => 'terms',
            default => abort(404),
        };

        $view = $this->pages->$method();

        $view->with('previewMode', true);

        return $view;
    }
}
