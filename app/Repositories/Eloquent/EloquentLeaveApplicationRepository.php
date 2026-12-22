<?php

namespace App\Repositories\Eloquent;

use App\Models\LeaveApplication;
use App\Repositories\Contracts\LeaveApplicationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentLeaveApplicationRepository implements LeaveApplicationRepositoryInterface
{
    public function paginateForUser(int $userId, int $year, ?int $month, int $perPage = 5): LengthAwarePaginator
    {
        $query = LeaveApplication::with(['leaveType'])
            ->where('user_id', $userId)
            ->whereYear('from_date', $year);

        if ($month) {
            $query->whereMonth('from_date', $month);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function findForUser(int $userId, int $id): LeaveApplication
    {
        return LeaveApplication::where('user_id', $userId)->findOrFail($id);
    }

    public function createApplication(array $data): LeaveApplication
    {
        return LeaveApplication::create($data);
    }

    public function updateApplication(LeaveApplication $application, array $data): LeaveApplication
    {
        $application->update($data);
        return $application->refresh();
    }

    public function deleteApplication(LeaveApplication $application): bool
    {
        return (bool) $application->delete();
    }

    public function hasOverlappingLeave(int $userId, string $fromDate, string $toDate, string $durationType, ?string $halfDayPeriod, ?int $exceptId = null): bool
    {
        $query = LeaveApplication::where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($query) use ($fromDate, $toDate) {
                $query->whereBetween('from_date', [$fromDate, $toDate])
                    ->orWhereBetween('to_date', [$fromDate, $toDate])
                    ->orWhere(function ($query) use ($fromDate, $toDate) {
                        $query->where('from_date', '<=', $fromDate)
                            ->where('to_date', '>=', $toDate);
                    });
            })
            ->where(function ($query) use ($durationType, $halfDayPeriod) {
                if ($durationType === 'full') {
                    $query->whereRaw('1 = 1');
                } else {
                    $query->where('duration_type', 'full')
                        ->orWhere('half_day_period', $halfDayPeriod);
                }
            });

        if ($exceptId) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }

    public function approvedLeaveDays(int $userId, int $leaveTypeId, int $year, ?int $month = null): float
    {
        $query = LeaveApplication::withTrashed()
            ->where('user_id', $userId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('status', 'approved')
            ->whereYear('from_date', $year);

        if ($month) {
            $query->whereMonth('from_date', $month);
        }

        return (float) $query->get()->sum(
            fn ($application) => (float) ($application->leave_days
                ?? ($application->from_date->diffInDays($application->to_date) + 1))
        );
    }

    public function monthlyApprovedUsage(int $userId, int $leaveTypeId, int $year): array
    {
        return LeaveApplication::withTrashed()
            ->where('user_id', $userId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('status', 'approved')
            ->whereYear('from_date', $year)
            ->get()
            ->groupBy(fn ($application) => $application->from_date->format('m'))
            ->map(fn ($items) => (float) $items->sum(
                fn ($application) => (float) ($application->leave_days
                    ?? ($application->from_date->diffInDays($application->to_date) + 1))
            ))
            ->all();
    }
}
