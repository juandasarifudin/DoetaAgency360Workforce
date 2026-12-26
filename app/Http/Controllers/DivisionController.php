<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(): View
    {
        $divisions = Division::query()
            ->with('location')
            ->orderBy('name')
            ->get();

        return view('divisions.index', compact('divisions'));
    }

    public function create(): View
    {
        return view('divisions.create', [
            'division' => new Division(['is_active' => true]),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:80', Rule::unique('divisions')->where(fn ($q) => $q->where('location_id', $request->input('location_id')))],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        Division::create($data);

        return redirect()->route('divisions.index')->with('success', 'Divisi berhasil ditambahkan.');
    }

    public function edit(Division $division): View
    {
        return view('divisions.edit', [
            'division' => $division,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:80', Rule::unique('divisions')->where(fn ($q) => $q->where('location_id', $request->input('location_id')))->ignore($division->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $division->update($data);

        return redirect()->route('divisions.index')->with('success', 'Divisi diperbarui.');
    }
}
