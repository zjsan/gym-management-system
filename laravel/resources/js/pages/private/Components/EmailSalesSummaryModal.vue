<template>
    <div
        v-if="isOpen"
        @click.self="handleClose"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
    >
        <!-- Modal Container -->
        <div
            class="bg-white border border-zinc-200/90 rounded-2xl shadow-xl w-full max-w-lg max-h-[90dvh] flex flex-col overflow-hidden text-[#0F1115]"
        >
            <!-- Modal Header -->
            <div
                class="px-5 py-4 border-b border-zinc-200/80 flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-lg bg-zinc-100 text-[#0F1115] flex items-center justify-center shrink-0"
                    >
                        <Mail class="w-4 h-4" />
                    </div>
                    <div>
                        <h2
                            class="text-sm font-bold tracking-tight text-[#0F1115]"
                        >
                            Email Sales Summary
                        </h2>
                        <p class="text-[11px] text-zinc-500">
                            Send compiled period revenue breakdown via email
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="handleClose"
                    :disabled="paymentStore.loading"
                    aria-label="Close email sales summary modal"
                    class="p-1.5 rounded-lg text-zinc-400 hover:text-[#0F1115] hover:bg-zinc-100 transition-colors cursor-pointer disabled:opacity-40"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Period Selection Bar -->
            <div
                class="px-5 py-3 bg-zinc-50/70 border-b border-zinc-200/80 flex flex-wrap items-center justify-between gap-2.5"
            >
                <span
                    class="text-[11px] font-semibold text-zinc-500 uppercase tracking-wider"
                >
                    Report Period
                </span>

                <div
                    role="group"
                    aria-label="Report period"
                    class="inline-flex items-center p-1 rounded-lg bg-zinc-100 border border-zinc-200/70"
                >
                    <button
                        v-for="item in periodOptions"
                        :key="item.value"
                        type="button"
                        @click="period = item.value"
                        :disabled="paymentStore.loading"
                        :class="[
                            'px-3 py-1 rounded-md text-xs font-semibold transition-all cursor-pointer disabled:opacity-50',
                            period === item.value
                                ? 'bg-white text-[#0F1115] shadow-2xs ring-1 ring-zinc-200/80'
                                : 'text-zinc-500 hover:text-[#0F1115]',
                        ]"
                    >
                        {{ item.label }}
                    </button>
                </div>
            </div>

            <!-- Form Body -->
            <form
                @submit.prevent="sendEmailSummary"
                class="flex-1 min-h-0 overflow-y-auto flex flex-col"
            >
                <div class="p-5 space-y-4">
                    <!-- Recipient Emails Input List -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label
                                class="block text-[11px] font-semibold uppercase tracking-wider text-zinc-500"
                            >
                                Recipient Email Address(es)
                            </label>
                            <span
                                class="text-[11px] font-mono text-zinc-400 tabular-nums"
                            >
                                {{ recipientEmails.length }}
                                {{
                                    recipientEmails.length === 1
                                        ? "recipient"
                                        : "recipients"
                                }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            <div
                                v-for="(email, index) in recipientEmails"
                                :key="index"
                                class="flex items-center gap-2"
                            >
                                <Input
                                    v-model="recipientEmails[index]"
                                    type="email"
                                    placeholder="owner@gym.com"
                                    :disabled="paymentStore.loading"
                                    class="h-9 bg-zinc-50/50 focus:bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                                />

                                <button
                                    v-if="recipientEmails.length > 1"
                                    type="button"
                                    @click="removeEmailField(index)"
                                    :disabled="paymentStore.loading"
                                    aria-label="Remove recipient"
                                    class="h-9 w-9 rounded-lg border border-zinc-200/90 bg-white hover:bg-red-50 hover:border-red-200 text-zinc-400 hover:text-red-600 flex items-center justify-center transition-colors shrink-0 cursor-pointer disabled:opacity-40"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="addEmailField"
                            :disabled="paymentStore.loading"
                            class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-zinc-600 hover:text-[#0F1115] transition-colors cursor-pointer disabled:opacity-40"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            <span>Add another recipient</span>
                        </button>
                    </div>

                    <!-- Dispatch Summary Callout -->
                    <div
                        class="flex items-start gap-2.5 p-3.5 rounded-xl bg-zinc-50/80 border border-zinc-200/80 text-xs text-zinc-600"
                    >
                        <Info class="w-4 h-4 text-zinc-500 shrink-0 mt-0.5" />
                        <div class="leading-relaxed">
                            <p class="font-semibold text-[#0F1115]">
                                Included in this report
                            </p>
                            <p class="text-[11px] text-zinc-500 mt-0.5">
                                Compiled cash revenue, transaction count, and
                                category breakdowns for
                                <span class="font-semibold text-[#0F1115]">{{
                                    selectedPeriodPhrase
                                }}</span>
                                will be formatted and sent to the inbox(es)
                                above.
                            </p>
                        </div>
                    </div>

                    <!-- Feedback Banners -->
                    <div
                        v-if="successMessage"
                        class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs"
                    >
                        <CheckCircle2
                            class="w-4 h-4 text-emerald-600 shrink-0"
                        />
                        <span class="font-medium">{{ successMessage }}</span>
                    </div>

                    <div
                        v-if="errorMessage"
                        role="alert"
                        class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg bg-red-50/80 border border-red-200 text-red-800 text-xs"
                    >
                        <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
                        <span class="font-medium">{{ errorMessage }}</span>
                    </div>
                </div>

                <!-- Anchored Footer -->
                <div
                    class="px-5 py-3.5 bg-zinc-50/70 border-t border-zinc-200/80 flex items-center justify-end gap-2 mt-auto"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="handleClose"
                        :disabled="paymentStore.loading"
                        class="h-9 px-3.5 rounded-lg border-zinc-200/90 bg-white hover:bg-zinc-50 text-xs font-semibold text-zinc-700 cursor-pointer"
                    >
                        Cancel
                    </Button>

                    <Button
                        type="submit"
                        size="sm"
                        :disabled="paymentStore.loading"
                        class="h-9 px-4 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 gap-1.5 transition-all cursor-pointer disabled:opacity-50"
                    >
                        <Loader2
                            v-if="paymentStore.loading"
                            class="w-3.5 h-3.5 animate-spin"
                        />
                        <Send v-else class="w-3.5 h-3.5" />
                        <span>{{
                            paymentStore.loading ? "Sending..." : "Send Report"
                        }}</span>
                    </Button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onBeforeUnmount } from "vue";
import { usePaymentStore } from "@/stores/paymentStore";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import {
    Mail,
    Plus,
    Trash2,
    Send,
    Loader2,
    Info,
    CheckCircle2,
    AlertCircle,
    X,
} from "lucide-vue-next";

const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true,
    },
});

