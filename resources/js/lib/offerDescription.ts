import type { ProductUnitType } from '@/lib/productQuantity';

export type OfferDescriptionItem = {
    name: string;
    quantity: number;
    unit_type: ProductUnitType;
};

const ONES = ['', 'واحد', 'اتنين', 'تلاتة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'تمانية', 'تسعة'];
const TEENS = [
    'عشرة',
    'حداشر',
    'اتناشر',
    'تلتاشر',
    'أربعتاشر',
    'خمستاشر',
    'ستاشر',
    'سبعتاشر',
    'تمنتاشر',
    'تسعتاشر',
];
const TENS = ['', '', 'عشرين', 'تلاتين', 'أربعين', 'خمسين', 'ستين', 'سبعين', 'تمانين', 'تسعين'];
const HUNDREDS = ['', 'مية', 'ميتين', 'تلاتمية', 'أربعمية', 'خمسمية', 'ستمية', 'سبعمية', 'تمنمية', 'تسعمية'];

function egyptianBelowThousand(value: number): string {
    const hundreds = Math.floor(value / 100);
    const remainder = value % 100;
    const chunks: string[] = [];

    if (hundreds > 0) {
        chunks.push(HUNDREDS[hundreds]);
    }

    if (remainder === 0) {
        return chunks.join(' و');
    }

    if (remainder < 10) {
        chunks.push(ONES[remainder]);
    } else if (remainder < 20) {
        chunks.push(TEENS[remainder - 10]);
    } else if (remainder % 10 === 0) {
        chunks.push(TENS[Math.floor(remainder / 10)]);
    } else {
        chunks.push(`${ONES[remainder % 10]} و${TENS[Math.floor(remainder / 10)]}`);
    }

    return chunks.filter((chunk) => chunk !== '').join(' و');
}

function egyptianInteger(value: number): string {
    if (value === 0) {
        return 'صفر';
    }

    const thousands = Math.floor(value / 1000);
    const rest = value % 1000;
    const parts: string[] = [];

    if (thousands === 1) {
        parts.push('ألف');
    } else if (thousands === 2) {
        parts.push('ألفين');
    } else if (thousands > 2) {
        parts.push(`${egyptianBelowThousand(thousands)} آلاف`);
    }

    if (rest > 0) {
        parts.push(egyptianBelowThousand(rest));
    }

    return parts.join(' و');
}

function kiloWord(kilos: number): string {
    if (kilos === 1) {
        return 'كيلو';
    }

    if (kilos === 2) {
        return 'كيلوين';
    }

    return `${egyptianInteger(kilos)} كيلو`;
}

function fractionWord(grams: number): string | null {
    if (grams === 250) {
        return 'ربع';
    }

    if (grams === 500) {
        return 'نص';
    }

    if (grams === 750) {
        return 'تلات أرباع';
    }

    return null;
}

/**
 * Examples: 0.25 => ربع كيلو, 0.5 => نص كيلو, 0.75 => تلات أرباع كيلو,
 * 1 => كيلو, 1.5 => كيلو ونص, 2 => كيلوين, 2.5 => كيلوين ونص.
 */
function formatKilogramInWords(quantity: number): string {
    const grams = Math.round(quantity * 1000);
    const kilos = Math.floor(grams / 1000);
    const remainder = grams % 1000;
    const fraction = fractionWord(remainder);

    if (kilos === 0) {
        if (fraction !== null) {
            return `${fraction} كيلو`;
        }

        if (remainder === 0) {
            return '';
        }

        return `${egyptianInteger(remainder)} جرام`;
    }

    const kilosLabel = kiloWord(kilos);

    if (fraction !== null) {
        return `${kilosLabel} و${fraction}`;
    }

    if (remainder === 0) {
        return kilosLabel;
    }

    return `${kilosLabel} و${egyptianInteger(remainder)} جرام`;
}

function formatCountedUnitInWords(quantity: number, singular: string, dual: string, plural: string): string {
    const count = Number.isInteger(quantity) ? quantity : Math.round(quantity);

    if (count === 1) {
        return singular;
    }

    if (count === 2) {
        return dual;
    }

    return `${egyptianInteger(count)} ${plural}`;
}

export function formatOfferItemQuantity(quantity: number, unitType: ProductUnitType): string {
    if (!Number.isFinite(quantity) || quantity <= 0) {
        return '';
    }

    if (unitType === 'kg') {
        return formatKilogramInWords(quantity);
    }

    if (unitType === 'piece') {
        return formatCountedUnitInWords(quantity, 'قطعة', 'قطعتين', 'قطع');
    }

    return formatCountedUnitInWords(quantity, 'علبة', 'علبتين', 'علب');
}

export function buildOfferDescription(items: OfferDescriptionItem[]): string {
    return items
        .map((item) => {
            const quantity = formatOfferItemQuantity(item.quantity, item.unit_type);
            const name = item.name.trim();

            if (quantity === '' || name === '') {
                return '';
            }

            return `${name} ${quantity}`;
        })
        .filter((part) => part !== '')
        .join(' + ');
}
