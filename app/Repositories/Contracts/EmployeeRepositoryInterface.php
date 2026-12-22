<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EmployeeRepositoryInterface
{
    public function paginateEmployees(string|null $search, int $perPage = 10): LengthAwarePaginator;
    public function findEmployee(int $id): User;
    public function createEmployee(array $data): User;
    public function updateEmployee(User $employee, array $data): User;
    public function deleteEmployee(User $employee): bool;
}
