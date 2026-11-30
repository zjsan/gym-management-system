<template>
    <!-- Member QR Dialog -->
    <Dialog
        :open="modelValue"
        @update:open="(val) => emit('update:modelValue', val)"
    >
        <DialogContent
            class="w-[calc(100vw-2rem)] sm:max-w-[620px] max-h-[90dvh] overflow-y-auto bg-white border border-[#D9DEDF] rounded-2xl p-0 shadow-xl text-[#252A2D]"
        >
            <!-- Header -->
            <DialogHeader class="px-6 pt-6 pb-4">
                <DialogTitle class="text-[17px] font-semibold tracking-tight">
                    Member QR Code
                </DialogTitle>

                <DialogDescription class="text-xs">
                    View and manage this member's identification QR code.
                </DialogDescription>
            </DialogHeader>

            <!-- Member Identity -->
            <div
                v-if="member"
                class="px-6 py-4 border-y border-[#D9DEDF]/70 bg-[#F5F5F4]/40"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="w-12 h-12 shrink-0 rounded-xl overflow-hidden bg-[#EAE8E5] border border-[#D9DEDF] flex items-center justify-center"
                    >
                        <img
                            v-if="member.photo_url && !imageFailed"
                            :src="member.photo_url"
                            :alt="`${member.first_name} ${member.last_name}`"
                            @error="imageFailed = true"
                            class="w-full h-full object-cover"
                        />

                        <UserRound
                            v-else
                            class="w-6 h-6 text-[#879198] stroke-[1.5]"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3
                            class="text-[14px] font-semibold text-[#252A2D] truncate"
                        >
                            {{ member.first_name }} {{ member.last_name }}
                        </h3>

                        <p
                            class="mt-0.5 text-[11px] font-mono text-[#697078] tabular-nums"
                        >
                            {{ member.membership_no }}
                        </p>
                    </div>

                    <span
                        :class="[
                            'inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-[10px] font-medium border shrink-0',
                            member.is_active
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-100'
                                : 'bg-red-50 text-red-600 border-red-100',
                        ]"
                    >
                        <span
                            :class="[
                                'w-1.5 h-1.5 rounded-full',
                                member.is_active
                                    ? 'bg-emerald-600'
                                    : 'bg-red-500',
                            ]"
                        />

                        {{ member.is_active ? "Active" : "Expired" }}
                    </span>
                </div>
            </div>

            <!-- Main Content -->
            <div class="p-5 sm:p-6 flex flex-col sm:flex-row gap-4">
                <!-- QR Code Section -->
                <div class="flex-1 min-w-0">
                    <div
                        class="h-full rounded-xl border border-[#D9DEDF] bg-[#F5F5F4]/50 p-4 flex flex-col items-center justify-center"
                    >
                        <p
                            class="text-[10px] font-semibold text-[#697078] uppercase tracking-[0.15em] mb-4"
                        >
                            Member Identification QR
                        </p>

                        <!-- Loading -->
                        <div
                            v-if="isLoading"
                            class="w-[190px] h-[190px] flex flex-col items-center justify-center gap-3 text-[#879198]"
                        >
                            <RefreshCw
                                class="w-6 h-6 animate-spin text-[#697078]"
                            />

                            <p class="text-xs font-medium">
                                Generating QR code...
                            </p>
                        </div>

                        <!-- QR Display -->
                        <template v-else-if="qrData?.qr_code">
                            <div
                                id="printable-qr-badge"
                                class="w-[190px] h-[190px] bg-white rounded-xl border border-[#EAEAEA] shadow-sm p-3 flex items-center justify-center"
                            >
                                <div
                                    v-html="qrData.qr_code"
                                    class="w-full h-full flex items-center justify-center [&_svg]:w-full [&_svg]:h-full [&_svg]:block"
                                />
                            </div>

                            <p
                                class="mt-4 text-[10px] font-medium text-[#879198] text-center"
                            >
                                Scan using the gym verification scanner
                            </p>
                        </template>

                        <!-- Missing QR -->
                        <div
                            v-else
                            class="w-[190px] h-[190px] flex flex-col items-center justify-center gap-3 text-[#879198]"
                        >
                            <div
                                class="w-14 h-14 rounded-xl bg-white border border-[#D9DEDF] flex items-center justify-center"
                            >
                                <QrCodeIcon class="w-7 h-7 opacity-50" />
                            </div>

                            <div class="text-center space-y-1">
                                <p class="text-xs font-semibold text-[#697078]">
                                    QR Code Unavailable
                                </p>

                                <p
                                    class="text-[10px] max-w-[170px] leading-relaxed"
                                >
                                    The member QR code could not be loaded.
                                    Please try again.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Membership Details and Actions -->
                <div class="w-full sm:w-[220px] shrink-0 flex flex-col gap-4">
                    <!-- Membership Number -->
                    <div
                        class="flex items-center justify-between gap-3 rounded-lg border border-[#D9DEDF] bg-white px-3.5 py-3"
                    >
                        <div class="min-w-0">
                            <p class="text-[10px] font-medium text-[#879198]">
                                Membership Number
                            </p>

                            <p
                                class="mt-1 text-[12px] font-semibold font-mono text-[#252A2D] tracking-wide tabular-nums truncate"
                            >
                                {{ member?.membership_no || "—" }}
                            </p>
                        </div>

                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="copyMemberId"
                            :disabled="!member?.membership_no"
                            class="h-8 px-2.5 shrink-0 gap-1.5 text-[11px] text-[#697078] hover:text-[#252A2D]"
                        >
                            <Check
                                v-if="copiedId"
                                class="w-3.5 h-3.5 text-emerald-600"
                            />

                            <Copy v-else class="w-3.5 h-3.5" />

                            {{ copiedId ? "Copied" : "Copy" }}
                        </Button>
                    </div>

                    <!-- Staff Actions -->
                    <div class="flex flex-col gap-2.5 mt-auto">
                        <Button
                            type="button"
                            @click="emit('print')"
                            :disabled="!qrData?.qr_code || isLoading"
                            class="w-full h-10 rounded-lg bg-[#252A2D] hover:bg-[#3A4145] text-white text-xs font-semibold shadow-none gap-2 cursor-pointer"
                        >
                            <Printer class="w-4 h-4" />
                            Print QR Code
                        </Button>

                        <div class="grid grid-cols-2 sm:grid-cols-1 gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                @click="emit('email')"
                                :disabled="
                                    !qrData?.qr_code || isLoading || isEmailing
                                "
                                class="h-9 rounded-lg border-[#D9DEDF] bg-white hover:bg-[#F5F5F4] text-[#252A2D] text-[11px] font-medium shadow-none gap-2 cursor-pointer"
                            >
                                <Mail class="w-3.5 h-3.5" />

                                {{ isEmailing ? "Sending..." : "Email QR" }}
                            </Button>

                            <Button
                                type="button"
                                variant="outline"
                                @click="confirmRegenerateOpen = true"
                                :disabled="isLoading"
                                class="h-9 rounded-lg border-[#D9DEDF] bg-white hover:bg-red-50 hover:text-red-600 hover:border-red-100 text-[#697078] text-[11px] font-medium shadow-none gap-2 cursor-pointer"
                            >
                                <RefreshCw class="w-3.5 h-3.5" />
                                Regenerate
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <!-- Regenerate Confirmation -->
    <AlertDialog v-model:open="confirmRegenerateOpen">
        <AlertDialogContent class="max-w-[360px] rounded-2xl">
            <AlertDialogHeader>
                <div
                    class="w-10 h-10 rounded-xl bg-red-50 flex items-center justify-center mb-2"
                >
                    <RefreshCw class="w-5 h-5 text-red-600" />
                </div>

                <AlertDialogTitle class="text-base">
                    Regenerate QR Token?
                </AlertDialogTitle>

                <AlertDialogDescription class="text-xs leading-relaxed">
                    Are you sure you want to generate a new QR token for
                    {{ member?.first_name }} {{ member?.last_name }}? Depending
                    on your token implementation, the previous QR code may
                    become invalid.
                </AlertDialogDescription>
            </AlertDialogHeader>

            <AlertDialogFooter>
                <AlertDialogCancel class="rounded-lg text-xs">
                    Cancel
                </AlertDialogCancel>

                <AlertDialogAction
                    @click="handleRegenerate"
                    class="rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs"
                >
                    Regenerate Token
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from "vue";

