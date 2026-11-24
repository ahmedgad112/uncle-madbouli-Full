<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class OrderFilterService
{
    /**
     * @return array{
     *     status: string,
     *     branch_id: int|null,
     *     date_preset: string,
     *     date: string|null,
     *     category_id: int|null,
     *     unit_type: string,
     *     product_id: int|null
     * }
     */
    public function fromRequest(Request $request): array
    {
        $branchId = $request->integer('branch_id');
        $categoryId = $request->integer('category_id');
        $productId = $request->integer('product_id');
        $date = $request->string('date')->trim()->toString();

        return [
            'status' => $request->string('status')->toString(),
            'branch_id' => $branchId > 0 ? $branchId : null,
            'date_preset' => $request->string('date_preset')->toString(),
            'date' => $date !== '' ? $date : null,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'unit_type' => $request->string('unit_type')->toString(),
            'product_id' => $productId > 0 ? $productId : null,
        ];
    }

    /**
     * @param  Builder<Order>  $query
     * @param  array{
     *     status: string,
     *     branch_id: int|null,
     *     date_preset: string,
     *     date: string|null,
     *     category_id: int|null,
     *     unit_type: string,
     *     product_id: int|null
     * }  $filters
     * @return Builder<Order>
     */
    public function apply(Builder $query, array $filters): Builder
    {
        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['branch_id'] !== null) {
            $query->where('branch_id', $filters['branch_id']);
        }

        $this->applyDateFilter($query, $filters);

        if ($filters['category_id'] !== null || $filters['unit_type'] !== '' || $filters['product_id'] !== null) {
            $query->whereHas('items.product', function (Builder $productQuery) use ($filters): void {
                if ($filters['category_id'] !== null) {
                    $productQuery->where('category_id', $filters['category_id']);
                }

                if ($filters['unit_type'] !== '') {
                    $productQuery->where('unit_type', $filters['unit_type']);
                }

                if ($filters['product_id'] !== null) {
                    $productQuery->where('id', $filters['product_id']);
                }
            });
        }

        return $query;
    }

    /**
     * @param  Builder<Order>  $query
     * @param  array{
     *     date_preset: string,
     *     date: string|null
     * }  $filters
     */
    private function applyDateFilter(Builder $query, array $filters): void
    {
        $createdAtColumn = $query->qualifyColumn('created_at');

        if ($filters['date'] !== null) {
            $query->whereDate($createdAtColumn, $filters['date']);

            return;
        }

        match ($filters['date_preset']) {
            'today' => $query->whereDate($createdAtColumn, today()),
            'yesterday' => $query->whereDate($createdAtColumn, today()->subDay()),
            'week' => $query->where($createdAtColumn, '>=', now()->startOfWeek()),
            'month' => $query->where($createdAtColumn, '>=', now()->startOfMonth()),
            default => null,
        };
    }
}
