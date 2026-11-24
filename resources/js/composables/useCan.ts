import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useCan() {
    const page = usePage();

    const permissions = computed(() => {
        const auth = page.props.auth as { permissions?: string[] };

        return auth.permissions ?? [];
    });

    function can(permission: string): boolean {
        return permissions.value.includes(permission);
    }

    function canAny(required: string[]): boolean {
        return required.some((permission) => can(permission));
    }

    return { permissions, can, canAny };
}
