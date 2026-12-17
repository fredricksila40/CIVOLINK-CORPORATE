<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContentRevision;
use Illuminate\View\View;

/** Global change-history listing with optional type filter. */
class RevisionController extends AdminController
{
    public function index(): View
    {
        $type = request()->query('type', 'all');

        $query = ContentRevision::query()->with('user')->latest('created_at')->latest('id');

        if ($type !== 'all') {
            $map = [
                'content' => \App\Models\ContentRecord::class,
                'product' => \App\Models\Product::class,
                'domain' => \App\Models\Domain::class,
                'page' => \App\Models\Page::class,
                'section' => \App\Models\Section::class,
                'media' => \App\Models\Media::class,
            ];
            abort_unless(isset($map[$type]), 404);
            $query->where('subject_type', $map[$type]);
        }

        return view('admin.revisions.index', [
            'revisions' => $query->limit(80)->get(),
            'activeType' => $type,
        ]);
    }
}
