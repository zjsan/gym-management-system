import { computed, ref } from "vue";

/**
 * Reusable pagination composable that reads pagination state from a Pinia store
 * and triggers page transitions via a custom callback (e.g., filter-aware loader)
 * or a named store fetch method.
 *
 * @param {Object} store - Reactive Pinia store containing pagination fields
 * @param {Function|null} onPageChange - Custom handler receiving (pageNumber)
 * @param {Object} options - Optional configuration { fetchMethodName }
 */
export function usePagination(store, onPageChange = null, options = {}) {
    const { fetchMethodName = null } = options;

    // Normalize reactive store fields with safe defaults to avoid NaN or undefined UI states
    const currentPage = computed(() => Number(store.currentPage) || 1);
    const lastPage = computed(() => Number(store.lastPage) || 1);
    const itemsPerPage = computed(() => Number(store.itemsPerPage) || 10);
    const totalItems = computed(() => Number(store.totalItems) || 0);
    const isLoading = computed(() => Boolean(store.loading));
    const error = computed(() => store.errors);

    // Stores a string error message if a page-change handler throws
    const paginationError = ref(null);

    /**
     * Executes the page transition using `onPageChange` first, or falls back to
     * `store[fetchMethodName](pageNumber)` if configured.
     */
    const executePageChange = async (pageNumber) => {
        paginationError.value = null;

        try {
            // component supplies its own loader so active search/filters stay intact
            if (typeof onPageChange === "function") {
                await onPageChange(pageNumber);
                return;
            }

            // call a named store method directly instead of scanning Object.keys(store)
            if (fetchMethodName && typeof store[fetchMethodName] === "function") {
                await store[fetchMethodName](pageNumber);
                return;
            }

            console.warn(
                "[usePagination]: No onPageChange callback or valid fetchMethodName provided.",
            );
        } catch (err) {
            // Always store a readable string message rather than a raw error object
            paginationError.value =
                err?.message || "An error occurred during page transition.";
            console.error("[usePagination Error]:", err);

            // Re-throw so calling components can handle or display the error if needed
            throw err;
        }
    };

    // Move to the previous page unless already on page 1 or currently loading
    const prevPage = async () => {
        if (isLoading.value) return;
        if (currentPage.value > 1) {
            await executePageChange(currentPage.value - 1);
        }
    };

    // Move to the next page unless already on the last page or currently loading
    const nextPage = async () => {
        if (isLoading.value) return;
        if (currentPage.value < lastPage.value) {
            await executePageChange(currentPage.value + 1);
        }
    };

    // Jump directly to a specific valid integer page different from `currentPage`
    const goToPage = async (page) => {
        if (isLoading.value) return;
        const pageNumber = Number(page);
        if (
            Number.isInteger(pageNumber) &&
            pageNumber >= 1 &&
            pageNumber <= lastPage.value &&
            pageNumber !== currentPage.value
        ) {
            await executePageChange(pageNumber);
        }
    };

    // Computes a fixed-width sliding window of page numbers around `currentPage`
    const visiblePages = computed(() => {
        const current = currentPage.value;
        const last = lastPage.value;
        const delta = 2; // Number of pages to show on each side of currentPage when possible

        let start = Math.max(1, current - delta);
        let end = Math.min(last, current + delta);

        // Expand `end` if near the start so the button window stays consistent
        if (current - start < delta) {
            end = Math.min(last, end + (delta - (current - start)));
        }

        // Expand `start` if near the end so the button window stays consistent
        if (end - current < delta) {
            start = Math.max(1, start - (delta - (end - current)));
        }

        const range = [];
        for (let i = start; i <= end; i++) {
            range.push(i);
        }
        return range;
    });

    // First item index shown on the current page (1-based; 0 when empty)
    const rangeStart = computed(() => {
        if (totalItems.value === 0) return 0;
        return (currentPage.value - 1) * itemsPerPage.value + 1;
    });

    // Last item index shown on the current page, capped at `totalItems`
    const rangeEnd = computed(() => {
        const end = currentPage.value * itemsPerPage.value;
        return end > totalItems.value ? totalItems.value : end;
    });

    return {
        currentPage,
        lastPage,
        itemsPerPage,
        totalItems,
        isLoading,
        error,
        paginationError,
        visiblePages,
        rangeStart,
        rangeEnd,
        prevPage,
        nextPage,
        goToPage,
    };
}