<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent
            v-if="member"
            class="w-[calc(100vw-1.5rem)] sm:w-full sm:max-w-[620px] max-h-[90dvh] flex flex-col bg-white border border-[#D9DEDF] rounded-2xl p-0 shadow-xl overflow-hidden text-[#252A2D]"
        >
            <DialogHeader class="sr-only">
                <DialogTitle>
                    {{ member.first_name }} {{ member.last_name }} — Member
                    Profile
                </DialogTitle>
                <DialogDescription>
                    Member profile, membership details, and contact information.
                </DialogDescription>
            </DialogHeader>

            <!-- Profile Hero -->
            <div
                class="relative h-[120px] sm:h-[184px] shrink-0 bg-[#F5F5F4] border-b border-[#D9DEDF]/70"
            >
                <!-- Membership Number -->
                <span
                    class="absolute left-3.5 sm:left-6 top-3.5 sm:top-5 inline-flex items-center px-2 py-1 rounded-md bg-white/90 border border-[#D9DEDF] font-mono text-[10px] font-medium text-[#697078] tabular-nums"
                >
                    {{ member.membership_no }}
                </span>

                <!-- Centered Overlapping Portrait -->
                <div
                    class="absolute left-1/2 top-6 sm:top-8 -translate-x-1/2 w-[96px] h-[96px] sm:w-[184px] sm:h-[184px] rounded-xl bg-[#EAE8E5] border border-white overflow-hidden shadow-sm"
                >
                    <img
                        v-if="member.photo_url && !imageFailed"
                        :src="member.photo_url"
                        :alt="`${member.first_name} ${member.last_name}`"
                        @error="imageFailed = true"
                        class="w-full h-full object-cover object-center"
                    />

                    <div
                        v-else
                        class="w-full h-full flex flex-col items-center justify-center text-[#879198] gap-2"
                    >
                        <User class="w-8 h-8 sm:w-12 sm:h-12 stroke-[1.25]" />
                        <span class="text-[10px] sm:text-xs font-medium">
                            No Photo
                        </span>
                    </div>
                </div>
            </div>

            <!-- Profile Content -->
            <div
                ref="scrollContainerRef"
                class="flex-1 min-h-0 overflow-y-auto px-5 sm:px-7 pt-6 sm:pt-[52px] pb-6 sm:pb-7"
            >
                <!-- Member Identity -->
                <div class="space-y-1">
                    <h2
                        class="text-[20px] font-semibold tracking-[-0.4px] leading-tight text-[#252A2D] break-words"
                    >
                        {{ member.first_name }} {{ member.last_name }}
                    </h2>

                    <div class="flex items-center flex-wrap gap-x-2 gap-y-1">
                        <p class="text-[13px] text-[#697078] capitalize">
                            {{ member.gender || "Member" }}

                            <span v-if="member.age">
                                · {{ member.age }} yrs
                            </span>

                            <span v-if="member.date_of_birth">
                                · {{ formatBirthdate(member.date_of_birth) }}
                            </span>
                        </p>

                        <!-- Membership Status -->
                        <span
                            :class="[
                                'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium border',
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

                <!-- Primary Actions -->
                <div class="mt-4 sm:mt-5 flex items-center gap-2">
                    <!-- Renew Membership -->
                    <Button
                        type="button"
                        :disabled="isRenewDisabled"
                        @click="emit('renew', member.id)"
                        class="flex-1 h-9 rounded-lg bg-white hover:bg-[#F5F5F4] border border-[#D9DEDF] text-[#252A2D] text-[12px] font-medium shadow-none gap-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <RefreshCw
                            :class="[
                                'w-3.5 h-3.5',
                                loading ? 'animate-spin' : '',
                            ]"
                        />

                        {{ renewButtonLabel }}
                    </Button>

                    <!-- Actions Dropdown -->
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                class="h-9 px-3.5 rounded-lg bg-white hover:bg-[#F5F5F4] border border-[#D9DEDF] text-[#252A2D] text-[12px] font-medium shadow-none gap-2 cursor-pointer"
                            >
                                Actions

                                <ChevronDown
                                    class="w-3.5 h-3.5 text-[#879198]"
                                />
                            </Button>
                        </DropdownMenuTrigger>

                        <DropdownMenuContent
                            align="end"
                            :side-offset="8"
                            class="w-48 rounded-xl border-[#D9DEDF] p-1 text-[12px] font-medium"
                        >
                            <DropdownMenuItem
                                @select="emit('edit', member)"
                                class="cursor-pointer px-3 py-2"
                            >
                                <span>Edit Profile</span>
                                <Pencil
                                    class="ml-auto w-3.5 h-3.5 text-[#879198]"
                                />
                            </DropdownMenuItem>

                            <DropdownMenuItem
                                @select="emit('open-qr', member)"
                                class="cursor-pointer px-3 py-2"
                            >
                                <span>View QR Pass</span>
                                <QrCode
                                    class="ml-auto w-3.5 h-3.5 text-[#879198]"
                                />
                            </DropdownMenuItem>

                            <DropdownMenuSeparator />

                            <DropdownMenuItem
                                @select="copyMemberId"
                                class="cursor-pointer px-3 py-2"
                            >
                                <span>Copy Member ID</span>

                                <Copy
                                    class="ml-auto w-3.5 h-3.5 text-[#879198]"
                                />
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>

                <!-- Copy Feedback -->
                <p
                    v-if="copiedId"
                    role="status"
                    class="mt-2 text-[11px] font-medium text-emerald-600"
                >
                    Member ID copied successfully.
                </p>

                <!-- Membership Dates -->
                <div
                    class="mt-4 sm:mt-5 grid grid-cols-2 divide-x divide-[#D9DEDF] rounded-lg border border-[#D9DEDF] bg-[#F5F5F4]/50 overflow-hidden"
                >
                    <!-- Membership Started -->
                    <div class="min-w-0 px-3 py-3 sm:px-3.5">
                        <p
                            class="text-[10px] text-[#697078] font-medium mb-1.5"
                        >
                            Membership Started
                        </p>

                        <p
                            class="text-[11px] sm:text-xs font-semibold text-[#252A2D] tabular-nums"
                        >
                            {{
                                formatMembershipDate(member.membership_start)
                                    .date
                            }}
                        </p>

                        <p
                            class="mt-0.5 text-[10px] sm:text-[11px] text-[#879198] tabular-nums"
                        >
                            {{
                                formatMembershipDate(member.membership_start)
                                    .time
                            }}
                        </p>
                    </div>

                    <!-- Membership Expires -->
                    <div class="min-w-0 px-3 py-3 sm:px-3.5">
                        <p
                            class="text-[10px] text-[#697078] font-medium mb-1.5"
                        >
                            Membership Expires
                        </p>

                        <p
                            class="text-[11px] sm:text-xs font-semibold tabular-nums"
                            :class="
                                isExpiredDate
                                    ? 'text-red-600'
                                    : 'text-[#252A2D]'
                            "
                        >
                            {{
                                formatMembershipDate(member.membership_end).date
                            }}
                        </p>

                        <p
                            class="mt-0.5 text-[11px] text-[#879198] tabular-nums"
                        >
                            {{
                                formatMembershipDate(member.membership_end).time
                            }}
                        </p>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="mt-4 sm:mt-5 pt-3 border-t border-[#D9DEDF]/80">
                    <div class="space-y-0.5">
                        <!-- Email -->
                        <a
                            v-if="member.email"
                            :href="`mailto:${member.email}`"
                            class="flex items-center gap-3 py-2 rounded-md group"
                        >
                            <Mail class="w-4 h-4 text-[#879198] shrink-0" />

                            <span
                                class="text-[13px] text-[#252A2D] truncate group-hover:underline"
                            >
                                {{ member.email }}
                            </span>
                        </a>

                        <!-- Phone -->
                        <a
                            v-if="member.contact_number"
                            :href="`tel:${member.contact_number}`"
                            class="flex items-center gap-3 py-2 rounded-md group"
                        >
                            <Phone class="w-4 h-4 text-[#879198] shrink-0" />

                            <span
                                class="text-[13px] text-[#252A2D] tabular-nums group-hover:underline"
                            >
                                {{ member.contact_number }}
                            </span>
                        </a>

                        <!-- Emergency Contact -->
                        <a
                            v-if="member.emergency_contact_number"
                            :href="`tel:${member.emergency_contact_number}`"
                            class="flex items-center gap-3 py-2 rounded-md group"
                        >
                            <HeartPulse
                                class="w-4 h-4 text-[#879198] shrink-0"
                            />

                            <span
                                class="text-[13px] text-[#252A2D] tabular-nums"
                            >
                                <span class="group-hover:underline">{{
                                    member.emergency_contact_number
                                }}</span>

                                <span class="text-[#697078]">
                                    · Emergency
                                </span>
                            </span>
                        </a>

                        <!-- Address -->
                        <div
                            v-if="member.address"
                            class="flex items-start gap-3 py-2"
                        >
                            <MapPin
                                class="w-4 h-4 text-[#879198] shrink-0 mt-0.5"
                            />

                            <span
                                class="text-[13px] text-[#252A2D] leading-relaxed"
                            >
                                {{ member.address }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount } from "vue";

