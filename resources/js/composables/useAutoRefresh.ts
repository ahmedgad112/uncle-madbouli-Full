import { usePoll } from '@inertiajs/vue3';

type UseAutoRefreshOptions = {
    interval?: number;
    only: string[];
    preserveState?: boolean;
    keepAlive?: boolean;
};

export function useAutoRefresh(options: UseAutoRefreshOptions): void {
    usePoll(
        options.interval ?? 5000,
        {
            only: options.only,
            preserveScroll: true,
            preserveState: options.preserveState ?? true,
        },
        {
            keepAlive: options.keepAlive ?? true,
        },
    );
}
