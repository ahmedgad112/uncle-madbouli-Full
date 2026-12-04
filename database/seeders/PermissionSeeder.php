<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Services\PermissionService;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PermissionService::class);
        $service->flushCache();

        $all = array_map(fn (Permission $p): string => $p->value, Permission::cases());
        $existing = $service->allRolePermissions();

        $defaults = [
            UserRole::Admin->value => $all,
            UserRole::CallCenter->value => [
                Permission::CallCenterAccess->value,
                Permission::CallCenterOrdersCreate->value,
                Permission::CallCenterCustomersManage->value,
                Permission::OrdersAssignBranch->value,
                Permission::CustomersView->value,
                Permission::CustomersCreate->value,
                Permission::CustomersUpdate->value,
            ],
            UserRole::Cashier->value => [
                Permission::CashierAccess->value,
                Permission::CashierOrdersView->value,
                Permission::CashierOrdersUpdate->value,
            ],
            UserRole::Delivery->value => [
                Permission::DeliveryAccess->value,
                Permission::DeliveryOrdersView->value,
                Permission::DeliveryOrdersComplete->value,
            ],
        ];

        $merged = $existing;
        $merged[UserRole::Admin->value] = $all;

        foreach ($defaults as $role => $permissions) {
            if ($role === UserRole::Admin->value) {
                continue;
            }

            if (($existing[$role] ?? []) === []) {
                $merged[$role] = $permissions;
            }
        }

        $service->sync($merged);
    }
}
