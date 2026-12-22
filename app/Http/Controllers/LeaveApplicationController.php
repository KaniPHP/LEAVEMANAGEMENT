<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Notifications\LeaveAppliedNotification;
use Illuminate\Validation\ValidationException;
use Throwable;
use App\Repositories\Contracts\LeaveApplicationRepositoryInterface;
use App\Repositories\Contracts\LeaveTypeRepositoryInterface;

class LeaveApplicationController extends Controller
{
    public function __construct(
        private LeaveApplicationRepositoryInterface $applications,
        private LeaveTypeRepositoryInterface $leaveTypes
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $selectedYear = (int) request('year', now()->year);
        $selectedMonth = request('month', now()->month);
        $balanceMonth = $selectedMonth ? (int) $selectedMonth : (int) now()->month;
        $selectedMonthName = \Illuminate\Support\Carbon::create($selectedYear, $balanceMonth, 1)->format('F Y');

        $applications = $this->applications->paginateForUser(auth()->id(), $selectedYear, $selectedMonth ? (int) $selectedMonth : null, 5);
        $leaveTypes = $this->leaveTypes->allOrdered();
        $balances = [];

        foreach ($leaveTypes as $leaveType) {
            $used = $this->applications->approvedLeaveDays(
                auth()->id(),
                $leaveType->id,
                $selectedYear,
                $leaveType->code === 'EL' ? null : $balanceMonth
            );

            $balances[$leaveType->code] = max(0, $leaveType->default_days - $used);
        }

        $monthlyUsage = [];
        foreach ($leaveTypes as $leaveType) {
            $monthlyUsage[$leaveType->code] = $this->applications->monthlyApprovedUsage(auth()->id(), $leaveType->id, $selectedYear);
        }

        return view('leaves.employee', compact(
            'applications',
            'leaveTypes',
            'balances',
            'monthlyUsage',
            'selectedYear',
            'selectedMonth',
            'selectedMonthName'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return redirect()->route('leaves.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'leave_type_id' => ['required', 'exists:leave_types,id'],
                'from_date' => ['required', 'date', 'after_or_equal:today'],
                'to_date' => ['required', 'date', 'after_or_equal:from_date'],
                'reason' => ['required', 'string', 'max:1000'],
                'duration_type' => ['required', 'in:full,half'],
                'half_day_period' => ['nullable', 'required_if:duration_type,half', 'in:morning,afternoon'],
            ]);
            $leaveDays = $validated['duration_type'] === 'half'
                ? 0.5
                : ((strtotime($validated['to_date']) - strtotime($validated['from_date'])) / 86400 + 1);
            if ($validated['duration_type'] === 'half') {
                $validated['to_date'] = $validated['from_date'];
            } else {
                $validated['half_day_period'] = null;
            }

            $leaveType = $this->leaveTypes->find((int) $validated['leave_type_id']);
            $overlap = $this->applications->hasOverlappingLeave(
                auth()->id(),
                $validated['from_date'],
                $validated['to_date'],
                $validated['duration_type'],
                $validated['half_day_period'] ?? null
            );

            if ($overlap) {
                throw ValidationException::withMessages([
                    'from_date' => 'You already have a pending or approved leave in these dates.',
                ]);
            }

            $used = $this->applications->approvedLeaveDays(
                auth()->id(),
                $leaveType->id,
                (int) date('Y', strtotime($validated['from_date'])),
                $leaveType->code === 'EL' ? null : (int) date('n', strtotime($validated['from_date']))
            );
            if ($used + $leaveDays > $leaveType->default_days) {
                throw ValidationException::withMessages([
                    'leave_type_id' => "Available {$leaveType->code} balance is insufficient.",
                ]);
            }

            $application = DB::transaction(fn () => $this->applications->createApplication([
                ...$validated,
                'user_id' => auth()->id(),
                'status' => 'pending',
                'leave_days' => $leaveDays,
            ]));
            $application->load(['user', 'leaveType']);
            foreach (User::where('is_admin', true)->get() as $admin) {
                $admin->notify(new LeaveAppliedNotification($application));
            }

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => 'Leave application submitted successfully.', 'redirect' => route('leaves.index')])
                : redirect()->route('leaves.index')->with('success', 'Leave application submitted successfully.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Leave application could not be submitted.'], 500)
                : back()->withInput()->with('error', 'Leave application could not be submitted.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $application = $this->applications->findForUser(auth()->id(), (int) $id);

            abort_unless($application->status === 'pending', 422);

            $validated = $request->validate([
                'leave_type_id' => ['required', 'exists:leave_types,id'],
                'from_date' => ['required', 'date', 'after_or_equal:today'],
                'to_date' => ['required', 'date', 'after_or_equal:from_date'],
                'reason' => ['required', 'string', 'max:1000'],
                'duration_type' => ['required', 'in:full,half'],
                'half_day_period' => ['nullable', 'required_if:duration_type,half', 'in:morning,afternoon'],
            ]);
            $leaveDays = $validated['duration_type'] === 'half'
                ? 0.5
                : ((strtotime($validated['to_date']) - strtotime($validated['from_date'])) / 86400 + 1);
            if ($validated['duration_type'] === 'half') {
                $validated['to_date'] = $validated['from_date'];
            } else {
                $validated['half_day_period'] = null;
            }

            $leaveType = $this->leaveTypes->find((int) $validated['leave_type_id']);
            $overlap = $this->applications->hasOverlappingLeave(
                auth()->id(),
                $validated['from_date'],
                $validated['to_date'],
                $validated['duration_type'],
                $validated['half_day_period'] ?? null,
                $application->id
            );

            if ($overlap) {
                throw ValidationException::withMessages(['from_date' => 'You already have a pending or approved leave in these dates.']);
            }

            $used = $this->applications->approvedLeaveDays(
                auth()->id(),
                $leaveType->id,
                (int) date('Y', strtotime($validated['from_date'])),
                $leaveType->code === 'EL' ? null : (int) date('n', strtotime($validated['from_date']))
            );
            if ($used + $leaveDays > $leaveType->default_days) {
                throw ValidationException::withMessages(['leave_type_id' => "Available {$leaveType->code} balance is insufficient."]);
            }

            DB::transaction(fn () => $this->applications->updateApplication($application, [
                ...$validated,
                'leave_days' => $leaveDays,
            ]));

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => 'Leave application updated successfully.', 'redirect' => route('leaves.index')])
                : redirect()->route('leaves.index')->with('success', 'Leave application updated successfully.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Leave application could not be updated.'], 500)
                : back()->withInput()->with('error', 'Leave application could not be updated.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $application = $this->applications->findForUser(auth()->id(), (int) $id);

            abort_unless($application->status === 'pending', 422);
            DB::transaction(fn () => $this->applications->deleteApplication($application));

            return request()->expectsJson()
                ? response()->json(['success'=>true,'message'=>'Leave application deleted successfully.','redirect'=>route('leaves.index')])
                : redirect()->route('leaves.index')->with('success','Leave application deleted successfully.');
        } catch (Throwable $exception) {
            report($exception);
            return request()->expectsJson()
                ? response()->json(['success'=>false,'message'=>'Leave application could not be deleted.'],500)
                : back()->with('error','Leave application could not be deleted.');
        }
    }
}
