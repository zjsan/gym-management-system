<template>
    <AlertDialog :open="isOpen" @update:open="handleClose">
        <AlertDialogContent
            v-if="member"
            class="w-[calc(100vw-1.5rem)] sm:w-full sm:max-w-[480px] max-h-[90dvh] flex flex-col bg-white border border-[#D9DEDF] rounded-2xl p-0 gap-0 shadow-xl overflow-hidden text-[#252A2D]"
        >
            <AlertDialogHeader class="sr-only">
                <AlertDialogTitle>
                    {{ displayName }} — Member Verification
                </AlertDialogTitle>
                <AlertDialogDescription>
                    Verify member identity and active pass standing before
                    confirming check-in.
                </AlertDialogDescription>
            </AlertDialogHeader>

            <!-- Profile Hero -->
            <div
                class="relative h-[132px] sm:h-[156px] shrink-0 bg-[#F5F5F4] border-b border-[#D9DEDF]/70"
            >
                <!-- Membership Number (Top Left) -->
                <span
                    class="absolute left-4 sm:left-5 top-4 inline-flex items-center px-2 py-1 rounded-md bg-white/95 border border-[#D9DEDF] font-mono text-[10px] font-medium text-[#697078] tabular-nums"
                >
                    {{ member.membership_no }}
                </span>

                <!-- Entry Method Pill (Top Right) -->
                <span
                    v-if="entryMethod"
                    class="absolute right-4 sm:right-5 top-4 inline-flex items-center px-2 py-1 rounded-md bg-white/95 border border-[#D9DEDF] font-mono text-[10px] font-medium text-[#697078] capitalize"
                >
                    {{ entryMethod.replace("_", " ") }}
                </span>

                <!-- Larger Centered Overlapping Portrait -->
                <div
                    class="absolute left-1/2 top-7 sm:top-8 -translate-x-1/2 w-36 h-36 sm:w-44 sm:h-44 rounded-xl bg-[#EAE8E5] border-2 border-white overflow-hidden shadow-sm"
                >
                    <img
                        v-if="member.photo_url && !imageFailed"
                        :src="member.photo_url"
                        :alt="displayName"
                        @error="imageFailed = true"
                        class="w-full h-full object-cover object-center"
                    />

                    <div
                        v-else
                        class="w-full h-full flex flex-col items-center justify-center text-[#879198] gap-1.5"
                    >
                        <User class="w-10 h-10 sm:w-12 sm:h-12 stroke-[1.25]" />
                        <span class="text-[11px] font-medium"> No Photo </span>
                    </div>
                </div>
            </div>

            <!-- Verification Content -->
            <div
                class="flex-1 min-h-0 overflow-y-auto px-5 sm:px-6 pt-14 sm:pt-16 pb-5"
            >
                <!-- Member Identity -->
                <div class="text-center space-y-1.5">
                    <h2
                        class="text-[20px] font-semibold tracking-[-0.4px] leading-tight text-[#252A2D] break-words"
                    >
                        {{ displayName }}
                    </h2>

                    <div
                        class="flex items-center justify-center flex-wrap gap-x-2 gap-y-1"
                    >
                        <p
                            v-if="member.gender || member.age"
                            class="text-[12px] text-[#697078] capitalize"
                        >
                            {{ member.gender || "Member" }}
                            <span v-if="member.age">
                                · {{ member.age }} yrs</span
                            >
                        </p>

                        <!-- Membership Status Pill -->
                        <span
                            :class="[
                                'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium border',
                                member.is_active
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                                    : 'bg-red-50 text-red-600 border-red-200/80',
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
                            {{
                                member.is_active
                                    ? "Active Pass"
                                    : "Expired Pass"
                            }}
                        </span>
                    </div>
                </div>

                <!-- Membership Dates (2-Column Divided Grid) -->
                <div
                    class="mt-4 grid grid-cols-2 divide-x divide-[#D9DEDF] rounded-lg border border-[#D9DEDF] bg-[#F5F5F4]/50 overflow-hidden"
                >
                    <!-- Membership Started -->
                    <div class="min-w-0 px-3.5 py-3">
                        <p class="text-[10px] text-[#697078] font-medium mb-1">
                            Membership Started
                        </p>
                        <p
                            class="text-xs font-semibold text-[#252A2D] tabular-nums"
                        >
                            {{ member.membership_start || "—" }}
                        </p>
                    </div>

                    <!-- Membership Expires -->
                    <div class="min-w-0 px-3.5 py-3">
                        <p class="text-[10px] text-[#697078] font-medium mb-1">
                            Membership Expires
                        </p>
                        <p
                            :class="[
                                'text-xs font-semibold tabular-nums',
                                !member.is_active
                                    ? 'text-red-600'
                                    : 'text-[#252A2D]',
                            ]"
                        >
                            {{ member.membership_end || "—" }}
                        </p>
                    </div>
                </div>

                <!-- Clean SaaS Expired Notice -->
                <div
                    v-if="!member.is_active"
                    class="mt-3.5 flex items-start gap-3 p-3.5 rounded-xl bg-[#F5F5F4]/80 border border-[#D9DEDF]"
                >
                    <div
                        class="w-7 h-7 rounded-lg bg-white border border-[#D9DEDF] text-[#252A2D] flex items-center justify-center shrink-0 shadow-2xs"
                    >
                        <ShieldAlert class="w-3.5 h-3.5 text-[#697078]" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"
                            />
                            <p
                                class="text-xs font-semibold tracking-tight text-[#252A2D]"
                            >
                                Membership expired
                            </p>
                        </div>
                        <p
                            class="text-[11px] text-[#697078] leading-relaxed mt-1"
                        >
                            Check-in is disabled. Renew this member&apos;s plan
                            or record a walk-in guest entry for floor access.
                        </p>
                    </div>
                </div>

                <!-- API / Store Error Message -->
                <div
                    v-if="attendanceStore.errorMessage"
                    role="alert"
                    class="mt-3.5 flex items-center gap-2 px-3.5 py-2.5 rounded-lg bg-red-50/70 border border-red-200/80 text-red-700 text-xs"
                >
                    <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
                    <span class="font-medium">{{
                        attendanceStore.errorMessage
                    }}</span>
                </div>
            </div>

            <!-- Anchored Footer -->
            <AlertDialogFooter
                class="px-5 sm:px-6 py-3.5 bg-[#F5F5F4]/60 border-t border-[#D9DEDF] flex-row items-center justify-end gap-2"
            >
                <AlertDialogCancel
                    type="button"
                    :disabled="attendanceStore.isLoading"
                    @click="handleClose"
                    class="mt-0 h-9 px-3.5 rounded-lg bg-white hover:bg-[#F5F5F4] border border-[#D9DEDF] text-[#252A2D] text-xs font-medium shadow-none transition-colors cursor-pointer"
                >
                    Cancel
                </AlertDialogCancel>

                <AlertDialogAction
                    type="button"
                    @click.prevent="handleConfirmCheckIn"
                    :disabled="!member.is_active || attendanceStore.isLoading"
                    :class="[
                        'h-9 px-4 rounded-lg text-xs font-semibold shadow-none transition-colors',
                        !member.is_active
                            ? 'bg-[#EAE8E5] text-[#879198] border border-[#D9DEDF] cursor-not-allowed hover:bg-[#EAE8E5]'
                            : 'bg-[#252A2D] hover:bg-[#181B1D] text-white cursor-pointer',
                    ]"
                >
                    <CheckCircle2
                        v-if="!attendanceStore.isLoading && member.is_active"
                        class="w-3.5 h-3.5 mr-1.5"
                    />
                    <span>
                        {{
                            attendanceStore.isLoading
                                ? "Confirming..."
                                : "Confirm Check-In"
                        }}
                    </span>
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useAttendanceStore } from "@/stores/attendance";
import {
    AlertDialog,
    AlertDialogContent,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogCancel,
    AlertDialogAction,
} from "@/components/ui/alert-dialog";
import { AlertCircle, CheckCircle2, ShieldAlert, User } from "lucide-vue-next";

