<?php

namespace App\Http\Controllers;

use App\Models\PicDivision;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PicDivisionController extends Controller
{
    public function index(): View
    {
        $divisions = PicDivision::query()
            ->withCount('users')
            ->orderBy('name')
            ->get();

        return view('pic-divisions.index', compact('divisions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('pic_divisions', 'name')],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama Divisi wajib diisi.',
            'name.unique' => 'Nama Divisi ini sudah ada.',
        ]);

        $division = PicDivision::create([
            'name' => trim($data['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLogger::log('pic_division.created', $request->user()->id, 'pic_division', $division->id, [
            'name' => $division->name,
        ]);

        return back()->with('success', "Divisi PIC '{$division->name}' berhasil ditambahkan.");
    }

    public function destroy(Request $request, PicDivision $division): RedirectResponse
    {
        $affectedUsers = $division->users()->count();
        $name = $division->name;
        $division->delete(); // users.pic_division_id becomes null (nullOnDelete)

        AuditLogger::log('pic_division.deleted', $request->user()->id, 'pic_division', $division->id, [
            'name' => $name,
            'unassigned_pics' => $affectedUsers,
        ]);

        $extra = $affectedUsers > 0 ? " {$affectedUsers} user PIC kini perlu ditugaskan ulang." : '';

        return back()->with('success', "Divisi PIC '{$name}' berhasil dihilangkan.{$extra}");
    }
}
