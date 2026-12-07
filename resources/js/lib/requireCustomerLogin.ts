import { router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';

export function useRequireCustomerLogin() {
    function requireCustomerLogin(
        onAuthenticated: () => void,
        message = 'يجب تسجيل الدخول أو إنشاء حساب لإتمام الطلب.',
    ): void {
        const customer = usePage().props.auth?.customer;

        if (customer) {
            onAuthenticated();

            return;
        }

        toast.warning(message);

        const currentPath = `${window.location.pathname}${window.location.search}`;
        const loginUrl = `/customer/login?redirect=${encodeURIComponent(currentPath)}`;

        router.visit(loginUrl, {
            preserveScroll: true,
        });
    }

    return { requireCustomerLogin };
}
