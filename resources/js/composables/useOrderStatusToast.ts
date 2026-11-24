import { ref, watch, type Ref } from 'vue';
import { toast } from 'vue-sonner';
import { orderStatusLabelsAr } from '@/lib/orderStatusLabels';

export function useOrderStatusToast(
    getStatus: () => string,
    getLabel?: () => string,
): void {
    const previousStatus: Ref<string | null> = ref(null);

    watch(
        getStatus,
        (status) => {
            if (previousStatus.value !== null && previousStatus.value !== status) {
                const label = getLabel?.() ?? orderStatusLabelsAr[status] ?? status;
                toast.info(`تم تحديث حالة الطلب: ${label}`);
            }

            previousStatus.value = status;
        },
        { immediate: true },
    );
}

export function useOrdersStatusToast(
    getOrders: () => Array<{ id: number; status: string; order_number: string }>,
): void {
    const previousStatuses = ref<Record<number, string>>({});

    watch(
        getOrders,
        (orders) => {
            for (const order of orders) {
                const previous = previousStatuses.value[order.id];

                if (previous !== undefined && previous !== order.status) {
                    const label = orderStatusLabelsAr[order.status] ?? order.status;
                    toast.info(`تحديث ${order.order_number}: ${label}`);
                }
            }

            previousStatuses.value = Object.fromEntries(
                orders.map((order) => [order.id, order.status]),
            );
        },
        { deep: true, immediate: true },
    );
}
