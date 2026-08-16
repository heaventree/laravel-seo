<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SEO') — {{ config('heaventree-seo.site_name', config('app.name')) }}</title>
    {{--
        Standalone stylesheet, not the host app's own build. This admin
        UI ships to client sites whose Tailwind setups we don't control
        (CDN config, a separate theme pipeline, or none at all) -- so it
        carries a pre-compiled, self-contained CSS file rather than
        depending on the host to compile our classes.
    --}}
    <link rel="stylesheet" href="{{ asset('vendor/heaventree-seo/app.css') }}">
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
        <header class="mb-6 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Heaventree SEO</p>
                <h1 class="text-xl font-semibold text-slate-900">@yield('heading', 'SEO')</h1>
            </div>
            @hasSection('header-actions')
                <div>@yield('header-actions')</div>
            @endif
        </header>

        @if (session('heaventree-seo-status'))
            <div class="hvt-card mb-6 px-4 py-3 border-emerald-200 bg-emerald-50 text-emerald-800 text-sm">
                {{ session('heaventree-seo-status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="hvt-card mb-6 px-4 py-3 border-red-200 bg-red-50 text-red-800 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
