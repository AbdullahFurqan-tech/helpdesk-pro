<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(): View
    {
        return view('settings.tags', [
            'tags' => Tag::query()->withCount('tickets')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'color' => ['nullable', Rule::in(['slate', 'blue', 'indigo', 'emerald', 'amber', 'red', 'violet', 'sky'])],
        ]);

        $tag = Tag::query()->firstOrCreate(
            ['slug' => Str::slug($validated['name'])],
            ['name' => $validated['name'], 'color' => $validated['color'] ?? 'slate'],
        );

        if (! $tag->wasRecentlyCreated) {
            return back()->with('error', __('A tag called :name already exists.', ['name' => $tag->name]));
        }

        AuditLogger::record('tag.created', $tag, __(':admin created the :name tag.', [
            'admin' => $request->user()->name,
            'name' => $tag->name,
        ]));

        return back()->with('success', __('Tag ":name" created.', ['name' => $tag->name]));
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        $name = $tag->name;
        $tag->delete();

        AuditLogger::record('tag.deleted', null, __(':admin deleted the :name tag.', [
            'admin' => $request->user()->name,
            'name' => $name,
        ]));

        return back()->with('success', __('Tag ":name" deleted.', ['name' => $name]));
    }
}
