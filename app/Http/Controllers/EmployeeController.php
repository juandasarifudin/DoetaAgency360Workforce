<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $employees = Employee::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('full_name', 'like', "%{$q}%")
                        ->orWhere('employee_code', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive', 'blacklisted'], true), fn ($query) => $query->where('status', $status))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', compact('employees', 'q', 'status'));
    }

    public function create(): View
    {
        return view('employees.create', [
            'employee' => new Employee(['status' => 'active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['employee_code'] = $data['employee_code'] ?: $this->generateCode();
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        Employee::create($data);

        return redirect()->route('employees.index')->with('success', 'Pekerja berhasil ditambahkan.');
    }

    public function edit(Employee $employee): View
    {
        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee);
        if (! $data['employee_code']) {
            $data['employee_code'] = $employee->employee_code;
        }
        $data['updated_by'] = $request->user()->id;

        $employee->update($data);

        return redirect()->route('employees.index')->with('success', 'Data pekerja diperbarui.');
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update(['updated_by' => $request->user()->id]);
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Pekerja dihapus (soft delete).');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'employee_code' => ['nullable', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employee?->id)],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account_no' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['active', 'inactive', 'blacklisted'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function generateCode(): string
    {
        $nextId = ((int) Employee::withTrashed()->max('id')) + 1;

        do {
            $code = 'JDA-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
            $exists = Employee::withTrashed()->where('employee_code', $code)->exists();
            $nextId++;
        } while ($exists);

        return $code;
    }
}
