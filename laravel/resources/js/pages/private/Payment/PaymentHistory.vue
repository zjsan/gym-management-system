<template>
    <div class="space-y-5">
        <!-- Grouped Financial Telemetry Strip (3 Columns) -->
        <Card
            class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
        >
            <div
                class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-zinc-200/80"
            >
                <!-- Today's Revenue -->
                <div class="p-5 hover:bg-zinc-50/70 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-xs font-semibold text-zinc-500 tracking-tight"
                        >
                            Today&apos;s Revenue
                        </span>
                        <Wallet class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                    </div>

                    <div v-if="isLoading" class="mt-2.5 space-y-2">
                        <Skeleton class="h-7 w-28 bg-zinc-100" />
                        <Skeleton class="h-3.5 w-32 bg-zinc-100" />
                    </div>
                    <template v-else>
                        <div class="flex items-center gap-2.5 mt-2">
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight leading-none"
                            >
                                {{
                                    formatCurrency(
                                        paymentStore.summaryData.today_revenue,
                                    )
                                }}
                            </p>
                            <span
                                class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15"
                            >
                                Daily
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-2">
                            Settled registrations, renewals &amp; walk-ins
                        </p>
                    </template>
                </div>

                <!-- Weekly Revenue -->
                <div class="p-5 hover:bg-zinc-50/70 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-xs font-semibold text-zinc-500 tracking-tight"
                        >
                            This Week&apos;s Revenue
                        </span>
                        <TrendingUp
                            class="w-3.5 h-3.5 text-zinc-400 shrink-0"
                        />
                    </div>

                    <div v-if="isLoading" class="mt-2.5 space-y-2">
                        <Skeleton class="h-7 w-28 bg-zinc-100" />
                        <Skeleton class="h-3.5 w-32 bg-zinc-100" />
                    </div>
                    <template v-else>
                        <div class="flex items-center gap-2.5 mt-2">
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight leading-none"
                            >
                                {{
                                    formatCurrency(
                                        paymentStore.summaryData.week_revenue,
                                    )
                                }}
                            </p>
                            <span
                                class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-zinc-100 text-zinc-700"
                            >
                                7 Days
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-2">
                            Rolling weekly collection total
                        </p>
                    </template>
                </div>

                <!-- Monthly Revenue -->
                <div class="p-5 hover:bg-zinc-50/70 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-xs font-semibold text-zinc-500 tracking-tight"
                        >
                            This Month&apos;s Revenue
                        </span>
                        <CalendarRange
                            class="w-3.5 h-3.5 text-zinc-400 shrink-0"
                        />
                    </div>

                    <div v-if="isLoading" class="mt-2.5 space-y-2">
                        <Skeleton class="h-7 w-28 bg-zinc-100" />
                        <Skeleton class="h-3.5 w-32 bg-zinc-100" />
                    </div>
                    <template v-else>
                        <div class="flex items-center gap-2.5 mt-2">
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight leading-none"
                            >
                                {{
                                    formatCurrency(
                                        paymentStore.summaryData.month_revenue,
                                    )
                                }}
                            </p>
                            <span
                                class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-zinc-100 text-zinc-700"
                            >
                                MTD
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-2">
                            Month-to-date gross ledger inflow
                        </p>
                    </template>
                </div>
            </div>
        </Card>

        <!-- Self-Contained Financial Ledger Card -->
        <Card
            class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
        >
            <!-- Filter & Action Toolbar -->
            <div
                class="p-4 sm:px-5 border-b border-zinc-200/80 bg-zinc-50/40 flex flex-col xl:flex-row xl:items-center justify-between gap-3"
            >
                <!-- Left Filters: Search + Category + Date Range -->
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="relative w-full sm:w-60">
                        <Search
                            class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        />
                        <Input
                            v-model="paymentStore.filters.search"
                            @input="handleFilterChange"
                            type="text"
                            placeholder="Search receipt # or customer..."
                            class="pl-8.5 h-9 bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                        />
                    </div>

                    <select
                        v-model="paymentStore.filters.category"
                        @change="handleFilterChange"
                        aria-label="Filter by payment category"
                        class="h-9 px-3 rounded-lg bg-white border border-zinc-200/90 text-xs font-medium text-[#0F1115] focus:outline-none focus:ring-2 focus:ring-[#F8313B]/20 focus:border-[#F8313B] cursor-pointer"
                    >
                        <option value="">All Categories</option>
                        <option value="membership_registration">
                            Registration
                        </option>
                        <option value="membership_renewal">Renewal</option>
                        <option value="walkin_fee">Walk-In Fee</option>
                    </select>

                    <div class="flex items-center gap-1.5">
                        <Input
                            v-model="paymentStore.filters.start_date"
                            @change="handleFilterChange"
                            type="date"
                            aria-label="Start date"
                            class="h-9 w-auto bg-white border-zinc-200/90 text-xs text-[#0F1115] tabular-nums focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                        />
                        <span class="text-[11px] font-medium text-zinc-400">
                            to
                        </span>
                        <Input
                            v-model="paymentStore.filters.end_date"
                            @change="handleFilterChange"
                            type="date"
                            aria-label="End date"
                            class="h-9 w-auto bg-white border-zinc-200/90 text-xs text-[#0F1115] tabular-nums focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                        />
                    </div>
                </div>

                <!-- Right Actions: Reset + Export CSV + Print + Email Summary -->
                <!-- Responsive 2-col on mobile, inline flex wrap on sm+ -->
                <div
                    class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 w-full xl:w-auto shrink-0"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="handleResetFilters"
                        class="h-9 px-3 rounded-lg border-zinc-200/90 bg-white hover:bg-zinc-50 text-xs font-semibold text-zinc-600 hover:text-[#0F1115] justify-center gap-1.5 cursor-pointer"
                    >
                        <RotateCcw class="w-3.5 h-3.5 text-zinc-500 shrink-0" />
                        <span>Reset</span>
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="paymentStore.exportPayments"
                        class="h-9 px-3 rounded-lg border-zinc-200/90 bg-white hover:bg-zinc-50 text-xs font-semibold text-[#0F1115] justify-center gap-1.5 cursor-pointer"
                    >
                        <Download class="w-3.5 h-3.5 text-zinc-500 shrink-0" />
                        <span>Export CSV</span>
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="isSummaryModalOpen = true"
                        class="h-9 px-3 rounded-lg border-zinc-200/90 bg-white hover:bg-zinc-50 text-xs font-semibold text-[#0F1115] justify-center gap-1.5 cursor-pointer"
                    >
                        <Printer class="w-3.5 h-3.5 text-zinc-500 shrink-0" />
                        <span>Print Summary</span>
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        @click="showEmailModal = true"
                        class="h-9 px-3.5 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 justify-center gap-1.5 transition-all cursor-pointer"
                    >
                        <Mail class="w-3.5 h-3.5 shrink-0" />
                        <span>Email Summary</span>
                    </Button>
                </div>
            </div>

            <!-- Transaction Table -->
            <div class="w-full overflow-x-auto">
                <Table
                    class="w-full min-w-[1020px] table-fixed text-xs border-collapse"
                >
                    <colgroup>
                        <col class="w-[130px]" />
                        <col class="w-[230px]" />
                        <col class="w-[190px]" />
                        <col class="w-[130px]" />
                        <col class="w-[170px]" />
                        <col class="w-[170px]" />
                    </colgroup>

                    <TableHeader
                        class="bg-zinc-50/70 border-b border-zinc-200/80 [&_tr]:border-b-0"
                    >
                        <TableRow class="hover:bg-transparent border-none">
                            <TableHead
                                class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 whitespace-nowrap"
                            >
                                Receipt #
                            </TableHead>
                            <TableHead
                                class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 whitespace-nowrap"
                            >
                                Customer
                            </TableHead>
                            <TableHead
                                class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 whitespace-nowrap"
                            >
                                Category
                            </TableHead>
                            <TableHead
                                class="h-10 py-2.5 px-4 sm:px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-zinc-500 whitespace-nowrap"
                            >
                                Amount
                            </TableHead>
                            <TableHead
                                class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 whitespace-nowrap"
                            >
                                Processed By
                            </TableHead>
                            <TableHead
                                class="h-10 py-2.5 px-4 sm:px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-zinc-500 whitespace-nowrap"
                            >
                                Date &amp; Time
                            </TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody
                        class="divide-y divide-zinc-100 [&_tr:last-child]:border-0"
                    >
                        <!-- Loading Skeletons -->
                        <template v-if="isLoading">
                            <TableRow
                                v-for="n in 6"
                                :key="n"
                                class="border-zinc-100 hover:bg-transparent"
                            >
                                <TableCell
                                    colspan="6"
                                    class="py-3.5 px-4 sm:px-5"
                                >
                                    <div
                                        class="grid grid-cols-6 items-center gap-4"
                                    >
                                        <Skeleton
                                            class="h-3.5 w-24 bg-zinc-100"
                                        />
                                        <Skeleton
                                            class="h-3.5 w-36 bg-zinc-100"
                                        />
                                        <Skeleton
                                            class="h-5 w-20 rounded-md bg-zinc-100"
                                        />
                                        <Skeleton
                                            class="h-3.5 w-16 ml-auto bg-zinc-100"
                                        />
                                        <Skeleton
                                            class="h-3.5 w-28 bg-zinc-100"
                                        />
                                        <Skeleton
                                            class="h-3.5 w-32 ml-auto bg-zinc-100"
                                        />
                                    </div>
                                </TableCell>
                            </TableRow>
                        </template>

                        <!-- Empty State -->
                        <TableRow
                            v-else-if="paymentStore.payments.length === 0"
                            class="hover:bg-transparent"
                        >
                            <TableCell
                                colspan="6"
                                class="py-14 px-4 sm:px-5 text-center"
                            >
                                <div
                                    class="max-w-xs mx-auto flex flex-col items-center"
                                >
                                    <div
                                        class="w-10 h-10 rounded-xl bg-zinc-100 text-zinc-500 flex items-center justify-center mb-3"
                                    >
                                        <Receipt class="w-5 h-5" />
                                    </div>
                                    <p class="text-xs font-bold text-[#0F1115]">
                                        No payment records found
                                    </p>
                                    <p
                                        class="text-[11px] text-zinc-500 mt-1 leading-relaxed"
                                    >
                                        Try adjusting your search query,
                                        category filter, or date range.
                                    </p>
                                </div>
                            </TableCell>
                        </TableRow>

                        <!-- Transaction Rows -->
                        <TableRow
                            v-else
                            v-for="p in paymentStore.payments"
                            :key="p.id"
                            class="border-zinc-100 hover:bg-zinc-50/80 transition-colors"
                        >
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 font-mono text-[11px] font-semibold text-zinc-700 tabular-nums truncate"
                            >
                                {{ p.receipt_no }}
                            </TableCell>

                            <TableCell
                                class="py-3.5 px-4 sm:px-5 font-medium text-[#0F1115] truncate"
                            >
                                <template v-if="p.member">
                                    <span>
                                        {{ p.member.first_name }}
                                        {{ p.member.last_name }}
                                    </span>
                                    <span
                                        class="ml-1.5 font-mono text-[11px] text-zinc-500 tabular-nums"
                                    >
                                        {{ p.member.membership_no }}
                                    </span>
                                </template>
                                <template v-else-if="p.walkin">
                                    <span>{{ p.walkin.name }}</span>
                                    <span
                                        class="ml-1.5 px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 text-[10px] font-semibold"
                                    >
                                        Walk-In
                                    </span>
                                </template>
                                <span v-else class="text-zinc-400">—</span>
                            </TableCell>

                            <TableCell
                                class="py-3.5 px-4 sm:px-5 whitespace-nowrap"
                            >
                                <span
                                    :class="[
                                        'inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border',
                                        p.category === 'membership_registration'
                                            ? 'bg-zinc-50 text-[#0F1115] border-zinc-200/90'
                                            : p.category ===
                                                'membership_renewal'
                                              ? 'bg-emerald-50/80 text-emerald-700 border-emerald-200/80'
                                              : 'bg-zinc-100/80 text-zinc-700 border-zinc-200/70',
                                    ]"
                                >
                                    {{ formatCategory(p.category) }}
                                </span>
                            </TableCell>

                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-right font-bold text-[#0F1115] tabular-nums whitespace-nowrap"
                            >
                                {{ formatCurrency(p.amount) }}
                            </TableCell>

                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-left text-zinc-600 truncate"
                            >
                                {{ formatStaffName(p) }}
                            </TableCell>

                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-right text-[11px] font-mono text-zinc-500 tabular-nums whitespace-nowrap"
                            >
                                {{ formatDate(p.paid_at) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Pagination Footer -->
            <div
                v-if="totalItems > 0"
                class="flex flex-col sm:flex-row items-center justify-between px-5 py-3.5 bg-zinc-50/60 border-t border-zinc-200/80 gap-3"
            >
                <div
                    class="text-[11px] text-zinc-500 font-medium tabular-nums order-2 sm:order-1"
                >
                    Showing
                    <span class="text-[#0F1115] font-semibold">{{
                        rangeStart
                    }}</span>
                    to
                    <span class="text-[#0F1115] font-semibold">{{
                        rangeEnd
                    }}</span>
                    of
                    <span class="text-[#0F1115] font-semibold">{{
                        totalItems
                    }}</span>
                    transactions
                </div>

                <div
                    class="flex items-center gap-1.5 order-1 sm:order-2 w-full sm:w-auto justify-end"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="prevPage"
                        :disabled="currentPage === 1 || isLoading"
                        class="h-8 px-2.5 rounded-lg border-zinc-200/90 bg-white text-xs font-semibold text-zinc-700 gap-1 cursor-pointer"
                    >
                        <ChevronLeft class="w-3.5 h-3.5" />
                        <span>Prev</span>
                    </Button>

                    <div class="hidden md:flex items-center gap-1">
                        <button
                            v-for="page in visiblePages"
                            :key="page"
                            type="button"
                            @click="goToPage(page)"
                            :disabled="isLoading"
                            :class="[
                                'w-8 h-8 rounded-lg text-xs font-semibold border transition-colors tabular-nums cursor-pointer',
                                page === currentPage
                                    ? 'bg-[#F8313B] text-white border-[#F8313B]'
                                    : 'bg-white text-zinc-600 border-zinc-200 hover:bg-zinc-50 disabled:opacity-50',
                            ]"
                        >
                            {{ page }}
                        </button>
                    </div>

                    <span
                        class="text-xs font-medium text-zinc-500 md:hidden px-2 tabular-nums"
                    >
                        Page {{ currentPage }} of {{ lastPage }}
                    </span>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="nextPage"
                        :disabled="currentPage === lastPage || isLoading"
                        class="h-8 px-2.5 rounded-lg border-zinc-200/90 bg-white text-xs font-semibold text-zinc-700 gap-1 cursor-pointer"
                    >
                        <span>Next</span>
                        <ChevronRight class="w-3.5 h-3.5" />
                    </Button>
                </div>
            </div>
        </Card>

        <!-- Summary & Email Modals -->
        <SalesSummaryModal
            :is-open="isSummaryModalOpen"
            @close="isSummaryModalOpen = false"
        />

        <EmailSalesSummaryModal
            :is-open="showEmailModal"
            @close="showEmailModal = false"
        />
    </div>
</template>

<script setup>
import { onMounted, onBeforeUnmount, ref } from "vue";
import { usePaymentStore } from "@/stores/paymentStore";
import { usePagination } from "@/composables/usePagination";
import SalesSummaryModal from "../Components/SalesSummaryModal.vue";
import EmailSalesSummaryModal from "../Components/EmailSalesSummaryModal.vue";
import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import {
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
} from "@/components/ui/table";
import {
    Wallet,
    TrendingUp,
    CalendarRange,
    Search,
    RotateCcw,
    Download,
    Printer,
    Mail,
    Receipt,
    ChevronLeft,
    ChevronRight,
} from "lucide-vue-next";

const paymentStore = usePaymentStore();

// Hook up custom pagination composable
const {
    currentPage,
    lastPage,
    totalItems,
    isLoading,
    visiblePages,
    rangeStart,
    rangeEnd,
    prevPage,
    nextPage,
    goToPage,
} = usePagination(paymentStore, (page) => paymentStore.fetchPayments(page));

const isSummaryModalOpen = ref(false);
const showEmailModal = ref(false);
const isExporting = ref(false);
let searchDebounceId = null;

onMounted(() => {
    paymentStore.fetchSummary();
    paymentStore.fetchPayments(1);
});

onBeforeUnmount(() => {
    if (searchDebounceId !== null) {
        clearTimeout(searchDebounceId);
        searchDebounceId = null;
    }
});

// Formatters
const formatCurrency = (val) => {
    const num = Number.parseFloat(val);
    const safeNum = Number.isFinite(num) ? num : 0;
    return new Intl.NumberFormat("en-PH", {
        style: "currency",
        currency: "PHP",
    }).format(safeNum);
};

const formatStaffName = (payment) => {
    if (!payment) return "System";

    const staff = payment.processed_by || payment.processedBy;
    if (!staff) return "System";

    const fullName = [staff.first_name, staff.last_name]
        .filter(Boolean)
        .join(" ")
        .trim();

    return fullName || staff.name || "System";
};

const formatDate = (dateStr) => {
    if (!dateStr) return "—";
    const normalized =
        typeof dateStr === "string" &&
        /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/.test(dateStr)
            ? dateStr.replace(" ", "T")
            : dateStr;
    const parsed = new Date(normalized);
    if (Number.isNaN(parsed.getTime())) return "—";

    return parsed.toLocaleString("en-US", {
        dateStyle: "medium",
        timeStyle: "short",
    });
};

const formatCategory = (cat) => {
    const map = {
        membership_registration: "Registration",
        membership_renewal: "Renewal",
        walkin_fee: "Walk-In Fee",
    };
    return map[cat] || cat || "—";
};

// Filter & action handlers
const handleFilterChange = () => {
    paymentStore.fetchPayments(1);
};

const handleSearchInput = () => {
    if (searchDebounceId !== null) {
        clearTimeout(searchDebounceId);
    }
    searchDebounceId = setTimeout(() => {
        paymentStore.fetchPayments(1);
    }, 250);
};

const handleResetFilters = () => {
    if (searchDebounceId !== null) {
        clearTimeout(searchDebounceId);
        searchDebounceId = null;
    }
    paymentStore.resetFilters();
    paymentStore.fetchPayments(1);
};

const handleExportCsv = async () => {
    if (
        isExporting.value ||
        typeof paymentStore.exportPayments !== "function"
    ) {
        return;
    }
    isExporting.value = true;
    try {
        await paymentStore.exportPayments();
    } finally {
        isExporting.value = false;
    }
};
</script>
