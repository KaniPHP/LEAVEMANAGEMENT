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

class LeaveApplicationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $selectedYear = (int) request('year', now()->year);
        $selectedMonth = request('month');
        $balanceMonth = $selectedMonth ? (int) $selectedMonth : (int) now()->month;
        $selectedMonthName = \Illuminate\Support\Carbon::create($selectedYear, $balanceMonth, 1)->format('F Y');

        $applicationsQuery = LeaveApplication::with(['leaveType'])
            ->where('user_id', auth()->id())
            ->whereYear('from_date', $selectedYear);

        if ($selectedMonth) {
            $applicationsQuery->whereMonth('from_date', (int) $selectedMonth);
        }

        $applications = $applicationsQuery->latest()->paginate(10)->withQueryString();
        $leaveTypes = LeaveType::orderBy('code')->get();
        $balances = [];

        foreach ($leaveTypes as $leaveType) {
            $usedQuery = LeaveApplication::withTrashed()
                ->where('user_id', auth()->id())
                ->where('leave_type_id', $leaveType->id)
                ->where('status', 'approved')
                ->whereYear('from_date', $selectedYear);
            if ($leaveType->code !== 'EL') {
                $usedQuery->whereMonth('from_date', $balanceMonth);
            }
            $used = $usedQuery->get()
                ->sum(fn ($application) => (float) ($application->leave_days ?? ($application->from_date->diffInDays($application->to_date) + 1)));

            $balances[$leaveType->code] = max(0, $leaveType->default_days - $used);
        }

        $monthlyUsage = [];
        foreach ($leaveTypes as $leaveType) {
            $monthlyUsage[$leaveType->code] = LeaveApplication::withTrashed()
                ->where('user_id', auth()->id())
                ->where('leave_type_id', $leaveType->id)
                ->where('status', 'approved')
                ->whereYear('from_date', $selectedYear)
                ->get()
                ->groupBy(fn ($application) => $application->from_date->format('m'))
                ->map(fn ($items) => $items->sum(fn ($application) => (float) ($application->leave_days ?? ($application->from_date->diffInDays($application->to_date) + 1))))
                ->all();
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

            $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
            $overlap = LeaveApplication::where('user_id', auth()->id())
                ->whereIn('status', ['pending', 'approved'])
                ->where(function ($query) use ($validated) {
                    $query->whereBetween('from_date', [$validated['from_date'], $validated['to_date']])
                        ->orWhereBetween('to_date', [$validated['from_date'], $validated['to_date']])
                        ->orWhere(function ($query) use ($validated) {
                            $query->where('from_date', '<=', $validated['from_date'])
                                ->where('to_date', '>=', $validated['to_date']);
                        });
                })
                ->where(function ($query) use ($validated) {
                    if (($validated['duration_type'] ?? 'full') === 'full') {
                        $query->whereRaw('1 = 1');
                    } else {
                        $query->where('duration_type', 'full')
                            ->orWhere('half_day_period', $validated['half_day_period']);
                    }
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'from_date' => 'You already have a pending or approved leave in these dates.',
                ]);
            }

            $usedQuery = LeaveApplication::where('user_id', auth()->id())
                ->where('leave_type_id', $leaveType->id)
                ->where('status', 'approved')
                ->whereYear('from_date', date('Y', strtotime($validated['from_date'])));

            if ($leaveType->code !== 'EL') {
                $usedQuery->whereMonth('from_date', date('n', strtotime($validated['from_date'])));
            }

            $used = $usedQuery->get()->sum(fn ($item) => (float) ($item->leave_days ?? ($item->from_date->diffInDays($item->to_date) + 1)));
            if ($used + $leaveDays > $leaveType->default_days) {
                throw ValidationException::withMessages([
                    'leave_type_id' => "Available {$leaveType->code} balance is insufficient.",
                ]);
            }

            $application = DB::transaction(fn () => LeaveApplication::create([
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
            $application = LeaveApplication::where('user_id', auth()->id())
                ->whereKey($id)
                ->firstOrFail();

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

            $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
            $overlap = LeaveApplication::where('user_id', auth()->id())
                ->where('id', '!=', $application->id)
                ->whereIn('status', ['pending', 'approved'])
                ->where(function ($query) use ($validated) {
                    $query->whereBetween('from_date', [$validated['from_date'], $validated['to_date']])
                        ->orWhereBetween('to_date', [$validated['from_date'], $validated['to_date']])
                        ->orWhere(function ($query) use ($validated) {
                            $query->where('from_date', '<=', $validated['from_date'])
                                ->where('to_date', '>=', $validated['to_date']);
                        });
                })
                ->where(function ($query) use ($validated) {
                    if (($validated['duration_type'] ?? 'full') === 'full') {
                        $query->whereRaw('1 = 1');
                    } else {
                        $query->where('duration_type', 'full')
                            ->orWhere('half_day_period', $validated['half_day_period']);
                    }
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['from_date' => 'You already have a pending or approved leave in these dates.']);
            }

            $days = (strtotime($validated['to_date']) - strtotime($validated['from_date'])) / 86400 + 1;
            $usedQuery = LeaveApplication::where('user_id', auth()->id())
                ->where('leave_type_id', $leaveType->id)
                ->where('status', 'approved')
                ->whereYear('from_date', date('Y', strtotime($validated['from_date'])));
            if ($leaveType->code !== 'EL') {
                $usedQuery->whereMonth('from_date', date('n', strtotime($validated['from_date'])));
            }
            $used = $usedQuery->get()->sum(fn ($item) => $item->leave_days ?? ($item->from_date->diffInDays($item->to_date) + 1));
            if ($used + $leaveDays > $leaveType->default_days) {
                throw ValidationException::withMessages(['leave_type_id' => "Available {$leaveType->code} balance is insufficient."]);
            }

            DB::transaction(fn () => $application->update([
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
            $application = LeaveApplication::where('user_id', auth()->id())
                ->whereKey($id)
                ->firstOrFail();

            abort_unless($application->status === 'pending', 422);
            DB::transaction(fn () => $application->delete());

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
