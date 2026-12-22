<?php

namespace App\Repositories\Contracts;

use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LeaveTypeRepositoryInterface
{
    public function allOrdered(): Collection;
    public function paginateOrdered(int $perPage = 10): LengthAwarePaginator;
    public function find(int $id): LeaveType;
    public function create(array $data): LeaveType;
    public function update(LeaveType $leaveType, array $data): LeaveType;
    public function delete(LeaveType $leaveType): bool;
}
