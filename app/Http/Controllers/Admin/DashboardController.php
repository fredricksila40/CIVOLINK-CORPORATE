<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContentRecord;
use App\Models\ContentRevision;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Product;
use App\Models\Section;
use App\Support\ContentState;
use Illuminate\View\View;

class DashboardController extends AdminController
{
    public function index(): View
    {
        $types = [
            'Records' => ContentRecord::class,
            'Products' => Product::class,
            'Domains' => Domain::class,
            'Pages' => Page::class,
            'Sections' => Section::class,
        ];

        $counts = [];
        foreach ($types as $label => $class) {
            $counts[$label] = [
                'total' => $class::query()->count(),
                'draft' => $class::query()->where('status', ContentState::DRAFT)->count(),
                'review' => $class::query()->where('status', ContentState::REVIEW)->count(),
                'approved' => $class::query()->where('status', ContentState::APPROVED)->count(),
                'published' => $class::query()->where('status', ContentState::PUBLISHED)->count(),
                'internal' => $class::query()->where('visibility', ContentState::VISIBILITY_INTERNAL)->count(),
            ];
        }

        $recent = ContentRevision::query()->with('user')->latest('created_at')->latest('id')->limit(12)->get();

        $needsAttention = Section::query()
            ->whereIn('status', [ContentState::REVIEW, ContentState::APPROVED])
            ->with('page')
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'counts' => $counts,
            'recent' => $recent,
            'needsAttention' => $needsAttention,
            'user' => auth()->user(),
        ]);
    }
}