import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from "@/components/ui/dialog";

import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog";

import { Button } from "@/components/ui/button";

import {
    Printer,
    Mail,
    RefreshCw,
    QrCode as QrCodeIcon,
    UserRound,
    Copy,
    Check,
} from "lucide-vue-next";

// Props
const props = defineProps({
    modelValue: {
        type: Boolean,
        required: true,
    },
    member: {
        type: Object,
        default: null,
    },
    qrData: {
        type: Object,
        default: null,
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
    isEmailing: {
        type: Boolean,
        default: false,
    },
});

// Events
const emit = defineEmits(["update:modelValue", "print", "email", "regenerate"]);

// Local UI State
const imageFailed = ref(false);
const copiedId = ref(false);
const confirmRegenerateOpen = ref(false);

let copyTimeout = null;

// Copy Membership Number
async function copyMemberId() {
    const membershipNo = props.member?.membership_no;

    if (!membershipNo) return;

    try {
        await navigator.clipboard.writeText(String(membershipNo));

        copiedId.value = true;

        if (copyTimeout) {
            clearTimeout(copyTimeout);
        }

        copyTimeout = setTimeout(() => {
            copiedId.value = false;
            copyTimeout = null;
        }, 2000);
    } catch (error) {
        console.error("Failed to copy membership number:", error);
    }
}

// Regenerate QR Token
function handleRegenerate() {
    confirmRegenerateOpen.value = false;
    emit("regenerate");
}

// Reset image state when member or photo changes
watch(
    () => [props.member?.id, props.member?.photo_url],
    () => {
        imageFailed.value = false;
    },
);

// Reset copied state when member changes
watch(
    () => props.member?.id,
    () => {
        copiedId.value = false;
    },
);

// Cleanup
onBeforeUnmount(() => {
    if (copyTimeout) {
        clearTimeout(copyTimeout);
    }
});
</script>
