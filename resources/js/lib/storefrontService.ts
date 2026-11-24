import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { toast } from 'vue-sonner';

export type StorefrontShopSettings = {
    is_service_paused?: boolean;
    is_service_closed?: boolean;
    is_within_working_hours?: boolean;
    auto_close_outside_hours?: boolean;
    closed_message?: string | null;
    opening_hours?: string | null;
    opens_at?: string | null;
    closes_at?: string | null;
    formatted_working_hours?: string | null;
    hotline_phone?: string | null;
};

const DEFAULT_CLOSED_MESSAGE =
    'عذراً، الموقع مغلق حالياً وخدمة الطلبات متوقفة. نرحب بكم مجدداً خلال مواعيد العمل.';

export function useStorefrontService() {
    const page = usePage();

    const shopSettings = computed(() => (page.props.shopSettings ?? {}) as StorefrontShopSettings);
    const isServiceClosed = computed(() => Boolean(shopSettings.value.is_service_closed));
    const closedMessage = computed(
        () => shopSettings.value.closed_message?.trim() || DEFAULT_CLOSED_MESSAGE,
    );
    const workingHoursLabel = computed(
        () =>
            shopSettings.value.formatted_working_hours?.trim() ||
            shopSettings.value.opening_hours?.trim() ||
            'يومياً من 9 صباحاً إلى 11 مساءً',
    );

    function requireOrderingAvailable(onAvailable: () => void): void {
        if (isServiceClosed.value) {
            toast.error(closedMessage.value);

            return;
        }

        onAvailable();
    }

    return {
        shopSettings,
        isServiceClosed,
        closedMessage,
        workingHoursLabel,
        requireOrderingAvailable,
    };
}