// shadcn-vue Dialog
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";

// shadcn-vue Button
import { Button } from "@/components/ui/button";

// shadcn-vue DropdownMenu
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from "@/components/ui/dropdown-menu";

// Lucide Icons
import {
    Phone,
    HeartPulse,
    Mail,
    User,
    MapPin,
    ChevronDown,
    Copy,
    RefreshCw,
    Pencil,
    QrCode,
} from "lucide-vue-next";

// Date formatting composable
import { useDateFormat } from "@/composables/useDateFormat";

// Props
const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },

    member: {
        type: Object,
        default: null,
    },

    loading: {
        type: Boolean,
        default: false,
    },
});

// Emits
const emit = defineEmits(["update:open", "edit", "open-qr", "renew"]);

// Local UI State
const imageFailed = ref(false);
const copiedId = ref(false);
const scrollContainerRef = ref(null);

// Clipboard feedback timer
let copiedTimeout = null;

// Date Formatting
const { formatBirthdate } = useDateFormat();

// Membership Date Calculations
const daysDelta = computed(() => {
    if (!props.member?.membership_end) return null;

    const end = new Date(props.member.membership_end);

    if (Number.isNaN(end.getTime())) return null;

    const today = new Date();

    today.setHours(0, 0, 0, 0);
    end.setHours(0, 0, 0, 0);

    return Math.round(
        (end.getTime() - today.getTime()) / (1000 * 60 * 60 * 24),
    );
});

