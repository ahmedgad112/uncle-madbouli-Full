export const activityActionLabels: Record<string, string> = {
    'permissions.updated': 'تحديث الصلاحيات',
    'customer.created': 'إضافة عميل',
    'customer.updated': 'تعديل عميل',
    'customer.deleted': 'حذف عميل',
    'product.created': 'إضافة منتج',
    'product.updated': 'تعديل منتج',
    'product.deleted': 'حذف منتج',
    'category.created': 'إضافة قسم',
    'category.updated': 'تعديل قسم',
    'category.deleted': 'حذف قسم',
    'branch.created': 'إضافة فرع',
    'branch.updated': 'تعديل فرع',
    'branch.deleted': 'حذف فرع',
    'offer.created': 'إضافة عرض',
    'offer.updated': 'تعديل عرض',
    'offer.deleted': 'حذف عرض',
    'order.created': 'إنشاء طلب',
    'order.updated': 'تحديث طلب',
    'order.deleted': 'حذف طلب',
    'order.delivery_assigned': 'تعيين دليفري لطلب',
    'order.delivered': 'تأكيد تسليم طلب',
    'user.created': 'إضافة موظف',
    'user.updated': 'تعديل موظف',
    'user.deleted': 'حذف موظف',
};

export function activityActionLabel(action: string): string {
    return activityActionLabels[action] ?? action;
}

export const orderStatusStyles: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800 ring-yellow-200',
    assigned: 'bg-blue-100 text-blue-800 ring-blue-200',
    preparing: 'bg-amber-100 text-amber-800 ring-amber-200',
    out_for_delivery: 'bg-purple-100 text-purple-800 ring-purple-200',
    delivered: 'bg-emerald-100 text-emerald-800 ring-emerald-200',
    cancelled: 'bg-red-100 text-red-800 ring-red-200',
};
