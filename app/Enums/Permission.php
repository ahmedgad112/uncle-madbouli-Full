<?php

namespace App\Enums;

enum Permission: string
{
    case DashboardView = 'dashboard.view';

    case ProductsView = 'products.view';
    case ProductsCreate = 'products.create';
    case ProductsUpdate = 'products.update';
    case ProductsDelete = 'products.delete';

    case CategoriesView = 'categories.view';
    case CategoriesCreate = 'categories.create';
    case CategoriesUpdate = 'categories.update';
    case CategoriesDelete = 'categories.delete';

    case BranchesView = 'branches.view';
    case BranchesCreate = 'branches.create';
    case BranchesUpdate = 'branches.update';
    case BranchesDelete = 'branches.delete';

    case CodesView = 'codes.view';
    case CodesCreate = 'codes.create';
    case CodesUpdate = 'codes.update';
    case CodesDelete = 'codes.delete';

    case OffersView = 'offers.view';
    case OffersCreate = 'offers.create';
    case OffersUpdate = 'offers.update';
    case OffersDelete = 'offers.delete';

    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersUpdate = 'orders.update';
    case OrdersDelete = 'orders.delete';
    case OrdersAssignBranch = 'orders.assign_branch';
    case OrdersAssignDelivery = 'orders.assign_delivery';

    case CustomersView = 'customers.view';
    case CustomersCreate = 'customers.create';
    case CustomersUpdate = 'customers.update';
    case CustomersDelete = 'customers.delete';

    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';

    case PermissionsManage = 'permissions.manage';
    case ActivityLogView = 'activity_log.view';

    case ReportsView = 'reports.view';

    case CallCenterAccess = 'call_center.access';
    case CallCenterOrdersCreate = 'call_center.orders.create';
    case CallCenterCustomersManage = 'call_center.customers.manage';

    case CashierAccess = 'cashier.access';
    case CashierOrdersView = 'cashier.orders.view';
    case CashierOrdersUpdate = 'cashier.orders.update';

    case DeliveryAccess = 'delivery.access';
    case DeliveryOrdersView = 'delivery.orders.view';
    case DeliveryOrdersComplete = 'delivery.orders.complete';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'عرض لوحة التحكم',
            self::ProductsView => 'عرض المنتجات',
            self::ProductsCreate => 'إضافة منتج',
            self::ProductsUpdate => 'تعديل منتج',
            self::ProductsDelete => 'حذف منتج',
            self::CategoriesView => 'عرض الأقسام',
            self::CategoriesCreate => 'إضافة قسم',
            self::CategoriesUpdate => 'تعديل قسم',
            self::CategoriesDelete => 'حذف قسم',
            self::BranchesView => 'عرض الفروع',
            self::BranchesCreate => 'إضافة فرع',
            self::BranchesUpdate => 'تعديل فرع',
            self::BranchesDelete => 'حذف فرع',
            self::CodesView => 'عرض أكواد الخصم',
            self::CodesCreate => 'إضافة كود خصم',
            self::CodesUpdate => 'تعديل كود خصم',
            self::CodesDelete => 'حذف كود خصم',
            self::OffersView => 'عرض العروض',
            self::OffersCreate => 'إضافة عرض',
            self::OffersUpdate => 'تعديل عرض',
            self::OffersDelete => 'حذف عرض',
            self::OrdersView => 'عرض الطلبات',
            self::OrdersCreate => 'إنشاء طلب',
            self::OrdersUpdate => 'تحديث طلب',
            self::OrdersDelete => 'حذف طلب',
            self::OrdersAssignBranch => 'تعيين فرع للطلب',
            self::OrdersAssignDelivery => 'تعيين دليفري للطلب',
            self::CustomersView => 'عرض العملاء',
            self::CustomersCreate => 'إضافة عميل',
            self::CustomersUpdate => 'تعديل عميل',
            self::CustomersDelete => 'حذف عميل',
            self::UsersView => 'عرض الموظفين',
            self::UsersCreate => 'إضافة موظف',
            self::UsersUpdate => 'تعديل موظف',
            self::UsersDelete => 'حذف موظف',
            self::PermissionsManage => 'إدارة الصلاحيات',
            self::ActivityLogView => 'عرض سجل النشاط',
            self::ReportsView => 'عرض التقارير',
            self::CallCenterAccess => 'دخول مركز الاتصال',
            self::CallCenterOrdersCreate => 'إنشاء طلب (مركز الاتصال)',
            self::CallCenterCustomersManage => 'إدارة عملاء (مركز الاتصال)',
            self::CashierAccess => 'دخول الكاشير',
            self::CashierOrdersView => 'عرض طلبات الكاشير',
            self::CashierOrdersUpdate => 'تحديث حالة الطلب',
            self::DeliveryAccess => 'دخول شاشة الدليفري',
            self::DeliveryOrdersView => 'عرض طلبات الدليفري',
            self::DeliveryOrdersComplete => 'تأكيد تسليم الطلب',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::DashboardView => 'لوحة التحكم',
            self::ProductsView, self::ProductsCreate, self::ProductsUpdate, self::ProductsDelete => 'المنتجات',
            self::CategoriesView, self::CategoriesCreate, self::CategoriesUpdate, self::CategoriesDelete => 'الأقسام',
            self::BranchesView, self::BranchesCreate, self::BranchesUpdate, self::BranchesDelete => 'الفروع',
            self::CodesView, self::CodesCreate, self::CodesUpdate, self::CodesDelete => 'أكواد الخصم',
            self::OffersView, self::OffersCreate, self::OffersUpdate, self::OffersDelete => 'العروض',
            self::OrdersView, self::OrdersCreate, self::OrdersUpdate, self::OrdersDelete, self::OrdersAssignBranch, self::OrdersAssignDelivery => 'الطلبات',
            self::CustomersView, self::CustomersCreate, self::CustomersUpdate, self::CustomersDelete => 'العملاء',
            self::UsersView, self::UsersCreate, self::UsersUpdate, self::UsersDelete => 'الموظفين',
            self::PermissionsManage => 'الصلاحيات',
            self::ActivityLogView => 'سجل النشاط',
            self::ReportsView => 'التقارير',
            self::CallCenterAccess, self::CallCenterOrdersCreate, self::CallCenterCustomersManage => 'مركز الاتصال',
            self::CashierAccess, self::CashierOrdersView, self::CashierOrdersUpdate => 'الكاشير',
            self::DeliveryAccess, self::DeliveryOrdersView, self::DeliveryOrdersComplete => 'الدليفري',
        };
    }

    /**
     * @return list<array{value: string, label: string, group: string}>
     */
    public static function catalog(): array
    {
        return array_map(
            fn (self $permission): array => [
                'value' => $permission->value,
                'label' => $permission->label(),
                'group' => $permission->group(),
            ],
            self::cases(),
        );
    }
}
