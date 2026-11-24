export const fulfillmentTypeStyles: Record<string, string> = {
    delivery: 'bg-sky-100 text-sky-800 ring-sky-200',
    pickup: 'bg-violet-100 text-violet-800 ring-violet-200',
};

export const fulfillmentTypeLabelsAr: Record<string, string> = {
    delivery: 'توصيل',
    pickup: 'استلام من الفرع',
};

export function fulfillmentTypeLabel(
    type: string,
    fallback?: string | null,
): string {
    return fallback ?? fulfillmentTypeLabelsAr[type] ?? type;
}
