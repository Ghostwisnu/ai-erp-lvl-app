<?php

namespace App\Http\Controllers\Admin;

use App\Models\Employee;
use App\Models\Overtime;
use App\Models\OvertimeEmployee;
use Carbon\Carbon;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class OvertimeController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $filters = $this->overtimeFiltersFrom($request);
        $filterError = null;

        if ($filters['from'] !== null && $filters['to'] !== null && $filters['from'] > $filters['to']) {
            // Rentang tidak valid: tampilkan 0 baris (HTTP 200) + pesan, bukan exception.
            $filters['invalid_range'] = true;
            $filterError = 'Tanggal "Sampai" tidak boleh lebih awal daripada tanggal "Dari". Tidak ada data yang cocok dengan rentang ini.';
        }

        $overtimes = Overtime::withCount('employees')
            ->forList($filters)
            ->paginate(10)
            ->withQueryString();

        return $this->renderAdminPage('Admin/Overtimes/Index', [
            'overtimes' => $overtimes,
            'filters' => [
                'from' => $filters['from'],
                'to' => $filters['to'],
                'department' => $filters['department'],
            ],
            'departments' => $this->overtimeDepartments(),
            'filterError' => $filterError,
        ]);
    }

    /**
     * Normalisasi lembut input filter: nilai tidak valid diabaikan, tidak pernah 500.
     *
     * @return array{from: ?string, to: ?string, department: ?string, invalid_range?: bool}
     */
    private function overtimeFiltersFrom(Request $request): array
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $department = $request->query('department');

        return [
            'from' => is_string($from) && $from !== '' && Validator::make(['from' => $from], ['from' => 'date_format:Y-m-d'])->passes() ? $from : null,
            'to' => is_string($to) && $to !== '' && Validator::make(['to' => $to], ['to' => 'date_format:Y-m-d'])->passes() ? $to : null,
            'department' => is_string($department) && $department !== '' ? $department : null,
        ];
    }

    /**
     * Opsi filter departemen = nilai distinct nyata di tabel overtimes (terurut, tanpa "Semua").
     *
     * @return list<string>
     */
    private function overtimeDepartments(): array
    {
        return Overtime::query()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->values()
            ->all();
    }

    // METHOD UNTUK JADWAL HARIAN (Ini yang tadi error)
    /** @return Responsable|Response */
    public function dailySchedule(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());

        $overtimes = Overtime::with(['employees' => function ($query) {
            $query->withPivot('duration', 'type', 'mutation_reason');
        }])
            ->filtered(['date' => $date])
            ->get();

        return $this->renderAdminPage('Admin/Overtimes/DailySchedule', [
            'overtimes' => $overtimes,
            'date' => $date,
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        $departments = Employee::whereNotNull('department')->where('department', '!=', '')->distinct()->pluck('department')->toArray();
        $employees = Employee::orderBy('full_name')->get();

        return $this->renderAdminPage('Admin/Overtimes/Create', [
            'departments' => $departments,
            'employees' => $employees,
        ]);
    }

    /** @return Responsable|Response */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'department' => 'required|string',
            'purpose' => 'required|string',
            'pic' => 'required|string',
            'employees' => 'required|array|min:1',
            'employees.*.id' => 'required|exists:employees,id',
            'employees.*.type' => 'required|in:reguler,mutasi',
            'employees.*.duration' => 'required|numeric|min:0.5|max:16',
            'employees.*.mutation_reason' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            $overtime = Overtime::create([
                'date' => $validated['date'],
                'department' => $validated['department'],
                'purpose' => $validated['purpose'],
                'pic' => $validated['pic'],
                'created_by' => Auth::id(),
            ]);

            foreach ($validated['employees'] as $emp) {
                OvertimeEmployee::create([
                    'overtime_id' => $overtime->id,
                    'employee_id' => $emp['id'],
                    'type' => $emp['type'],
                    'duration' => $emp['duration'],
                    'mutation_reason' => $emp['mutation_reason'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.overtimes.index')->with('success', 'Form Lembur berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Overtime $overtime)
    {
        $overtime->load('employees');

        return $this->renderAdminPage('Admin/Overtimes/Show', ['overtime' => $overtime]);
    }

    /** @return Responsable|Response */
    public function edit(Overtime $overtime)
    {
        $overtime->load('employees');
        $departments = Employee::whereNotNull('department')->where('department', '!=', '')->distinct()->pluck('department')->toArray();
        $employees = Employee::orderBy('full_name')->get();

        return $this->renderAdminPage('Admin/Overtimes/Edit', [
            'overtime' => $overtime,
            'departments' => $departments,
            'employees' => $employees,
        ]);
    }

    /** @return Responsable|Response */
    public function update(Request $request, Overtime $overtime)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'department' => 'required|string',
            'purpose' => 'required|string',
            'pic' => 'required|string',
            'employees' => 'required|array|min:1',
            'employees.*.id' => 'required|exists:employees,id',
            'employees.*.type' => 'required|in:reguler,mutasi',
            'employees.*.duration' => 'required|numeric|min:0.5|max:16',
            'employees.*.mutation_reason' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $overtime) {
            $overtime->update([
                'date' => $validated['date'],
                'department' => $validated['department'],
                'purpose' => $validated['purpose'],
                'pic' => $validated['pic'],
            ]);

            $overtime->employees()->detach();

            foreach ($validated['employees'] as $emp) {
                OvertimeEmployee::create([
                    'overtime_id' => $overtime->id,
                    'employee_id' => $emp['id'],
                    'type' => $emp['type'],
                    'duration' => $emp['duration'],
                    'mutation_reason' => $emp['mutation_reason'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.overtimes.index')->with('success', 'Form Lembur berhasil diupdate.');
    }

    /** @return Responsable|Response */
    public function destroy(Overtime $overtime)
    {
        $overtime->delete();

        return redirect()->route('admin.overtimes.index')->with('success', 'Form Lembur berhasil dihapus.');
    }

    // METHOD PRINT: Menggunakan Inertia::render agar tidak memuat layout sidebar
    /** @return Responsable|Response */
    public function print(Overtime $overtime)
    {
        $overtime->load(['creator', 'employees' => function ($query) {
            $query->withPivot('duration', 'type', 'mutation_reason');
        }]);

        return Inertia::render('Admin/Overtimes/Print', [
            'overtime' => $overtime,
            'auth' => ['user' => Auth::user()],
        ]);
    }
}
