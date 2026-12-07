<template>
    <div
        v-if="isOpen"
        @click.self="emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 print:p-0 print:bg-white print:static"
    >
        <!-- Modal Container -->
        <div
            class="bg-white border border-zinc-200/90 rounded-2xl shadow-xl w-full max-w-2xl max-h-[90dvh] flex flex-col overflow-hidden text-[#0F1115] print:border-0 print:shadow-none print:rounded-none print:max-w-full print:w-full print:h-auto print:max-h-none print:overflow-visible"
        >
            <!-- Modal Header (Hidden during Print) -->
            <div
                class="px-5 py-4 border-b border-zinc-200/80 flex items-center justify-between gap-3 print:hidden"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-lg bg-zinc-100 text-[#0F1115] flex items-center justify-center shrink-0"
                    >
                        <FileSpreadsheet class="w-4 h-4" />
                    </div>
                    <div>
                        <h2
                            class="text-sm font-bold tracking-tight text-[#0F1115]"
                        >
                            Print Sales Summary
                        </h2>
                        <p class="text-[11px] text-zinc-500">
                            Preview and print period collection totals
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="emit('close')"
                    aria-label="Close sales summary modal"
                    class="p-1.5 rounded-lg text-zinc-400 hover:text-[#0F1115] hover:bg-zinc-100 transition-colors cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Period Selection & Print Controls (Hidden during Print) -->
            <div
                class="px-5 py-3 bg-zinc-50/70 border-b border-zinc-200/80 flex flex-wrap items-center justify-between gap-3 print:hidden"
            >
                <div
                    role="group"
                    aria-label="Report period"
                    class="inline-flex items-center p-1 rounded-lg bg-zinc-100 border border-zinc-200/70"
                >
                    <button
                        v-for="item in periodOptions"
                        :key="item.value"
                        type="button"
                        @click="changePeriod(item.value)"
                        :class="[
                            'px-3 py-1 rounded-md text-xs font-semibold transition-all cursor-pointer',
                            period === item.value
                                ? 'bg-white text-[#0F1115] shadow-2xs ring-1 ring-zinc-200/80'
                                : 'text-zinc-500 hover:text-[#0F1115]',
                        ]"
                    >
                        {{ item.label }}
                    </button>
                </div>

                <Button
                    type="button"
                    size="sm"
                    @click="handlePrint"
                    :disabled="
                        paymentStore.loading || !paymentStore.salesReportData
                    "
                    class="h-8 px-3.5 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 gap-1.5 transition-all cursor-pointer disabled:opacity-50"
                >
                    <Printer class="w-3.5 h-3.5" />
                    <span>Print Report</span>
                </Button>
            </div>

            <!-- Printable Report Content -->
            <div
                id="printable-sales-report"
                class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-5 text-[#0F1115] print:overflow-visible print:p-0"
            >
                <div
                    v-if="paymentStore.loading"
                    class="py-12 text-center text-zinc-400 text-xs font-medium"
                >
                    Generating sales report...
                </div>

                <template v-else-if="paymentStore.salesReportData">
                    <!-- Report Header -->
                    <div class="border-b border-zinc-200 pb-4 text-center">
                        <h1
                            class="text-lg font-extrabold uppercase tracking-wide text-[#0F1115]"
                        >
                            {{ branding.appName }}
                        </h1>
                        <p class="text-xs text-zinc-500 mt-0.5">
                            Financial Collection &amp; Sales Summary Report
                            <span v-if="branding.location">
                                · {{ branding.location }}</span
                            >
                        </p>
                        <div
                            class="mt-3 inline-flex items-center px-3 py-1 rounded-full bg-zinc-100 border border-zinc-200/80 text-[11px] font-semibold text-zinc-700 print:bg-transparent print:border-zinc-300"
                        >
                            Coverage:
                            {{ paymentStore.salesReportData.period_label }}
                        </div>
                    </div>

                    <!-- Key Totals -->
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-zinc-200 bg-zinc-50/70 rounded-xl border border-zinc-200 overflow-hidden print:bg-transparent print:border-zinc-300"
                    >
                        <div class="p-4">
                            <p
                                class="text-[11px] text-zinc-500 uppercase font-semibold tracking-wider"
                            >
                                Total Cash Revenue
                            </p>
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight mt-1"
                            >
                                {{
                                    formatCurrency(
                                        paymentStore.salesReportData
                                            .total_revenue,
                                    )
                                }}
                            </p>
                        </div>

                        <div class="p-4">
                            <p
                                class="text-[11px] text-zinc-500 uppercase font-semibold tracking-wider"
                            >
                                Total Transactions
                            </p>
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight mt-1"
                            >
                                {{
                                    paymentStore.salesReportData
                                        .total_transactions
                                }}
                                <span
                                    class="text-xs font-semibold text-zinc-500"
                                >
                                    receipts
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Revenue Category Breakdown -->
                    <div>
                        <h3
                            class="text-[11px] font-bold uppercase text-zinc-500 tracking-wider mb-2"
                        >
                            Revenue Breakdown by Category
                        </h3>
                        <table
                            class="w-full text-left text-xs border border-zinc-200 border-collapse"
                        >
                            <thead
                                class="bg-zinc-50 border-b border-zinc-200 text-zinc-600 font-semibold"
                            >
                                <tr>
                                    <th
                                        class="py-2 px-3 border-r border-zinc-200"
                                    >
                                        Category
                                    </th>
                                    <th
                                        class="py-2 px-3 border-r border-zinc-200 text-center"
                                    >
                                        Count
                                    </th>
                                    <th class="py-2 px-3 text-right">
                                        Subtotal
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200">
                                <tr
                                    v-for="(item, key) in paymentStore
                                        .salesReportData.category_breakdown"
                                    :key="key"
                                >
                                    <td
                                        class="py-2 px-3 border-r border-zinc-200 font-medium text-[#0F1115]"
                                    >
                                        {{ item.label }}
                                    </td>
                                    <td
                                        class="py-2 px-3 border-r border-zinc-200 text-center tabular-nums text-zinc-700"
                                    >
                                        {{ item.count }}
                                    </td>
                                    <td
                                        class="py-2 px-3 text-right font-bold tabular-nums text-[#0F1115]"
                                    >
                                        {{ formatCurrency(item.total) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Cashier / Staff Collection Breakdown -->
                    <div
                        v-if="
                            paymentStore.salesReportData.cashier_breakdown
                                ?.length > 0
                        "
                    >
                        <h3
                            class="text-[11px] font-bold uppercase text-zinc-500 tracking-wider mb-2"
                        >
                            Staff Collections
                        </h3>
                        <table
                            class="w-full text-left text-xs border border-zinc-200 border-collapse"
                        >
                            <thead
                                class="bg-zinc-50 border-b border-zinc-200 text-zinc-600 font-semibold"
                            >
                                <tr>
                                    <th
                                        class="py-2 px-3 border-r border-zinc-200"
                                    >
                                        Staff / Cashier
                                    </th>
                                    <th
                                        class="py-2 px-3 border-r border-zinc-200 text-center"
                                    >
                                        Receipts Handled
                                    </th>
                                    <th class="py-2 px-3 text-right">
                                        Total Processed
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200">
                                <tr
                                    v-for="(cashier, idx) in paymentStore
                                        .salesReportData.cashier_breakdown"
                                    :key="idx"
                                >
                                    <td
                                        class="py-2 px-3 border-r border-zinc-200 font-medium text-[#0F1115]"
                                    >
                                        {{ cashier.staff_name }}
                                    </td>
                                    <td
                                        class="py-2 px-3 border-r border-zinc-200 text-center tabular-nums text-zinc-700"
                                    >
                                        {{ cashier.count }}
                                    </td>
                                    <td
                                        class="py-2 px-3 text-right font-bold tabular-nums text-[#0F1115]"
                                    >
                                        {{ formatCurrency(cashier.total) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Sign-off Block for Print Filing -->
                    <div
                        class="pt-6 print:pt-8 flex flex-col sm:flex-row sm:items-end justify-between gap-8 text-xs text-zinc-600 border-t border-zinc-200 print:flex-row print:items-end print:justify-between print:mt-10"
                    >
                        <!-- Prepared By (Anchored Left) -->
                        <div class="w-full sm:w-52 print:w-52">
                            <p class="font-semibold text-zinc-700 text-left">
                                Prepared By:
                            </p>
                            <div class="mt-9 text-center">
                                <p class="font-bold text-[#0F1115] pb-1">
                                    {{ formattedStaffName }}
                                </p>
                                <div
                                    class="border-b border-zinc-400 w-full"
                                ></div>
                                <p class="text-[9px] text-zinc-400 mt-1">
                                    Cashier / Staff Signature Over Printed Name
                                </p>
                            </div>
                        </div>

                        <!-- Verified By (Pushed All the Way Right) -->
                        <div
                            class="w-full sm:w-52 print:w-52 sm:ml-auto print:ml-auto"
                        >
                            <p class="font-semibold text-zinc-700 text-left">
                                Verified By:
                            </p>
                            <div class="mt-9 text-center">
                                <p class="font-bold text-[#0F1115] pb-1">
                                    {{ gymManagerName }}
                                </p>
                                <div
                                    class="border-b border-zinc-400 w-full"
                                ></div>
                                <p class="text-[9px] text-zinc-400 mt-1">
                                    Gym Manager Signature Over Printed Name
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Report Metadata (Centered with Bottom Print Margin) -->
                    <div
                        class="pt-4 pb-2 print:pt-6 print:pb-8 text-center flex flex-col items-center justify-center gap-0.5 text-[10px] text-zinc-400 tabular-nums"
                    >
                        <p>
                            Report generated on
                            {{ paymentStore.salesReportData.generated_at }}
                        </p>
                        <p class="font-medium text-zinc-500">
                            {{ branding.appName }}
                        </p>
                    </div>

                    <!-- Report Metadata
                    <div class="text-[10px] text-zinc-400 text-center pt-1">
                        Report generated on
                        {{ paymentStore.salesReportData.generated_at }}
                    </div> -->
                </template>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, computed, onBeforeUnmount } from "vue";
import { usePaymentStore } from "@/stores/paymentStore";
import { useAuthStore } from "@/stores/auth";
import { Button } from "@/components/ui/button";
import { FileSpreadsheet, Printer, X } from "lucide-vue-next";
import { branding } from "@/config/branding";

const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true,
    },
});

const emit = defineEmits(["close"]);

const paymentStore = usePaymentStore();
const authStore = useAuthStore();

const periodOptions = [
    { value: "today", label: "Today" },
    { value: "weekly", label: "This Week" },
    { value: "monthly", label: "This Month" },
];

const period = ref("today");
const gymManagerName = computed(() => branding.managerName);

const formatCurrency = (value) => {
    const num = Number(value);
    const safeNum = Number.isFinite(num) ? num : 0;
    return safeNum.toLocaleString("en-PH", {
        style: "currency",
        currency: "PHP",
    });
};

const formattedStaffName = computed(() => {
    const user = authStore.user;
    const fullName = [user?.first_name, user?.last_name]
        .filter(Boolean)
        .join(" ")
        .trim();
    return fullName || user?.name || "Authorized Staff";
});

const changePeriod = (newPeriod) => {
    if (period.value === newPeriod && paymentStore.salesReportData) return;
    period.value = newPeriod;
    paymentStore.fetchSalesSummary(period.value);
};

const handlePrint = () => {
    const previousTitle = document.title;
    document.title = branding.appName;
    window.print();
    document.title = previousTitle;
};

const handleKeydown = (event) => {
    if (event.key === "Escape" && props.isOpen) {
        emit("close");
    }
};

watch(
    () => props.isOpen,
    (newVal) => {
        if (newVal) {
            window.addEventListener("keydown", handleKeydown);
            paymentStore.fetchSalesSummary(period.value);
        } else {
            window.removeEventListener("keydown", handleKeydown);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    window.removeEventListener("keydown", handleKeydown);
});
</script>

<style>
@media print {
    @page {
        size: portrait;
        margin: 0;
    }

    body * {
        visibility: hidden;
    }

    #printable-sales-report,
    #printable-sales-report * {
        visibility: visible;
    }

    #printable-sales-report {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 12mm;
        background: #ffffff;
        color: #0f1115;
        box-sizing: border-box;
    }
}
</style>
