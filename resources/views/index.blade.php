@extends('heaventree-seo::layouts.app')

@section('title', $entry['label'])
@section('heading', $entry['label'])

@section('content')
    <div class="hvt-card mb-6 p-4">
        <div class="flex flex-wrap items-center gap-3">
            @if (count($models) > 1)
                <div class="flex items-center gap-1 text-sm">
                    @foreach ($models as $key => $modelEntry)
                        <a href="{{ route('heaventree-seo.index', ['type' => $key]) }}"
                           class="{{ $key === $type ? 'hvt-btn-secondary bg-slate-100' : 'hvt-btn-secondary' }}">
                            {{ $modelEntry['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif

            <form method="GET" class="ml-auto flex items-center gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search…" class="hvt-input max-w-xs">
                <button type="submit" class="hvt-btn-secondary">Search</button>
            </form>
        </div>
    </div>

    <div class="hvt-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ ucfirst($entry['title_column']) }}</th>
                    <th class="px-4 py-3">SEO Title</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($records as $record)
                    @php($seo = $record->seo)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $record->{$entry['title_column']} }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $seo?->title ?: '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($seo && $seo->title)
                                <span class="hvt-badge-set">Set</span>
                            @elseif ($seo)
                                <span class="hvt-badge-inherited">Partial</span>
                            @else
                                <span class="hvt-badge-missing">Inherited</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('heaventree-seo.edit', ['type' => $type, 'id' => $record->getKey()]) }}"
                               class="hvt-btn-secondary">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">No records found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $records->onEachSide(1)->links('heaventree-seo::pagination') }}
    </div>
@endsection
