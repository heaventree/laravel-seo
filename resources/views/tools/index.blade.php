@extends('heaventree-seo::layouts.app')

@section('heading', 'Tools')

@section('content')
    <div class="hvt-card p-4 mb-6">
        <h2 class="font-semibold mb-2">Alt text coverage</h2>
        @forelse ($altText as $source)
            <p class="text-sm mb-1">
                <strong>{{ $source['label'] }}:</strong>
                {{ $source['total'] - $source['missing'] }} / {{ $source['total'] }} images have alt text
                @if ($source['missing'] > 0)
                    <span class="text-amber-700">({{ $source['missing'] }} missing)</span>
                @else
                    <span class="text-emerald-700">(all covered)</span>
                @endif
            </p>
            @if (!empty($source['sample']))
                <ul class="text-xs text-slate-500 list-disc list-inside mb-2">
                    @foreach ($source['sample'] as $path)
                        <li class="font-mono">{{ $path }}</li>
                    @endforeach
                </ul>
            @endif
        @empty
            <p class="text-sm text-slate-500">No alt-text sources configured. Add one under <code>heaventree-seo.alt_text.sources</code>.</p>
        @endforelse
    </div>

    <div class="hvt-card p-4 mb-6">
        <h2 class="font-semibold mb-2">Redirects</h2>
        <p class="text-sm">{{ $redirectsEnabled }} of {{ $redirectsCount }} redirect rules enabled.
            <a href="{{ route('heaventree-seo.redirects.index') }}" class="underline">Manage redirects</a>
        </p>
    </div>

    <div class="hvt-card p-4 mb-6">
        <h2 class="font-semibold mb-2">Sitemap</h2>
        <p class="text-sm">
            @if ($sitemap['enabled'])
                Enabled. Sources: {{ implode(', ', $sitemap['sources']) ?: 'none configured' }}.
            @else
                Disabled. Enable under <code>heaventree-seo.sitemap.enabled</code> and register sources.
            @endif
        </p>
    </div>

    <div class="hvt-card p-4">
        <h2 class="font-semibold mb-2">robots.txt preview</h2>
        <pre class="text-xs bg-slate-100 p-3 rounded-md overflow-x-auto">{{ $robotsPreview }}</pre>
    </div>
@endsection
