<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent
            v-if="member"
            class="w-[calc(100vw-2rem)] sm:max-w-[400px] max-h-[90dvh] flex flex-col bg-white border border-[#D9DEDF] rounded-2xl p-0 shadow-xl overflow-hidden text-[#252A2D]"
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
                class="relative h-[184px] shrink-0 bg-[#F5F5F4] border-b border-[#D9DEDF]/70"
            >
                <!-- Membership Number -->
                <span
                    class="absolute left-6 top-5 inline-flex items-center px-2 py-1 rounded-md bg-white/90 border border-[#D9DEDF] font-mono text-[10px] font-medium text-[#697078] tabular-nums"
                >
                    {{ member.membership_no }}
                </span>

                <!-- Top Right Controls -->

                <!-- Top Right Controls -->
                <div class="absolute top-4 right-4">
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                aria-label="More profile options"
                                class="flex items-center justify-center w-8 h-8 rounded-lg text-[#697078] hover:bg-white/80 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#879198]"
                            >
                                <MoreHorizontal class="w-[18px] h-[18px]" />
                            </button>
                        </DropdownMenuTrigger>

                        <DropdownMenuContent
                            align="end"
                            :side-offset="8"
                            class="w-44 rounded-xl border-[#D9DEDF] p-1 text-[12px] font-medium"
                        >
                            <DropdownMenuItem
                                @select="closeProfile"
                                class="cursor-pointer px-3 py-2.5"
                            >
                                <span>Close Profile</span>
                                <X class="ml-auto w-3.5 h-3.5 text-[#879198]" />
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>

                <!-- Centered Overlapping Portrait -->
                <div
                    class="absolute left-1/2 top-8 -translate-x-1/2 w-[184px] h-[184px] rounded-xl bg-[#EAE8E5] border border-white overflow-hidden shadow-sm"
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
                        <User class="w-12 h-12 stroke-[1.25]" />
                        <span class="text-xs font-medium">No Photo</span>
                    </div>
                </div>
            </div>

            <!-- Profile Content -->
            <div
                @click="menuOpen = false"
                class="flex-1 overflow-y-auto px-7 pt-[52px] pb-7"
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
                <div class="mt-5 flex items-center gap-2">
                    <Button
                        type="button"
                        :disabled="isRenewDisabled"
                        @click="$emit('renew', member.id)"
                        class="flex-1 h-9 rounded-lg bg-white hover:bg-[#F5F5F4] border border-[#D9DEDF] text-[#252A2D] text-[12px] font-medium shadow-none gap-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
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
                    <!-- Actions Dropdown -->
                    <div ref="actionsMenuRef" class="relative shrink-0">
                        <Button
                            type="button"
                            variant="outline"
                            @click="
                                actionsOpen = !actionsOpen;
                                menuOpen = false;
                            "
                            :aria-expanded="actionsOpen"
                            aria-haspopup="menu"
                            class="h-9 px-3.5 rounded-lg bg-white hover:bg-[#F5F5F4] border border-[#D9DEDF] text-[#252A2D] text-[12px] font-medium shadow-none gap-2"
                        >
                            Actions

                            <ChevronDown
                                :class="[
                                    'w-3.5 h-3.5 text-[#879198] transition-transform',
                                    actionsOpen ? 'rotate-180' : '',
                                ]"
                            />
                        </Button>

                        <!-- Actions Menu -->
                        <div
                            v-if="actionsOpen"
                            role="menu"
                            class="absolute right-0 top-11 z-50 w-44 rounded-xl bg-white border border-[#D9DEDF] shadow-lg py-1 text-[12px] font-medium"
                        >
                            <!-- Copy Member ID -->
                            <button
                                type="button"
                                role="menuitem"
                                @click="
                                    actionsOpen = false;
                                    copyMemberId();
                                "
                                class="w-full px-3 py-2.5 text-left flex items-center justify-between hover:bg-[#F5F5F4] transition-colors"
                            >
                                <span>
                                    {{
                                        copiedId ? "Copied!" : "Copy Member ID"
                                    }}
                                </span>

                                <Copy class="w-3.5 h-3.5 text-[#879198]" />
                            </button>

                            <!-- Edit Member -->
                            <button
                                type="button"
                                role="menuitem"
                                @click="
                                    actionsOpen = false;
                                    emit('edit', member.id);
                                "
                                class="w-full px-3 py-2.5 text-left hover:bg-[#F5F5F4] transition-colors"
                            >
                                Edit Member
                            </button>

                            <!-- View QR Code -->
                            <button
                                type="button"
                                role="menuitem"
                                @click="
                                    actionsOpen = false;
                                    emit('open-qr', member.id);
                                "
                                class="w-full px-3 py-2.5 text-left hover:bg-[#F5F5F4] transition-colors"
                            >
                                View QR Code
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Membership Dates -->
                <div
                    class="mt-5 grid grid-cols-2 divide-x divide-[#D9DEDF] rounded-lg border border-[#D9DEDF] bg-[#F5F5F4]/50 overflow-hidden"
                >
                    <div class="px-3.5 py-3">
                        <p class="text-[11px] text-[#697078] font-medium">
                            Membership Started
                        </p>
                        <p
                            class="mt-1 text-[13px] font-semibold text-[#252A2D] tabular-nums"
                        >
                            {{ member.membership_start || "—" }}
                        </p>
                    </div>

                    <div class="px-3.5 py-3">
                        <p class="text-[11px] text-[#697078] font-medium">
                            Membership Expires
                        </p>
                        <p
                            class="mt-1 text-[13px] font-semibold tabular-nums"
                            :class="
                                isExpiredDate
                                    ? 'text-red-600'
                                    : 'text-[#252A2D]'
                            "
                        >
                            {{ member.membership_end || "—" }}
                        </p>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="mt-5 pt-3 border-t border-[#D9DEDF]/80">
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
                                {{ member.emergency_contact_number }}
                                <span class="text-[#697078]">· Emergency</span>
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
import { computed, ref, watch, onMounted, onBeforeUnmount } from "vue";

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";

