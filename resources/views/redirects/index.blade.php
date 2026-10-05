@extends('heaventree-seo::layouts.app')

@section('heading', 'Redirects')

@section('content')
    <div class="hvt-card p-4 mb-6">
        <form method="POST" action="{{ route('heaventree-seo.redirects.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
            @csrf
            <input name="from_path" placeholder="/old-path" required class="col-span-2 border rounded-md px-3 py-2 text-sm" value="{{ old('from_path') }}">
            <input name="to_url" placeholder="https://example.com/new-path or /new-path" required class="col-span-2 border rounded-md px-3 py-2 text-sm" value="{{ old('to_url') }}">
            <select name="status_code" class="border rounded-md px-3 py-2 text-sm">
                <option value="301">301 Permanent</option>
                <option value="302">302 Temporary</option>
                <option value="307">307</option>
                <option value="308">308</option>
            </select>
            <input name="note" placeholder="Note (optional)" class="col-span-4 border rounded-md px-3 py-2 text-sm" value="{{ old('note') }}">
            <button type="submit" class="px-3 py-2 rounded-md bg-slate-900 text-white text-sm">Add redirect</button>
        </form>
    </div>

    <div class="hvt-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2">From</th>
                    <th class="px-4 py-2">To</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Enabled</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($redirects as $redirect)
                    <tr>
                        <td class="px-4 py-2 font-mono">{{ $redirect->from_path }}</td>
                        <td class="px-4 py-2 font-mono break-all">{{ $redirect->to_url }}</td>
                        <td class="px-4 py-2">{{ $redirect->status_code }}</td>
                        <td class="px-4 py-2">
                            <form method="POST" action="{{ route('heaventree-seo.redirects.toggle', $redirect) }}">
                                @csrf
                                <button type="submit" class="{{ $redirect->enabled ? 'text-emerald-700' : 'text-slate-400' }}">{{ $redirect->enabled ? 'Enabled' : 'Disabled' }}</button>
                            </form>
                        </td>
                        <td class="px-4 py-2 text-right">
                            <form method="POST" action="{{ route('heaventree-seo.redirects.destroy', $redirect) }}" onsubmit="return confirm('Delete this redirect?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $redirects->links() }}</div>
@endsection
