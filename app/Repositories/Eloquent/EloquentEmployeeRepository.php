<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentEmployeeRepository implements EmployeeRepositoryInterface
{
    public function paginateEmployees(?string $search, int $perPage = 5): LengthAwarePaginator
    {
        return User::query()
            ->where('is_admin', false)
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findEmployee(int $id): User
    {
        return User::where('is_admin', false)->findOrFail($id);
    }

    public function createEmployee(array $data): User
    {
        return User::create($data);
    }

    public function updateEmployee(User $employee, array $data): User
    {
        $employee->update($data);
        return $employee->refresh();
    }

    public function deleteEmployee(User $employee): bool
    {
        return (bool) $employee->delete();
    }
}
