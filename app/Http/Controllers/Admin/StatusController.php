<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContentRecord;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Product;
use App\Models\Section;
use App\Support\ContentState;
use App\Support\RevisionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Single, role-checked endpoint for every publication-state transition.
 * Editors may only move content between draft and review; approval and
 * publication are administrator-only (see ContentState::ADMIN_ONLY).
 */
class StatusController extends AdminController
{
    public const TYPES = [
        'content' => ContentRecord::class,
        'product' => Product::class,
        'domain' => Domain::class,
        'page' => Page::class,
        'section' => Section::class,
    ];

    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'id' => ['required', 'integer', 'min:1'],
            'to' => ['required', Rule::in(ContentState::ALL)],
            'return' => ['nullable', 'url'],
        ]);

        $class = self::TYPES[$data['type']];
        $model = $class::query()->findOrFail($data['id']);

        $user = auth()->user();

        if (! $model->canTransitionTo($user, $data['to'])) {
            $isAdmin = $user !== null && $user->isAdmin();

            return back()->withErrors([
                'status' => $isAdmin
                    ? 'That state change is not allowed from “'.ContentState::label((string) $model->status).'”.'
                    : 'Only administrators can approve or publish content.',
            ]);
        }

        $from = (string) $model->status;
        $model->transitionTo($data['to'], $user);
        $model->updated_by = $user?->id;
        $model->save();

        RevisionRecorder::record(
            $model,
            $data['to'] === ContentState::PUBLISHED ? 'status' : 'status',
            'Status of '.class_basename($model).' “'.$this->subjectLabel($model).'” changed from '.ContentState::label($from).' to '.ContentState::label($data['to']),
            ['from' => $from, 'to' => $data['to']],
            $user
        );

        $this->flashSuccess(
            '“'.$this->subjectLabel($model).'” is now '.ContentState::label($data['to']).'.'
            . ($data['to'] === ContentState::PUBLISHED ? ' It is visible on the public site.' : '')
            . ($data['to'] === ContentState::APPROVED && $from === ContentState::PUBLISHED ? ' It has been removed from the public site.' : '')
        );

        return $request->filled('return')
            ? redirect()->to($request->input('return'))
            : back();
    }

    private function subjectLabel(object $model): string
    {
        return match (true) {
            $model instanceof ContentRecord => $model->label,
            $model instanceof Product => $model->name,
            $model instanceof Domain => $model->domain,
            $model instanceof Page => $model->name,
            $model instanceof Section => $model->key,
            default => '#'.$model->id,
        };
    }
}
