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
        router.visit('/customer/login', {
            data: {},
            preserveScroll: true,
        });
    }

    return { requireCustomerLogin };
}
