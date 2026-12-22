<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveType;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Repositories\Contracts\LeaveTypeRepositoryInterface;

class LeaveTypeController extends Controller
{
    public function __construct(private LeaveTypeRepositoryInterface $leaveTypes)
    {
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $leaveTypes = $this->leaveTypes->paginateOrdered(5);
        return view('leave-types.index', compact('leaveTypes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return redirect()->route('leave-types.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:10', 'unique:leave_types,code'],
                'default_days' => ['required', 'integer', 'min:0'],
            ]);
            DB::transaction(fn () => $this->leaveTypes->create($validated));
            return $request->expectsJson()
                ? response()->json(['success'=>true,'message'=>'Leave type added successfully.','redirect'=>route('leave-types.index')])
                : back()->with('success','Leave type added successfully.');
        } catch (ValidationException $exception) { throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success'=>false,'message'=>'Leave type could not be added.'],500)
                : back()->withInput()->with('error','Leave type could not be added.');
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
    public function update(Request $request, LeaveType $leaveType)
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:10', 'unique:leave_types,code,' . $leaveType->id],
                'default_days' => ['required', 'integer', 'min:0'],
            ]);
            DB::transaction(fn () => $this->leaveTypes->update($leaveType, $validated));
            return $request->expectsJson()
                ? response()->json(['success'=>true,'message'=>'Leave type updated successfully.','redirect'=>route('leave-types.index')])
                : back()->with('success','Leave type updated successfully.');
        } catch (ValidationException $exception) { throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return $request->expectsJson()
                ? response()->json(['success'=>false,'message'=>'Leave type could not be updated.'],500)
                : back()->withInput()->with('error','Leave type could not be updated.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LeaveType $leaveType)
    {
        try {
            DB::transaction(fn () => $this->leaveTypes->delete($leaveType));
            return request()->expectsJson()
                ? response()->json(['success'=>true,'message'=>'Leave type deleted successfully.','redirect'=>route('leave-types.index')])
                : back()->with('success','Leave type deleted successfully.');
        } catch (Throwable $exception) {
            report($exception);
            return request()->expectsJson()
                ? response()->json(['success'=>false,'message'=>'Leave type could not be deleted.'],500)
                : back()->with('error','Leave type could not be deleted.');
        }
    }
}
