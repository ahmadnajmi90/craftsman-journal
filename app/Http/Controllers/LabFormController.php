<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LabFormController extends Controller
{
    public function create(): View
    {
        return view('lab.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:20'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'summary' => ['nullable', 'string', 'max:280'],
        ]);

        return to_route('lab.forms.create')
            ->with('preview', $data)
            ->with('success', 'Valid input received; no post was saved.');
    }
}
