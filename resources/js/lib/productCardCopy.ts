/**
 * Outer product cards should not reveal prices — those belong on the detail page.
 */
export function productCardDescription(description: string | null | undefined): string | null {
    if (!description) {
        return null;
    }

    const withoutPriceBlock = description
        .split(/\n\s*\n/)
        .filter((block) => !/الأسعار\s*:/.test(block))
        .join('\n\n');

    const cleaned = withoutPriceBlock
        .replace(/(?:^|\s)(?:رول|صغير|وسط|كبير|قطعة)\s*:\s*[\d.]+\s*ج\.?\s*م\.?(?:\s*·\s*)?/gu, ' ')
        .replace(/\s*·\s*/g, ' · ')
        .replace(/\s{2,}/g, ' ')
        .replace(/\s*·\s*$/g, '')
        .trim();

    return cleaned !== '' ? cleaned : null;
}
