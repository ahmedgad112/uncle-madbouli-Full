export const orderStatusStyles: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    assigned: 'bg-blue-100 text-blue-800',
    preparing: 'bg-amber-100 text-amber-800',
    out_for_delivery: 'bg-purple-100 text-purple-800',
    delivered: 'bg-emerald-100 text-emerald-800',
    cancelled: 'bg-red-100 text-red-800',
};

export const orderStatusLabelsAr: Record<string, string> = {
    pending: 'بانتظار التوزيع',
    assigned: 'مُسند لفرع',
    preparing: 'قيد التحضير',
    out_for_delivery: 'في الطريق',
    delivered: 'تم التسليم',
    cancelled: 'ملغي',
};

export function orderStatusLabelAr(status: string, fallback?: string): string {
    return orderStatusLabelsAr[status] ?? fallback ?? status;
}
