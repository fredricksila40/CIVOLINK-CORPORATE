<?php

namespace App\Http\Controllers\Admin;

use App\Models\Media;
use App\Support\RevisionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MediaController extends AdminController
{
    private const ALLOWED_MIME = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    ];

    public function index(): View
    {
        return view('admin.media.index', [
            'media' => Media::query()->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp,svg'],
            'alt' => ['required', 'string', 'max:200'],
        ], [
            'file.max' => 'Images must be 2 MB or smaller.',
            'alt.required' => 'Alt text is required for accessibility.',
        ], [
            'file' => 'image',
            'alt' => 'alt text',
        ]);

        $file = $request->file('file');
        $mime = $file->getMimeType();

        if (! array_key_exists(self::ALLOWED_MIME[$mime] ?? '', self::ALLOWED_MIME)) {
            return back()->withErrors(['file' => 'That file type is not allowed.']);
        }

        $directory = public_path('uploads');
        if (! is_dir($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $name = 'media-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.'.self::ALLOWED_MIME[$mime];
        $file->move($directory, $name);

        $media = Media::create([
            'path' => 'uploads/'.$name,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'size' => $file->getSize(),
            'alt' => $request->input('alt'),
            'is_upload' => true,
            'uploaded_by' => auth()->id(),
        ]);

        RevisionRecorder::record($media, 'created', 'Uploaded image “'.$media->original_name.'”', null, auth()->user());

        $this->flashSuccess('Image uploaded. Public path: /'.$media->path);

        return redirect()->route('admin.media.index');
    }

    public function update(Request $request, Media $medium): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:300'],
        ], [], ['alt' => 'alt text', 'caption' => 'caption']);

        $before = $medium->only(['alt', 'caption']);
        $medium->fill($data);
        $medium->save();

        RevisionRecorder::record($medium, 'updated', 'Updated image metadata for “'.$medium->original_name.'”', ['before' => $before, 'after' => $data], auth()->user());

        $this->flashSuccess('Image metadata saved.');

        return redirect()->route('admin.media.index');
    }

    public function destroy(Media $medium): RedirectResponse
    {
        $this->requireAdmin();

        if ($medium->isUsed()) {
            return back()->withErrors(['media' => 'This image is referenced by published content and cannot be deleted.']);
        }

        if ($medium->is_upload) {
            $full = public_path($medium->path);
            if (is_file($full)) {
                File::delete($full);
            }
        }

        $name = $medium->original_name;
        $medium->delete();

        $this->flashSuccess('Image “'.$name.'” deleted.');

        return redirect()->route('admin.media.index');
    }
}
