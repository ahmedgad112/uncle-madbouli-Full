import { usePoll } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import {
    initializeNewOrderAlertSound,
    isNewOrderSoundEnabled,
    playNewOrderAlertSound,
    setNewOrderSoundEnabled,
} from '@/lib/newOrderAlertSound';

type PollableOrder = {
    id: number | string;
    order_number?: string;
};

type UseNewOrderPollingOptions = {
    interval?: number;
    only?: string[];
    showToast?: boolean;
    playSound?: boolean;
};

export function useNewOrderPolling(
    getOrders: () => PollableOrder[],
    options: UseNewOrderPollingOptions = {},
) {
    const {
        interval = 5000,
        only = ['orders'],
        showToast = true,
        playSound = true,
    } = options;

    const newOrderIds = ref<Array<number | string>>([]);
    const knownOrderIds = ref<Set<number | string>>(
        new Set(getOrders().map((order) => order.id)),
    );
    const soundEnabled = ref(isNewOrderSoundEnabled());
    const soundArmed = ref(false);

    usePoll(
        interval,
        {
            only,
        },
        {
            keepAlive: true,
        },
    );

    watch(
        () => getOrders(),
        (orders) => {
            const freshlyAdded = orders.filter(
                (order) => !knownOrderIds.value.has(order.id),
            );

            if (freshlyAdded.length > 0 && knownOrderIds.value.size > 0) {
                newOrderIds.value = [
                    ...new Set([
                        ...newOrderIds.value,
                        ...freshlyAdded.map((order) => order.id),
                    ]),
                ];

                if (showToast) {
                    for (const order of freshlyAdded) {
                        toast.info(
                            order.order_number
                                ? `طلب جديد: ${order.order_number}`
                                : 'وصل طلب جديد',
                        );
                    }
                }

                if (playSound && soundEnabled.value) {
                    void playNewOrderAlertSound().then((played) => {
                        if (played) {
                            soundArmed.value = true;
                        }
                    });
                }
            }

            knownOrderIds.value = new Set(orders.map((order) => order.id));
        },
        { deep: true },
    );

    function isNewOrder(id: number | string): boolean {
        return newOrderIds.value.includes(id);
    }

    function markOrderSeen(id: number | string): void {
        newOrderIds.value = newOrderIds.value.filter(
            (orderId) => orderId !== id,
        );
    }

    async function toggleSound(): Promise<void> {
        if (soundEnabled.value && !soundArmed.value) {
            const played = await playNewOrderAlertSound();

            if (played) {
                soundArmed.value = true;
                toast.success('صوت التنبيه مفعّل');
            }

            return;
        }

        soundEnabled.value = !soundEnabled.value;
        setNewOrderSoundEnabled(soundEnabled.value);

        if (soundEnabled.value) {
            const played = await playNewOrderAlertSound();

            if (played) {
                soundArmed.value = true;
                toast.success('صوت التنبيه مفعّل');
            }
        } else {
            soundArmed.value = false;
            toast.info('تم إيقاف صوت التنبيه');
        }
    }

    onMounted(() => {
        soundEnabled.value = isNewOrderSoundEnabled();
        initializeNewOrderAlertSound();
    });

    return {
        newOrderIds,
        isNewOrder,
        markOrderSeen,
        soundEnabled,
        soundArmed,
        toggleSound,
    };
}
