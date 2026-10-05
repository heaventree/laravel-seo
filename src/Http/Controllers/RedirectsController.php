<?php

declare(strict_types=1);

namespace Heaventree\Seo\Http\Controllers;

use Heaventree\Seo\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RedirectsController extends Controller
{
    public function index()
    {
        $redirects = Redirect::orderByDesc('id')->paginate((int) config('heaventree-seo.admin.per_page', 25));

        return view('heaventree-seo::redirects.index', compact('redirects'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:2048'],
            'to_url' => ['required', 'string', 'max:2048'],
            'status_code' => ['required', 'integer', 'in:301,302,307,308'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $data['from_path'] = Redirect::normalise($data['from_path']);
        $data['enabled'] = true;

        Redirect::create($data);

        return redirect()->route('heaventree-seo.redirects.index')->with('heaventree-seo-status', 'Redirect created.');
    }

    public function toggle(Redirect $redirect)
    {
        $redirect->update(['enabled' => ! $redirect->enabled]);

        return redirect()->route('heaventree-seo.redirects.index')->with('heaventree-seo-status', 'Redirect updated.');
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();

        return redirect()->route('heaventree-seo.redirects.index')->with('heaventree-seo-status', 'Redirect deleted.');
    }
}
