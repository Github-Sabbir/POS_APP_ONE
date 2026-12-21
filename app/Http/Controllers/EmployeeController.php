<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

class EmployeeController extends Controller
{
    /**
     * Check whether the current user can access an employee.
     */
    private function canAccessEmployee(Employee $employee): bool
    {
        $user = auth()->user();

        if ($user->can('employees.view-all')) {
            return true;
        }

        return (int) $employee->user_id === (int) $user->id;
    }

    /**
     * Display employees according to visibility permissions.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        abort_unless(
            $user->can('employees.view') ||
            $user->can('employees.view-all'),
            403
        );

        $perPage = $request->input('per_page', '10');

        if (!in_array($perPage, ['10', '50', '100', 'all'], true)) {
            $perPage = '10';
        }

        $allowedSorts = [
            'employee_id',
            'name',
            'phone',
            'designation',
            'joining_date',
            'status',
        ];

        $sort = $request->input('sort', 'created_at');

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $direction = strtolower($request->input('direction', 'desc'));

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $search = trim($request->input('search', ''));

        $query = Employee::with('user');

        // Users without view-all permission see only their own record.
        if (!$user->can('employees.view-all')) {
            $query->where('user_id', $user->id);
        }

        // Search employee information.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('employee_id', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('designation', 'LIKE', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($sort === 'name') {
            $query->orderBy(
                User::select('name')
                    ->whereColumn('users.id', 'employees.user_id'),
                $direction
            );
        } elseif ($sort === 'created_at') {
            $query->latest();
        } else {
            $query->orderBy($sort, $direction);
        }

        $paginationLimit = $perPage === 'all'
            ? max((clone $query)->count(), 1)
            : (int) $perPage;

        $employees = $query->paginate($paginationLimit)
            ->withQueryString();

        return view('employees.index', compact(
            'employees',
            'search',
            'sort',
            'direction',
            'perPage'
        ));
    }

    /**
     * Show the employee creation form.
     */
    public function create()
    {
        abort_unless(
            auth()->user()->can('employees.create'),
            403
        );

        $roles = auth()->user()->can('employees.assign-role')
            ? Role::orderBy('name')->get()
            : collect();

        return view('employees.create', compact('roles'));
    }

    /**
     * Create a login account and employee profile.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        abort_unless($user->can('employees.create'), 403);

        // Validate employee information.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            // Email is optional but must remain unique when provided.
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => ['required', 'string', 'min:8', 'confirmed'],

            // Required employee fields.
            'phone' => ['required', 'string', 'max:30'],
            'gender' => ['required', 'string', 'max:30'],
            'joining_date' => ['required', 'date'],
            'present_address' => ['required', 'string'],

            // Optional employee fields.
            'date_of_birth' => ['nullable', 'date'],
            'permanent_address' => ['nullable', 'string'],
            'designation' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],

            'status' => ['required', 'in:active,inactive'],
        ]);

        // Role assignment requires separate permission.
        if ($user->can('employees.assign-role')) {
            $request->validate([
                'role' => ['required', 'exists:roles,name'],
            ]);

            $roleName = $request->input('role');
        } else {
            $roleName = 'Staff';

            abort_unless(
                Role::where('name', $roleName)->exists(),
                422,
                'Default Staff role does not exist. Please create it first.'
            );
        }

        $photoPath = null;

        try {
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')
                    ->store('employees', 'public');
            }

            DB::transaction(function () use (
                $validated,
                $roleName,
                $photoPath
            ) {
                // Create employee login account.
                $newUser = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                    'password' => $validated['password'],
                ]);

                // Assign selected role.
                $newUser->assignRole($roleName);

                // Create employee profile.
                $employee = Employee::create([
                    'user_id' => $newUser->id,
                    'employee_id' => 'TEMP-' . Str::uuid(),

                    'photo' => $photoPath,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'gender' => $validated['gender'],

                    'phone' => $validated['phone'],
                    'address' => $validated['present_address'],
                    'present_address' => $validated['present_address'],
                    'permanent_address' => $validated['permanent_address'] ?? null,

                    'designation' => $validated['designation'] ?? null,
                    'joining_date' => $validated['joining_date'],
                    'status' => $validated['status'],
                ]);

                // Generate permanent Employee ID.
                $employee->update([
                    'employee_id' => 'EMP-' . str_pad(
                        $employee->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    ),
                ]);
            });

            return redirect()->route('employees.index')
                ->with('success', 'Employee created successfully.');

        } catch (Throwable $e) {
            report($e);

            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            return back()->withInput()
                ->with('error', 'Employee could not be created. Please try again.');
        }
    }

    /**
     * Display employee details.
     */
    public function show(string $id)
    {
        $user = auth()->user();

        abort_unless(
            $user->can('employees.view') ||
            $user->can('employees.view-all'),
            403
        );

        $employee = Employee::with('user')->findOrFail($id);

        abort_unless($this->canAccessEmployee($employee), 403);

        return view('employees.show', compact('employee'));
    }