const emit = defineEmits(["close"]);

const paymentStore = usePaymentStore();

const periodOptions = [
    { value: "today", label: "Today", phrase: "today" },
    { value: "weekly", label: "This Week", phrase: "this week" },
    { value: "monthly", label: "This Month", phrase: "this month" },
];

const period = ref("today");
const recipientEmails = ref([""]);
const successMessage = ref("");
const errorMessage = ref("");
let closeTimeoutId = null;

const selectedPeriodPhrase = computed(() => {
    return (
        periodOptions.find((item) => item.value === period.value)?.phrase ||
        "today"
    );
});

const clearCloseTimer = () => {
    if (closeTimeoutId !== null) {
        clearTimeout(closeTimeoutId);
        closeTimeoutId = null;
    }
};

const handleClose = () => {
    if (paymentStore.loading) return;
    clearCloseTimer();
    emit("close");
};

const handleKeydown = (event) => {
    if (event.key === "Escape" && props.isOpen) {
        handleClose();
    }
};

watch(
    () => props.isOpen,
    (newVal) => {
        clearCloseTimer();
        if (newVal) {
            successMessage.value = "";
            errorMessage.value = "";
            window.addEventListener("keydown", handleKeydown);
        } else {
            window.removeEventListener("keydown", handleKeydown);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearCloseTimer();
    window.removeEventListener("keydown", handleKeydown);
});

const addEmailField = () => {
    recipientEmails.value.push("");
};

const removeEmailField = (index) => {
    if (recipientEmails.value.length <= 1) return;
    recipientEmails.value.splice(index, 1);
};

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const getValidatedEmails = () => {
    const trimmed = recipientEmails.value
        .map((email) => email.trim())
        .filter(Boolean);

    if (trimmed.length === 0) {
        return {
            valid: false,
            error: "Please enter at least one recipient email address.",
        };
    }

    const invalidEmail = trimmed.find((email) => !EMAIL_PATTERN.test(email));
    if (invalidEmail) {
        return {
            valid: false,
            error: `Invalid email address: "${invalidEmail}".`,
        };
    }

    return {
        valid: true,
        emails: [...new Set(trimmed)],
    };
};

const sendEmailSummary = async () => {
    if (paymentStore.loading) return;

    clearCloseTimer();
    successMessage.value = "";
    errorMessage.value = "";

    const validation = getValidatedEmails();
    if (!validation.valid) {
        errorMessage.value = validation.error;
        return;
    }

    const result = await paymentStore.emailSalesSummary({
        emails: validation.emails,
        period: period.value,
    });

    if (result?.success) {
        successMessage.value =
            result.message || "Sales summary report sent successfully.";
        closeTimeoutId = setTimeout(() => {
            closeTimeoutId = null;
            emit("close");
        }, 1500);
    } else {
        errorMessage.value =
            result?.message || "Failed to send sales summary report.";
    }
};
</script>
