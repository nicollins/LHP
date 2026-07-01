import { computed, reactive, ref } from 'vue';
import type {
    EventFilters,
    EventListItem,
    FeedMeta,
    FeedPage,
} from '@/types/events';

const DATA_URL = '/events/data';

/**
 * Owns the event listing state shared by every browse view (cards, timeline,
 * table): the current filters, the loaded items, pagination and loading flags.
 *
 * Filtering resets and refetches from page 1; infinite scroll appends. The
 * active filters are mirrored into the address bar so a view is shareable and
 * survives a refresh.
 */
export function useEventFeed(initial: FeedPage, initialFilters: EventFilters) {
    const items = ref<EventListItem[]>([...initial.data]);
    const meta = ref<FeedMeta>({ ...initial.meta });
    const filters = reactive<EventFilters>({ ...initialFilters });

    const loading = ref(false);
    const failed = ref(false);
    let requestId = 0;

    const hasMore = computed(
        () => meta.value.current_page < meta.value.last_page,
    );
    const isEmpty = computed(() => !loading.value && items.value.length === 0);

    function buildParams(page: number): URLSearchParams {
        const params = new URLSearchParams();
        params.set('page', String(page));

        (Object.keys(filters) as (keyof EventFilters)[]).forEach((key) => {
            const value = filters[key];

            if (value !== null && value !== undefined && value !== '') {
                params.set(key, String(value));
            }
        });

        return params;
    }

    function syncUrl(): void {
        if (typeof window === 'undefined') {
            return;
        }

        const params = buildParams(1);
        params.delete('page');
        const query = params.toString();
        window.history.replaceState(
            window.history.state,
            '',
            query ? `?${query}` : window.location.pathname,
        );
    }

    async function fetchPage(page: number, replace: boolean): Promise<void> {
        if (loading.value) {
            return;
        }

        loading.value = true;
        failed.value = false;
        const current = ++requestId;

        try {
            const response = await fetch(
                `${DATA_URL}?${buildParams(page).toString()}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );

            if (!response.ok) {
                throw new Error(`Request failed: ${response.status}`);
            }

            const payload = (await response.json()) as FeedPage;

            // Ignore responses from superseded requests (race-safe filtering).
            if (current !== requestId) {
                return;
            }

            items.value = replace
                ? payload.data
                : [...items.value, ...payload.data];
            meta.value = payload.meta;
        } catch {
            if (current === requestId) {
                failed.value = true;
            }
        } finally {
            if (current === requestId) {
                loading.value = false;
            }
        }
    }

    function loadMore(): void {
        if (hasMore.value) {
            void fetchPage(meta.value.current_page + 1, false);
        }
    }

    function applyFilters(): void {
        syncUrl();
        void fetchPage(1, true);
    }

    function resetFilters(): void {
        filters.status = null;
        filters.type = null;
        filters.city = null;
        filters.from = null;
        filters.to = null;
        applyFilters();
    }

    return {
        items,
        meta,
        filters,
        loading,
        failed,
        hasMore,
        isEmpty,
        loadMore,
        applyFilters,
        resetFilters,
    };
}
