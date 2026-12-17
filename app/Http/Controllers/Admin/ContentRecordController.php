<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContentRecord;
use App\Support\ContentState;
use App\Support\RevisionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentRecordController extends AdminController
{
    /** Group definitions shown in the administration navigation. */
    public const GROUPS = [
        'identity' => 'Corporate identity',
        'registration' => 'Business registration (internal)',
        'contact' => 'Contact channels',
        'footer' => 'Footer & copyright',
        'disclosure' => 'Disclosures & privacy',
        'brand' => 'Brand & tagline',
    ];

    public function index(): View
    {
        $activeGroup = request()->query('group', array_key_first(self::GROUPS));
        if (! array_key_exists($activeGroup, self::GROUPS)) {
            $activeGroup = array_key_first(self::GROUPS);
        }

        $records = ContentRecord::query()
            ->group($activeGroup)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return view('admin.content.index', [
            'groups' => self::GROUPS,
            'activeGroup' => $activeGroup,
            'records' => $records,
        ]);
    }

    public function edit(ContentRecord $record): View
    {
        return view('admin.content.edit', [
            'record' => $record,
            'groups' => self::GROUPS,
            'history' => RevisionRecorder::for($record),
            'transitions' => $record->allowedTransitionsFor(auth()->user()),
        ]);
    }

    public function update(Request $request, ContentRecord $record): RedirectResponse
    {
        $valueRules = match ($record->value_type) {
            'email' => ['nullable', 'string', 'email:max:255'],
            'url' => ['nullable', 'string', 'url:max:2048'],
            'phone' => ['nullable', 'string', 'max:64'],
            'boolean' => ['nullable', Rule::in(['1', '0'])],
            'json' => ['nullable', 'string'],
            default => ['nullable', 'string', 'max:65535'],
        };

        $data = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'value' => $valueRules,
            'visibility' => ['required', Rule::in(ContentState::VISIBILITIES)],
            'internal_note' => ['nullable', 'string', 'max:4000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], [
            'label' => 'label',
            'value' => 'value',
            'visibility' => 'visibility',
            'internal_note' => 'internal note',
        ]);

        if ($record->value_type === 'json' && ! empty($data['value'])) {
            $decoded = json_decode($data['value'], true);
            if (! is_array($decoded)) {
                return back()
                    ->withInput()
                    ->withErrors(['value' => 'Structured data must be a valid JSON object or array.']);
            }
        }

        $before = $record->only(['label', 'value', 'visibility', 'internal_note', 'sort']);

        $record->fill($data);
        $record->updated_by = auth()->id();

        if ($record->isDirty(['label', 'value', 'visibility', 'internal_note', 'sort'])) {
            $record->save();

            $after = $record->only(['label', 'value', 'visibility', 'internal_note', 'sort']);
            RevisionRecorder::record(
                $record,
                'updated',
                'Edited “'.$record->label.'” ('.$record->group.'.'.$record->key.')',
                ['before' => $before, 'after' => $after],
                auth()->user()
            );

            $this->flashSuccess('“'.$record->label.'” saved.');
        } else {
            $this->flashSuccess('No changes to save.');
        }

        return redirect()->route('admin.content.edit', $record);
    }
}
