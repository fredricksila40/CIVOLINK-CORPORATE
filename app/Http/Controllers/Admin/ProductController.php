<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Support\ContentState;
use App\Support\RevisionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends AdminController
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::query()->orderBy('sort')->orderBy('id')->get(),
            'stages' => Product::STAGES,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product([
                'stage' => 'planned',
                'status' => ContentState::DRAFT,
                'visibility' => ContentState::VISIBILITY_PUBLIC,
            ]),
            'stages' => Product::STAGES,
            'transitions' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $product = new Product($data);
        $product->created_by = auth()->id();
        $product->updated_by = auth()->id();
        $product->save();

        RevisionRecorder::record($product, 'created', 'Created product “'.$product->name.'”', null, auth()->user());

        $this->flashSuccess('Product “'.$product->name.'” created as draft.');

        return redirect()->route('admin.products.edit', $product);
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'stages' => Product::STAGES,
            'transitions' => $product->allowedTransitionsFor(auth()->user()),
            'history' => RevisionRecorder::for($product),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);

        $before = $product->only(array_keys($data));
        $product->fill($data);
        $product->updated_by = auth()->id();
        $product->save();

        RevisionRecorder::record(
            $product,
            'updated',
            'Edited product “'.$product->name.'”',
            ['before' => $before, 'after' => $product->only(array_keys($data))],
            auth()->user()
        );

        $this->flashSuccess('Product “'.$product->name.'” saved.');

        return redirect()->route('admin.products.edit', $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->requireAdmin();

        $name = $product->name;
        $product->delete();

        $this->flashSuccess('Product “'.$name.'” deleted.');

        return redirect()->route('admin.products.index');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('products', 'slug')->ignore($product?->id)],
            'anchor' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]*$/'],
            'stage' => ['required', Rule::in(array_keys(Product::STAGES))],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'availability' => ['nullable', 'string', 'max:300'],
            'detail' => ['nullable', 'array'],
            'show_in_footer' => ['nullable', Rule::in(['1'])],
            'visibility' => ['required', Rule::in(ContentState::VISIBILITIES)],
            'internal_note' => ['nullable', 'string', 'max:4000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.regex' => 'The slug may contain lowercase letters, numbers and hyphens only.',
        ], [
            'name' => 'name',
            'slug' => 'slug',
            'anchor' => 'anchor',
            'stage' => 'stage',
            'summary' => 'summary',
            'description' => 'description',
            'availability' => 'availability',
            'detail' => 'detail block',
            'visibility' => 'visibility',
            'internal_note' => 'internal note',
        ]) + ['show_in_footer' => $request->boolean('show_in_footer')];

        // Normalise the detail block: an untouched form stores null, not an
        // empty structure, so the services page never renders blank blocks.
        $detail = $data['detail'] ?? null;
        if (is_array($detail)) {
            $checklist = array_values(array_filter(array_map(
                static fn ($line): string => trim((string) $line),
                $detail['checklist'] ?? []
            ), static fn (string $line): bool => $line !== ''));

            $clean = array_filter([
                'intro' => trim((string) ($detail['intro'] ?? '')),
                'checklist' => $checklist ?: null,
                'button_href' => trim((string) ($detail['button_href'] ?? '')),
                'button_label' => trim((string) ($detail['button_label'] ?? '')),
                'text' => trim((string) ($detail['text'] ?? '')),
            ], static fn ($value): bool => $value !== null && $value !== '');

            $data['detail'] = $clean === [] ? null : $clean;
        }

        return $data;
    }
}