const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },
    member: {
        type: Object,
        default: null,
    },
    entryMethod: {
        type: String,
        default: "manual_member",
    },
});

const emit = defineEmits(["update:open"]);

const attendanceStore = useAttendanceStore();

const imageFailed = ref(false);

// Computed property for double-binding open state with parent
const isOpen = computed({
    get: () => props.open,
    set: (val) => emit("update:open", val),
});

//watcher to reset imageFailed when member changes
watch(
    () => props.member,
    (newMember) => {
        imageFailed.value = false;
        if (newMember && typeof attendanceStore.clearStatus === "function") {
            attendanceStore.clearStatus();
        }
    },
);

const displayName = computed(() => {
    if (!props.member) return "";
    if (props.member.full_name) return props.member.full_name;
    return [props.member.first_name, props.member.last_name]
        .filter(Boolean)
        .join(" ");
});

const handleClose = () => {
    isOpen.value = false;
    setTimeout(() => {
        attendanceStore.clearLookup();
    }, 200);
};

const handleConfirmCheckIn = async () => {
    const currentMember = props.member;

    if (!currentMember) {
        console.warn("Verification modal triggered with missing member data.");
        return;
    }

    // Force it to use membership_no explicitly if available
    const membershipNo = currentMember.membership_no || currentMember.id;

    console.log("Submitting membership_no:", membershipNo); // Debug log

    try {
        const res = await attendanceStore.submitCheckIn({
            membership_no: membershipNo, // Explicitly match backend validation field
            entry_method: props.entryMethod, //attach the prop value
        });

        if (res?.success) {
            isOpen.value = false;
            setTimeout(() => {
                attendanceStore.clearLookup();
                attendanceStore.fetchLiveFeed();
            }, 200);
        }
    } catch (error) {
        console.error("Check-in submission error:", error);
    }
};
</script>
