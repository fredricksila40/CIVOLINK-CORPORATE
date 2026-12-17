<?php

namespace App\Http\Controllers\Admin;

use App\Models\Domain;
use App\Support\ContentState;
use App\Support\RevisionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DomainController extends AdminController
{
    public function index(): View
    {
        return view('admin.domains.index', [
            'domains' => Domain::query()->orderBy('sort')->orderBy('id')->get(),
            'states' => Domain::STATES,
        ]);
    }

    public function create(): View
    {
        return view('admin.domains.form', [
            'domain' => new Domain([
                'state' => 'planned',
                'status' => ContentState::DRAFT,
                'visibility' => ContentState::VISIBILITY_PUBLIC,
            ]),
            'transitions' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $domain = new Domain($this->validated($request));
        $domain->created_by = auth()->id();
        $domain->updated_by = auth()->id();
        $domain->save();

        RevisionRecorder::record($domain, 'created', 'Created destination '.$domain->domain, null, auth()->user());

        $this->flashSuccess('Destination '.$domain->domain.' created as draft.');

        return redirect()->route('admin.domains.edit', $domain);
    }

    public function edit(Domain $domain): View
    {
        return view('admin.domains.form', [
            'domain' => $domain,
            'transitions' => $domain->allowedTransitionsFor(auth()->user()),
            'history' => RevisionRecorder::for($domain),
        ]);
    }

    public function update(Request $request, Domain $domain): RedirectResponse
    {
        $data = $this->validated($request, $domain);

        $before = $domain->only(array_keys($data));
        $domain->fill($data);
        $domain->updated_by = auth()->id();
        $domain->save();

        RevisionRecorder::record(
            $domain,
            'updated',
            'Edited destination '.$domain->domain,
            ['before' => $before, 'after' => $domain->only(array_keys($data))],
            auth()->user()
        );

        $this->flashSuccess('Destination '.$domain->domain.' saved.');

        return redirect()->route('admin.domains.edit', $domain);
    }

    public function destroy(Domain $domain): RedirectResponse
    {
        $this->requireAdmin();

        $name = $domain->domain;
        $domain->delete();

        $this->flashSuccess('Destination '.$name.' deleted.');

        return redirect()->route('admin.domains.index');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Domain $domain = null): array
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/', Rule::unique('domains', 'domain')->ignore($domain?->id)],
            'label' => ['required', 'string', 'max:160'],
            'state' => ['required', Rule::in(array_keys(Domain::STATES))],
            'visibility' => ['required', Rule::in(ContentState::VISIBILITIES)],
            'internal_note' => ['nullable', 'string', 'max:4000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'domain.regex' => 'Enter a bare hostname such as example.co.ke.',
        ], [
            'domain' => 'domain',
            'label' => 'label',
            'state' => 'state',
            'visibility' => 'visibility',
            'internal_note' => 'internal note',
        ]);

        return $data;
    }
}
