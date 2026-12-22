<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;
use App\Repositories\Contracts\EmployeeRepositoryInterface;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeRepositoryInterface $employees)
    {
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->is_admin, 403);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorizeAdmin();
        $employees = $this->employees->paginateEmployees(request('search'), 5);

        return view('employees.index', compact('employees'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorizeAdmin();
        return view('employees.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorizeAdmin();
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'department' => ['required', 'string', 'max:255'],
                'designation' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            DB::transaction(fn () => $this->employees->createEmployee([
                ...$validated,
                'is_admin' => false,
                'leave_balances' => ['CL' => 1, 'SL' => 1, 'EL' => 12],
                'password' => Hash::make($validated['password']),
            ]));

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => 'Employee added successfully.', 'redirect' => route('employees.index')])
                : redirect()->route('employees.index')->with('success', 'Employee added successfully.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Employee could not be added.'], 500)
                : back()->withInput()->with('error', 'Employee could not be added.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(User $employee)
    {
        $this->authorizeAdmin();
        $employee = $this->employees->findEmployee($employee->id);
        return view('employees.show', ['user' => $employee]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $employee)
    {
        $this->authorizeAdmin();
        $employee = $this->employees->findEmployee($employee->id);
        return view('employees.edit', ['user' => $employee]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $employee)
    {
        $this->authorizeAdmin();
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
                'department' => ['required', 'string', 'max:255'],
                'designation' => ['required', 'string', 'max:255'],
                'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            ]);

            $updateData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'department' => $validated['department'],
                'designation' => $validated['designation'],
            ];
            if (filled($validated['password'] ?? null)) {
                $updateData['password'] = $validated['password'];
            }

            DB::transaction(fn () => $this->employees->updateEmployee($employee, $updateData));

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => 'Employee updated successfully.', 'redirect' => route('employees.index')])
                : redirect()->route('employees.index')->with('success', 'Employee updated successfully.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Employee could not be updated.'], 500)
                : back()->withInput()->with('error', 'Employee could not be updated.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $employee)
    {
        $this->authorizeAdmin();
        try {
            DB::transaction(fn () => $this->employees->deleteEmployee($employee));
            return request()->expectsJson()
                ? response()->json(['success' => true, 'message' => 'Employee deleted successfully.', 'redirect' => route('employees.index')])
                : redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
        } catch (Throwable $exception) {
            report($exception);
            return request()->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Employee could not be deleted.'], 500)
                : back()->with('error', 'Employee could not be deleted.');
        }
    }
}