    /**
     * Show employee editing form.
     */
    public function edit(string $id)
    {
        abort_unless(
            auth()->user()->can('employees.edit'),
            403
        );

        $employee = Employee::with('user')->findOrFail($id);

        abort_unless($this->canAccessEmployee($employee), 403);

        $roles = auth()->user()->can('employees.assign-role')
            ? Role::orderBy('name')->get()
            : collect();

        return view('employees.edit', compact('employee', 'roles'));
    }

    /**
     * Update employee account and profile.
     */
    public function update(Request $request, string $id)
    {
        $user = auth()->user();

        abort_unless($user->can('employees.edit'), 403);

        $employee = Employee::with('user')->findOrFail($id);

        abort_unless($this->canAccessEmployee($employee), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            // Email can be left empty during editing.
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email,' . $employee->user_id,
            ],

            // Password is optional during editing.
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],

            // Required employee fields.
            'phone' => ['required', 'string', 'max:30'],
            'gender' => ['required', 'string', 'max:30'],
            'joining_date' => ['required', 'date'],
            'present_address' => ['required', 'string'],

            // Optional employee fields.
            'date_of_birth' => ['nullable', 'date'],
            'permanent_address' => ['nullable', 'string'],
            'designation' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],

            'status' => ['required', 'in:active,inactive'],
        ]);

        if ($user->can('employees.assign-role')) {
            $request->validate([
                'role' => ['required', 'exists:roles,name'],
            ]);
        }

        $oldPhoto = $employee->photo;
        $newPhoto = null;

        try {
            if ($request->hasFile('photo')) {
                $newPhoto = $request->file('photo')
                    ->store('employees', 'public');
            }

            DB::transaction(function () use (
                $employee,
                $validated,
                $user,
                $request,
                $newPhoto
            ) {
                // Update login account.
                $accountData = [
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                ];

                if (!empty($validated['password'])) {
                    $accountData['password'] = $validated['password'];
                }

                $employee->user->update($accountData);

                // Update employee profile.
                $profileData = [
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'gender' => $validated['gender'],

                    'phone' => $validated['phone'],
                    'address' => $validated['present_address'],
                    'present_address' => $validated['present_address'],
                    'permanent_address' => $validated['permanent_address'] ?? null,

                    'designation' => $validated['designation'] ?? null,
                    'joining_date' => $validated['joining_date'],
                    'status' => $validated['status'],
                ];

                if ($newPhoto) {
                    $profileData['photo'] = $newPhoto;
                }

                $employee->update($profileData);

                // Role changes require separate permission.
                if ($user->can('employees.assign-role')) {
                    $employee->user->syncRoles([
                        $request->input('role'),
                    ]);
                }
            });

            if ($newPhoto && $oldPhoto) {
                Storage::disk('public')->delete($oldPhoto);
            }

            return redirect()->route('employees.index')
                ->with('success', 'Employee updated successfully.');

        } catch (Throwable $e) {
            report($e);

            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }

            return back()->withInput()
                ->with('error', 'Employee could not be updated. Please try again.');
        }
    }

    /**
     * Soft-delete an employee.
     */
    public function destroy(string $id)
    {
        $user = auth()->user();

        if (!$user->can('employees.delete')) {
            return redirect()->route('employees.index')
                ->with('error', 'You do not have permission to delete employees.');
        }

        $employee = Employee::findOrFail($id);

        abort_unless($this->canAccessEmployee($employee), 403);

        try {
            $employee->delete();

            return redirect()->route('employees.index')
                ->with('success', 'Employee moved to Recycle Bin.');

        } catch (Throwable $e) {
            report($e);

            return redirect()->route('employees.index')
                ->with('error', 'Employee could not be deleted.');
        }
    }
}
