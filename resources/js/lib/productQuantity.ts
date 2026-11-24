export type ProductUnitType = 'kg' | 'piece' | 'box';

export const productUnitLabels: Record<ProductUnitType, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

export function defaultProductQuantity(unitType: ProductUnitType): number {
    return unitType === 'kg' ? 0.5 : 1;
}

export function productQuantityStep(unitType: ProductUnitType): number {
    return unitType === 'kg' ? 0.25 : 1;
}

export function clampProductQuantity(
    quantity: number,
    unitType: ProductUnitType,
    maxQuantity: number,
): number {
    const step = productQuantityStep(unitType);
    const clamped = Math.min(maxQuantity, Math.max(step, quantity));

    return Math.round(clamped * 100) / 100;
}
