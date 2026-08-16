@extends('heaventree-seo::layouts.app')

@section('title', 'Edit SEO — ' . $record->{$entry['title_column']})
@section('heading', $record->{$entry['title_column']})

@section('header-actions')
    <a href="{{ route('heaventree-seo.index', ['type' => $type]) }}" class="hvt-btn-secondary">&larr; Back to {{ $entry['label'] }}</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('heaventree-seo.update', ['type' => $type, 'id' => $record->getKey()]) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="hvt-card p-6 space-y-5">
            <h2 class="text-sm font-semibold text-slate-900 uppercase tracking-wide">Search Appearance</h2>

            <div>
                <label for="title" class="hvt-label">Title</label>
                <input type="text" name="title" id="title" value="{{ old('title', $meta->title) }}"
                       class="hvt-input" maxlength="255" data-counter="title-count" data-ideal="60">
                <p class="hvt-hint">
                    <span id="title-count">0</span> characters — aim for 60 or fewer so it isn't truncated in search results.
                    Leave blank to inherit the site default.
                </p>
            </div>

            <div>
                <label for="description" class="hvt-label">Meta Description</label>
                <textarea name="description" id="description" rows="3" class="hvt-textarea"
                          maxlength="500" data-counter="description-count" data-ideal="155">{{ old('description', $meta->description) }}</textarea>
                <p class="hvt-hint">
                    <span id="description-count">0</span> characters — aim for 120–155.
                </p>
            </div>

            <div>
                <label for="focus_keyword" class="hvt-label">Focus Keyword</label>
                <input type="text" name="focus_keyword" id="focus_keyword" value="{{ old('focus_keyword', $meta->focus_keyword) }}" class="hvt-input">
            </div>

            <div>
                <label for="canonical" class="hvt-label">Canonical URL</label>
                <input type="url" name="canonical" id="canonical" value="{{ old('canonical', $meta->canonical) }}" class="hvt-input" placeholder="https://…">
                <p class="hvt-hint">Only set this if the record is a duplicate of another URL. Leave blank otherwise.</p>
            </div>

            <div class="flex items-center gap-6">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="noindex" value="0">
                    <input type="checkbox" name="noindex" value="1" @checked(old('noindex', $meta->noindex))
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Hide from search results (noindex)
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="nofollow" value="0">
                    <input type="checkbox" name="nofollow" value="1" @checked(old('nofollow', $meta->nofollow))
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Don't follow links on this page (nofollow)
                </label>
            </div>
        </div>

        <div class="hvt-card p-6 space-y-5">
            <h2 class="text-sm font-semibold text-slate-900 uppercase tracking-wide">Social Sharing</h2>
            <p class="text-xs text-slate-500 -mt-3">
                Leave any field blank to reuse the title/description above — Twitter also reuses these Open Graph values unless overridden.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="og_title" class="hvt-label">Open Graph Title</label>
                    <input type="text" name="og_title" id="og_title" value="{{ old('og_title', $meta->og_title) }}" class="hvt-input">
                </div>
                <div>
                    <label for="twitter_title" class="hvt-label">Twitter Title</label>
                    <input type="text" name="twitter_title" id="twitter_title" value="{{ old('twitter_title', $meta->twitter_title) }}" class="hvt-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="og_description" class="hvt-label">Open Graph Description</label>
                    <textarea name="og_description" id="og_description" rows="2" class="hvt-textarea">{{ old('og_description', $meta->og_description) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label for="twitter_description" class="hvt-label">Twitter Description</label>
                    <textarea name="twitter_description" id="twitter_description" rows="2" class="hvt-textarea">{{ old('twitter_description', $meta->twitter_description) }}</textarea>
                </div>
                <div>
                    <label for="og_image" class="hvt-label">Open Graph Image URL</label>
                    <input type="text" name="og_image" id="og_image" value="{{ old('og_image', $meta->og_image) }}" class="hvt-input">
                </div>
                <div>
                    <label for="twitter_image" class="hvt-label">Twitter Image URL</label>
                    <input type="text" name="twitter_image" id="twitter_image" value="{{ old('twitter_image', $meta->twitter_image) }}" class="hvt-input">
                </div>
            </div>
        </div>

        <div class="hvt-card p-6 space-y-3">
            <h2 class="text-sm font-semibold text-slate-900 uppercase tracking-wide">Structured Data</h2>
            <div>
                <label for="schema_json" class="hvt-label">Schema (JSON-LD)</label>
                <textarea name="schema_json" id="schema_json" rows="6" class="hvt-textarea font-mono text-xs"
                          placeholder='{"@type": "Product", "name": "..."}'>{{ old('schema_json', $meta->schema ? json_encode($meta->schema, JSON_PRETTY_PRINT) : '') }}</textarea>
                <p class="hvt-hint">Optional. A single schema object, or an array of objects for multiple blocks.</p>
            </div>
        </div>

        <button type="submit" class="hvt-btn-primary">Save</button>
    </form>

    @if ($record->seo)
        {{-- Separate form: DELETE (via method spoofing) cannot be sent
             from a submit button's formmethod attribute, which only
             supports GET/POST, and a hidden _method field living inside
             the Save form above would submit on every save, not just
             this action. --}}
        <form method="POST"
              action="{{ route('heaventree-seo.destroy', ['type' => $type, 'id' => $record->getKey()]) }}"
              onsubmit="return confirm('Reset to inherited defaults? This clears every stored value for this record.');"
              class="mt-4">
            @csrf
            @method('DELETE')
            <button type="submit" class="hvt-btn-secondary text-red-700 border-red-200 hover:bg-red-50">
                Reset to inherited defaults
            </button>
        </form>
    @endif

    <script>
        // Plain JS, no framework -- this admin UI carries no build step
        // and no JS dependency for the host app to manage.
        document.querySelectorAll('[data-counter]').forEach(function (field) {
            var counter = document.getElementById(field.dataset.counter);
            var ideal = parseInt(field.dataset.ideal, 10);

            function update() {
                var length = field.value.length;
                counter.textContent = length;
                counter.classList.toggle('text-amber-600', length > ideal);
                counter.classList.toggle('font-semibold', length > ideal);
            }

            field.addEventListener('input', update);
            update();
        });
    </script>
@endsection
