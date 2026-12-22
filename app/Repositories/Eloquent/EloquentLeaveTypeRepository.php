<?php

namespace App\Repositories\Eloquent;

use App\Models\LeaveType;
use App\Repositories\Contracts\LeaveTypeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentLeaveTypeRepository implements LeaveTypeRepositoryInterface
{
    public function allOrdered(): Collection
    {
        return LeaveType::orderBy('code')->get();
    }
    public function paginateOrdered(int $perPage = 5): LengthAwarePaginator
    {
        return LeaveType::orderBy('code')->paginate($perPage)->withQueryString();
    }

    public function find(int $id): LeaveType
    {
        return LeaveType::findOrFail($id);
    }

    public function create(array $data): LeaveType
    {
        return LeaveType::create($data);
    }

    public function update(LeaveType $leaveType, array $data): LeaveType
    {
        $leaveType->update($data);
        return $leaveType->refresh();
    }

    public function delete(LeaveType $leaveType): bool
    {
        return (bool) $leaveType->delete();
    }
}
