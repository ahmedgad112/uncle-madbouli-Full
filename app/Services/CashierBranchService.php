<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

class CashierBranchService
{
    private const SESSION_KEY = 'cashier_branch_id';

    public function __construct(private Session $session) {}

    public function canSelectBranch(User $user): bool
    {
        return $user->branch_id === null;
    }

    public function resolveBranchId(User $user): ?int
    {
        if ($user->branch_id !== null) {
            return (int) $user->branch_id;
        }

        $branchId = $this->session->get(self::SESSION_KEY);

        return is_numeric($branchId) ? (int) $branchId : null;
    }

    public function resolveBranch(User $user): ?Branch
    {
        $branchId = $this->resolveBranchId($user);

        if ($branchId === null) {
            return null;
        }

        return Branch::query()
            ->where('is_active', true)
            ->find($branchId);
    }

    /**
     * @return Collection<int, Branch>
     */
    public function selectableBranches(): Collection
    {
        return Branch::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'address']);
    }

    public function select(int $branchId): void
    {
        $this->session->put(self::SESSION_KEY, $branchId);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }
}