import { Button } from "@/components/ui/button";

import {
    Phone,
    HeartPulse,
    Mail,
    User,
    MapPin,
    MoreHorizontal,
    ChevronDown,
    Copy,
    X,
    RefreshCw,
} from "lucide-vue-next";
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from "@/components/ui/dropdown-menu";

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

// Refs
const topMenuRef = ref(null);
const actionsMenuRef = ref(null);

const menuOpen = ref(false);
const actionsOpen = ref(false);

const imageFailed = ref(false);
const copiedId = ref(false);

// Date formatting
const { formatBirthdate } = useDateFormat();

// Membership date calculations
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

// Membership expiration
const isExpiredDate = computed(() => {
    if (!props.member) return false;

    if (!props.member.is_active) return true;

    return daysDelta.value !== null && daysDelta.value < 0;
});

// Renewal availability
const isRenewDisabled = computed(() => {
    if (!props.member || props.loading) return true;

    return Boolean(props.member.is_active || !props.member.can_renew);
});

// Renewal button label
const renewButtonLabel = computed(() => {
    if (props.loading) return "Renewing...";

    if (props.member?.is_active) {
        return "Membership Active";
    }

    return "Renew Membership";
});

// Close dropdowns
function closeMenus() {
    menuOpen.value = false;
    actionsOpen.value = false;
}

// Close profile dialog
function closeProfile() {
    closeMenus();
    emit("update:open", false);
}

// Copy membership number
async function copyMemberId() {
    const memberId = props.member?.membership_no;

    if (!memberId) return;

    try {
        await navigator.clipboard.writeText(String(memberId));

        copiedId.value = true;

        setTimeout(() => {
            copiedId.value = false;
        }, 2000);
    } catch (error) {
        console.error("Failed to copy member ID:", error);
    }
}

// Outside click handler
function handleOutsideClick(event) {
    const target = event.target;

    if (menuOpen.value && !topMenuRef.value?.contains(target)) {
        menuOpen.value = false;
    }

    if (actionsOpen.value && !actionsMenuRef.value?.contains(target)) {
        actionsOpen.value = false;
    }
}

// Escape key handler
function handleEscape(event) {
    if (event.key === "Escape") {
        closeMenus();
    }
}

// Reset image state when member or photo changes
watch(
    () => [props.member?.id, props.member?.photo_url],
    () => {
        imageFailed.value = false;
    },
);

// Dialog visibility watcher
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            closeMenus();
            copiedId.value = false;
        }
    },
);

// Lifecycle hooks
onMounted(() => {
    document.addEventListener("pointerdown", handleOutsideClick);

    document.addEventListener("keydown", handleEscape);
});

onBeforeUnmount(() => {
    document.removeEventListener("pointerdown", handleOutsideClick);

    document.removeEventListener("keydown", handleEscape);
});
</script>
