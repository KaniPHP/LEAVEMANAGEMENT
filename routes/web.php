<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\EmployeeController;
use App\Models\User;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Http\Controllers\LeaveApplicationController;
use App\Http\Controllers\LeaveTypeController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Notifications\LeaveStatusNotification;
use Illuminate\Notifications\DatabaseNotification;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The email or password is incorrect.',
        ])->onlyInput('email');
    })->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $selectedYear = (int) request('year', now()->year);
        $selectedMonth = request('month', now()->month);
        $employeeCount = User::where('is_admin', false)->count();
        $departmentCount = User::where('is_admin', false)->whereNotNull('department')->distinct()->count('department');
        $recentEmployees = User::where('is_admin', false)->latest()->take(5)->get();

        if (auth()->user()->is_admin) {
            $leaveQuery = LeaveApplication::whereYear('from_date', $selectedYear);
            if ($selectedMonth) {
                $leaveQuery->whereMonth('from_date', (int) $selectedMonth);
            }
            $totalLeaves = (clone $leaveQuery)->count();
            $pendingLeaves = (clone $leaveQuery)->where('status', 'pending')->count();
            $approvedLeaves = (clone $leaveQuery)->where('status', 'approved')->count();
            $rejectedLeaves = (clone $leaveQuery)->where('status', 'rejected')->count();
            $applications = LeaveApplication::with(['user', 'leaveType'])
                ->whereYear('from_date', $selectedYear)
                ->when($selectedMonth, fn ($query) => $query->whereMonth('from_date', (int) $selectedMonth))
                ->latest()
                ->paginate(5)
                ->withQueryString();
            return view('admin.dashboard', compact('employeeCount', 'departmentCount', 'recentEmployees', 'totalLeaves', 'pendingLeaves', 'approvedLeaves', 'rejectedLeaves', 'applications', 'selectedYear', 'selectedMonth'));
        }

        $leaveQuery = LeaveApplication::where('user_id', auth()->id());
        $leaveQuery->whereYear('from_date', $selectedYear);
        if ($selectedMonth) {
            $leaveQuery->whereMonth('from_date', (int) $selectedMonth);
        }
        $totalLeaves = (clone $leaveQuery)->count();
        $pendingLeaves = (clone $leaveQuery)->where('status', 'pending')->count();
        $approvedLeaves = (clone $leaveQuery)->where('status', 'approved')->count();
        $rejectedLeaves = (clone $leaveQuery)->where('status', 'rejected')->count();
        $leaveTypes = LeaveType::orderBy('code')->get();
        $balances = [];
        foreach ($leaveTypes as $leaveType) {
            $usedQuery = LeaveApplication::where('user_id', auth()->id())
                ->where('leave_type_id', $leaveType->id)
                ->where('status', 'approved')
                ->whereYear('from_date', $selectedYear);
            if ($leaveType->code !== 'EL') {
                $usedQuery->whereMonth('from_date', $selectedMonth ?: now()->month);
            }
            $used = $usedQuery->get()
                ->sum(fn ($application) => (float) ($application->leave_days ?? ($application->from_date->diffInDays($application->to_date) + 1)));
            $balances[$leaveType->code] = max(0, $leaveType->default_days - $used);
        }
        return view('employee.dashboard', compact('employeeCount', 'departmentCount', 'recentEmployees', 'totalLeaves', 'pendingLeaves', 'approvedLeaves', 'rejectedLeaves', 'balances', 'selectedYear', 'selectedMonth'));
    })->name('dashboard');

    Route::resource('employees', EmployeeController::class);
    Route::resource('leave-types', LeaveTypeController::class)->except(['create', 'show', 'edit']);
    Route::resource('leaves', LeaveApplicationController::class)->only(['index', 'store']);
    Route::put('/leaves/{application}', [LeaveApplicationController::class, 'update'])->name('leaves.update');
    Route::delete('/leaves/{leave}', [LeaveApplicationController::class, 'destroy'])->name('leaves.destroy');

    Route::get('/leave-requests', function () {
        abort_unless(auth()->user()->is_admin, 403);
        $selectedYear = (int) request('year', now()->year);
        $selectedMonth = request('month', now()->month);
        $applications = LeaveApplication::with(['user', 'leaveType'])
            ->whereYear('from_date', $selectedYear)
            ->when($selectedMonth, fn ($query) => $query->whereMonth('from_date', (int) $selectedMonth))
            ->latest()
            ->paginate(5)
            ->withQueryString();
        return view('admin.leave-requests', compact('applications', 'selectedYear', 'selectedMonth'));
    })->name('leave-requests.index');

    Route::post('/leave-requests/{application}/approve', function (LeaveApplication $application) {
        abort_unless(auth()->user()->is_admin, 403);
        try {
            DB::transaction(function () use ($application) {
            $application = LeaveApplication::with(['user', 'leaveType'])->lockForUpdate()->findOrFail($application->id);
            if ($application->status !== 'pending') {
                return;
            }

            $days = (float) ($application->leave_days ?? ($application->from_date->diffInDays($application->to_date) + 1));
            $code = $application->leaveType->code;
            $year = $application->from_date->year;
            $used = LeaveApplication::where('user_id', $application->user_id)
                ->where('leave_type_id', $application->leave_type_id)
                ->where('status', 'approved')
                ->whereYear('from_date', $year);
            if ($code !== 'EL') {
                $used->whereMonth('from_date', $application->from_date->month);
            }
            $used = $used->get()
                ->sum(fn ($item) => (float) ($item->leave_days ?? ($item->from_date->diffInDays($item->to_date) + 1)));
            $available = $application->leaveType->default_days - $used;

            if ($available < $days) {
                abort(422, 'Insufficient leave balance.');
            }

            $application->update(['status' => 'approved', 'rejection_remarks' => null]);
            });
            $application->load(['user', 'leaveType']);
            $application->user->notify(new LeaveStatusNotification($application));
            return back()->with('success', 'Leave request approved and balance updated.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'Leave request could not be approved.');
        }
    })->name('leave-requests.approve');

    Route::post('/leave-requests/{application}/reject', function (Request $request, LeaveApplication $application) {
        abort_unless(auth()->user()->is_admin, 403);
        try {
            $validated = $request->validate([
                'rejection_remarks' => ['required', 'string', 'max:1000'],
            ]);
            if ($application->status === 'pending') {
                DB::transaction(fn () => $application->update([
                    'status' => 'rejected',
                    'rejection_remarks' => $validated['rejection_remarks'],
                ]));
                $application->load(['user', 'leaveType']);
                $application->user->notify(new LeaveStatusNotification($application));
            }
            return back()->with('success', 'Leave request rejected.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'Leave request could not be rejected.');
        }
    })->name('leave-requests.reject');

    Route::post('/notifications/read', function (Request $request) {
        try {
            auth()->user()->unreadNotifications->markAsRead();
            return $request->expectsJson()
                ? response()->json(['success'=>true,'count'=>0])
                : back();
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success'=>false,'message'=>'Notifications could not be marked read.'],500)
                : back()->with('error','Notifications could not be marked read.');
        }
    })->name('notifications.read');

    Route::post('/notifications/{notification}/read', function (Request $request, DatabaseNotification $notification) {
        abort_unless($notification->notifiable_type === get_class(auth()->user())
            && (string) $notification->notifiable_id === (string) auth()->id(), 403);

        try {
            if (is_null($notification->read_at)) {
                $notification->markAsRead();
            }

            return $request->expectsJson()
                ? response()->json(['success' => true, 'count' => auth()->user()->unreadNotifications()->count()])
                : back();
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Notification could not be marked read.'], 500)
                : back()->with('error', 'Notification could not be marked read.');
        }
    })->name('notifications.read-one');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');
});
