<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $employees = Employee::with(['department', 'position', 'user'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($request->department_id, fn ($w, $v) => $w->where('department_id', $v))
            ->when($request->status, fn ($w, $v) => $w->where('status', $v))
            ->orderBy('code')->paginate(12)->withQueryString();

        $all = Employee::where('is_active', true);

        return view('hr.employees.index', [
            'employees' => $employees, 'departments' => Department::orderBy('name')->get(), 'q' => $q,
            'summary' => [
                'total' => (clone $all)->count(), 'permanent' => (clone $all)->where('status', 'permanent')->count(), 'contract' => (clone $all)->where('status', 'contract')->count(),
                'payroll' => (float) (clone $all)->selectRaw('COALESCE(SUM(basic_salary + allowance_transport + allowance_meal + allowance_other),0) s')->value('s'),
            ],
        ]);
    }

    public function show(Employee $employee)
    {
        $employee->load(['department', 'position', 'user', 'leaves' => fn ($q) => $q->latest('from_date')->limit(8), 'payslips.run' => fn ($q) => $q->latest('period')]);
        $month = now()->format('Y-m');
        $att = Attendance::where('employee_id', $employee->id)->where('date', 'like', $month.'%')->get();

        return view('hr.employees.show', [
            'e' => $employee, 'attSummary' => $att->groupBy('status')->map->count(), 'lateMinutes' => $att->sum('late_minutes'), 'overtime' => $att->sum('overtime_minutes'),
            'payslips' => $employee->payslips()->with('run')->get()->sortByDesc(fn ($p) => $p->run->period)->take(6),
        ]);
    }

    public function create()
    {
        return view('hr.employees.form', ['e' => new Employee(['status' => 'permanent', 'gender' => 'L', 'marital_status' => 'TK0', 'leave_quota' => 12, 'is_active' => true, 'join_date' => today()]), ...$this->lookups()]);
    }

    public function edit(Employee $employee)
    {
        return view('hr.employees.form', ['e' => $employee, ...$this->lookups()]);
    }

    private function lookups(): array
    {
        return ['departments' => Department::orderBy('name')->get(), 'positions' => Position::orderBy('name')->get(), 'roles' => config('permissions.roles')];
    }

    private function rules(?Employee $e = null): array
    {
        return [
            'code' => ['nullable', 'string', 'max:20', Rule::unique('employees', 'code')->ignore($e?->id)], 'name' => ['required', 'string', 'max:120'], 'nik' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', 'in:L,P'], 'email' => ['nullable', 'email', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'], 'address' => ['nullable', 'string', 'max:300'],
            'birth_date' => ['nullable', 'date', 'before:today'], 'join_date' => ['required', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:join_date'],
            'department_id' => ['nullable', 'exists:departments,id'], 'position_id' => ['nullable', 'exists:positions,id'], 'status' => ['required', 'in:permanent,contract,probation,resigned'],
            'basic_salary' => ['required', 'numeric', 'min:0'], 'allowance_transport' => ['nullable', 'numeric', 'min:0'], 'allowance_meal' => ['nullable', 'numeric', 'min:0'], 'allowance_other' => ['nullable', 'numeric', 'min:0'],
            'marital_status' => ['required', 'in:'.implode(',', array_keys(Employee::MARITAL))], 'bank_name' => ['nullable', 'string', 'max:60'], 'bank_account' => ['nullable', 'string', 'max:40'],
            'leave_quota' => ['required', 'integer', 'between:0,60'], 'photo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'create_account' => ['nullable', 'boolean'], 'account_email' => ['nullable', 'required_if:create_account,1', 'email', 'unique:users,email'],
            'account_role' => ['nullable', 'required_if:create_account,1', Rule::in(array_keys(config('permissions.roles')))],
            'account_password' => ['nullable', 'required_if:create_account,1', Password::min(8)->letters()->numbers()],
        ], [], ['account_email' => 'email akun', 'account_password' => 'password akun', 'account_role' => 'role akun']);

        $data['code'] = $data['code'] ?: $this->nextCode();
        $data['is_active'] = $data['status'] !== 'resigned';
        foreach (['allowance_transport', 'allowance_meal', 'allowance_other'] as $k) {
            $data[$k] = $data[$k] ?? 0;
        }
        if ($request->hasFile('photo')) {
            $data['photo'] = upload_image($request->file('photo'), 'employees');
        }
        $account = array_intersect_key($data, array_flip(['create_account', 'account_email', 'account_role', 'account_password']));
        $data = array_diff_key($data, $account);
        $employee = Employee::create($data);

        if (! empty($account['create_account'])) {
            User::create(['name' => $employee->name, 'email' => $account['account_email'], 'password' => $account['account_password'], 'role' => $account['account_role'], 'phone' => $employee->phone, 'employee_id' => $employee->id, 'is_active' => true]);
        }

        return redirect()->route('employees.show', $employee)->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $request->validate($this->rules($employee));
        $data['code'] = $data['code'] ?: $employee->code;
        $data['is_active'] = $data['status'] !== 'resigned' && $request->boolean('is_active', true);
        foreach (['allowance_transport', 'allowance_meal', 'allowance_other'] as $k) {
            $data[$k] = $data[$k] ?? 0;
        }
        if ($request->hasFile('photo')) {
            delete_upload($employee->photo);
            $data['photo'] = upload_image($request->file('photo'), 'employees');
        } else {
            unset($data['photo']);
        }
        $employee->update($data);
        if ($employee->user && ! $employee->is_active) {
            $employee->user->update(['is_active' => false]);
        }

        return redirect()->route('employees.show', $employee)->with('success', 'Data karyawan diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        if ($employee->attendances()->exists() || $employee->payslips()->exists() || $employee->leaves()->exists()) {
            return back()->with('error', 'Karyawan memiliki riwayat absensi / cuti / gaji dan tidak dapat dihapus. Ubah statusnya menjadi "Keluar".');
        }
        delete_upload($employee->photo);
        $employee->user?->update(['employee_id' => null]);
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Karyawan dihapus.');
    }

    private function nextCode(): string
    {
        $last = Employee::where('code', 'like', 'EMP-%')->orderByDesc('code')->value('code');

        return 'EMP-'.str_pad((string) (($last ? (int) substr($last, 4) : 0) + 1), 3, '0', STR_PAD_LEFT);
    }
}
