export type PasswordStrengthLevel =
    'empty' | 'weak' | 'medium' | 'strong' | 'very-strong';

export type PasswordChecks = {
    minLength: boolean;
    hasLetter: boolean;
    hasNumber: boolean;
    hasMixedCase: boolean;
    hasSymbol: boolean;
};

export type PasswordStrength = {
    score: number;
    maxScore: number;
    filledBars: number;
    level: PasswordStrengthLevel;
    label: string;
    isStrong: boolean;
    checks: PasswordChecks;
};

export const passwordRequirementItems: {
    key: keyof PasswordChecks;
    label: string;
}[] = [
    { key: 'minLength', label: '12 حرف على الأقل' },
    { key: 'hasLetter', label: 'حرف' },
    { key: 'hasNumber', label: 'رقم' },
    { key: 'hasMixedCase', label: 'حروف كبيرة وصغيرة' },
    { key: 'hasSymbol', label: 'رمز خاص (!@#)' },
];

export function evaluatePasswordStrength(password: string): PasswordStrength {
    const checks: PasswordChecks = {
        minLength: password.length >= 12,
        hasLetter: /\p{L}/u.test(password),
        hasNumber: /\d/.test(password),
        hasMixedCase: /[a-z]/.test(password) && /[A-Z]/.test(password),
        hasSymbol: /[^\p{L}\p{N}]/u.test(password),
    };

    const maxScore = 5;

    if (password.length === 0) {
        return {
            score: 0,
            maxScore,
            filledBars: 0,
            level: 'empty',
            label: '',
            isStrong: false,
            checks,
        };
    }

    const score = Object.values(checks).filter(Boolean).length;

    let level: PasswordStrengthLevel = 'weak';
    let label = 'كلمة المرور ضعيفة';
    let filledBars = 1;

    if (score >= 5) {
        level = 'very-strong';
        label = 'كلمة المرور قوية جداً';
        filledBars = 4;
    } else if (score >= 4) {
        level = 'strong';
        label = 'كلمة المرور قوية';
        filledBars = 3;
    } else if (score >= 2) {
        level = 'medium';
        label = 'كلمة المرور متوسطة';
        filledBars = 2;
    }

    return {
        score,
        maxScore,
        filledBars,
        level,
        label,
        isStrong: score >= 4,
        checks,
    };
}
