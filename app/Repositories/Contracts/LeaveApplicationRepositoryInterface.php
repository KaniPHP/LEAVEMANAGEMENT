<?php

namespace App\Repositories\Contracts;

use App\Models\LeaveApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LeaveApplicationRepositoryInterface
{
    public function paginateForUser(int $userId, int $year, int|null $month, int $perPage = 10): LengthAwarePaginator;
    public function findForUser(int $userId, int $id): LeaveApplication;
    public function createApplication(array $data): LeaveApplication;
    public function updateApplication(LeaveApplication $application, array $data): LeaveApplication;
    public function deleteApplication(LeaveApplication $application): bool;
    public function hasOverlappingLeave(int $userId, string $fromDate, string $toDate, string $durationType, string|null $halfDayPeriod, int|null $exceptId = null): bool;
    public function approvedLeaveDays(int $userId, int $leaveTypeId, int $year, int|null $month = null): float;
    public function monthlyApprovedUsage(int $userId, int $leaveTypeId, int $year): array;
}