// Format Membership Dates
function formatMembershipDate(date) {
    if (!date) return { date: "—", time: "" };

    const parts = String(date).split(" - ");

    const datePart = parts[0]?.trim();
    const timePart = parts[1]?.trim() || "";

    const parsedDate = new Date(datePart);

    if (Number.isNaN(parsedDate.getTime())) {
        return { date: "—", time: "" };
    }

    return {
        date: new Intl.DateTimeFormat("en-US", {
            month: "short",
            day: "2-digit",
            year: "numeric",
        }).format(parsedDate),
        time: timePart,
    };
}

// Membership Expiration
const isExpiredDate = computed(() => {
    if (!props.member) return false;

    if (!props.member.is_active) return true;

    return daysDelta.value !== null && daysDelta.value < 0;
});

// Renewal Availability
const isRenewDisabled = computed(() => {
    if (!props.member || props.loading) return true;

    return Boolean(props.member.is_active || !props.member.can_renew);
});

// Renewal Button Label
const renewButtonLabel = computed(() => {
    if (props.loading) return "Renewing...";

    if (props.member?.is_active) {
        return "Membership Active";
    }

    return "Renew Membership";
});

// Reset Clipboard Feedback
function resetCopiedFeedback() {
    copiedId.value = false;

    if (copiedTimeout !== null) {
        clearTimeout(copiedTimeout);
        copiedTimeout = null;
    }
}

async function writeToClipboard(text) {
    if (navigator?.clipboard?.writeText) {
        await navigator.clipboard.writeText(text);
        return;
    }

    const textarea = document.createElement("textarea");
    textarea.value = text;
    textarea.setAttribute("readonly", "");
    textarea.style.position = "fixed";
    textarea.style.opacity = "0";
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand("copy");
    document.body.removeChild(textarea);
}

// Copy Member ID
async function copyMemberId() {
    const memberId = props.member?.membership_no;

    if (!memberId) return;

    try {
        await writeToClipboard(String(memberId));

        resetCopiedFeedback();

        copiedId.value = true;

        copiedTimeout = setTimeout(() => {
            copiedId.value = false;
            copiedTimeout = null;
        }, 2000);
    } catch (error) {
        console.error("Failed to copy member ID:", error);
    }
}

function handleOpenChange(value) {
    if (!value) {
        resetCopiedFeedback();
    }
    emit("update:open", value);
}

// Reset Image State When Member or Photo Changes
watch(
    () => [props.member?.id, props.member?.photo_url],
    () => {
        imageFailed.value = false;
    },
);

// Reset Clipboard Feedback & Scroll Position When Member Changes
watch(
    () => props.member?.id,
    () => {
        resetCopiedFeedback();
        if (scrollContainerRef.value) {
            scrollContainerRef.value.scrollTop = 0;
        }
    },
);

// Clear Clipboard Timer When Component Unmounts
onBeforeUnmount(() => {
    if (copiedTimeout !== null) {
        clearTimeout(copiedTimeout);
        copiedTimeout = null;
    }
});
</script>
