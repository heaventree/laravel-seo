{{--
    Package's own pagination view rather than Laravel's default.

    Tailwind only scans classes that appear inside this package's own
    resources/views (see tailwind.config.js's content glob) -- Laravel's
    built-in pagination view lives in the framework, outside that glob, so
    its classes would be silently missing from our compiled stylesheet.
    Using our own view keeps every class this admin UI renders inside the
    one file the build actually scans.
--}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between">
        <div class="text-sm text-slate-600">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </div>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="hvt-btn-secondary opacity-50 cursor-not-allowed">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="hvt-btn-secondary">Previous</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="hvt-btn-secondary">Next</a>
            @else
                <span class="hvt-btn-secondary opacity-50 cursor-not-allowed">Next</span>
            @endif
        </div>
    </nav>
@endif
