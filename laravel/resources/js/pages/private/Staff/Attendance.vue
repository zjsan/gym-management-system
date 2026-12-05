<template>
    <div class="space-y-5">
        <!-- Top Feedback Banner (Errors & Check-In Confirmation) -->
        <div
            v-if="attendanceStore.errorMessage"
            role="alert"
            class="px-4 py-3 rounded-lg bg-red-50/80 border border-red-200 text-red-900 flex items-center justify-between gap-3"
        >
            <div class="flex items-center gap-2.5 min-w-0">
                <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
                <p class="text-xs font-medium text-red-800 truncate">
                    {{ attendanceStore.errorMessage }}
                </p>
            </div>
            <button
                type="button"
                @click="attendanceStore.clearStatus()"
                aria-label="Dismiss error"
                class="p-1 rounded-md text-red-700/70 hover:text-red-900 hover:bg-red-100/80 transition-colors shrink-0 cursor-pointer"
            >
                <X class="w-3.5 h-3.5" />
            </button>
        </div>

        <!-- Success Banner -->
        <div
            v-if="attendanceStore.successData"
            class="px-4 py-3 rounded-lg bg-white border border-zinc-200 flex items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3 min-w-0">
                <img
                    v-if="attendanceStore.successData.photo_path"
                    :src="`/storage/${attendanceStore.successData.photo_path}`"
                    :alt="
                        attendanceStore.successData.name || 'Checked-in member'
                    "
                    class="w-9 h-9 rounded-full object-cover border border-zinc-200 bg-zinc-100 shrink-0"
                />
                <div
                    v-else
                    class="w-9 h-9 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0"
                >
                    <CheckCircle2 class="w-4 h-4" />
                </div>

                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span
                            class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"
                        />
                        <p class="text-xs font-semibold text-zinc-900 truncate">
                            {{ attendanceStore.successData.message }}
                        </p>
                    </div>
                    <p
                        v-if="attendanceStore.successData.name"
                        class="text-[11px] text-zinc-500 truncate mt-0.5"
                    >
                        {{ attendanceStore.successData.name }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span
                    v-if="successRemainingSeconds > 0"
                    class="px-1.5 py-0.5 rounded bg-zinc-100 border border-zinc-200/80 font-mono text-[10px] font-medium text-zinc-500 tabular-nums"
                >
                    {{ successRemainingSeconds }}s
                </span>

                <button
                    type="button"
                    @click="dismissSuccessBanner"
                    aria-label="Dismiss confirmation"
                    class="p-1 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <!-- Grouped Attendance Telemetry Strip (3 Columns) -->
        <Card
            class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
        >
            <div
                class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-zinc-200/80"
            >
                <!-- Total Check-Ins Today -->
                <div class="p-5 hover:bg-zinc-50/80 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-xs font-semibold text-zinc-500 tracking-tight"
                        >
                            Total Check-Ins
                        </span>
                        <ClipboardCheck
                            class="w-3.5 h-3.5 text-zinc-400 shrink-0"
                        />
                    </div>

                    <div
                        v-if="
                            attendanceStore.isLoading &&
                            attendanceStore.liveFeed.length === 0
                        "
                        class="mt-2.5 space-y-2"
                    >
                        <Skeleton class="h-7 w-20 bg-zinc-100" />
                        <Skeleton class="h-3.5 w-28 bg-zinc-100" />
                    </div>
                    <template v-else>
                        <div class="flex items-center gap-2.5 mt-2">
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight leading-none"
                            >
                                {{ attendanceStore.liveFeed.length }}
                            </p>
                            <span
                                class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-zinc-100 text-zinc-700 tabular-nums"
                            >
                                Today
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-2">
                            Recorded member &amp; guest entries
                        </p>
                    </template>
                </div>

                <!-- Member Check-Ins -->
                <div class="p-5 hover:bg-zinc-50/80 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-xs font-semibold text-zinc-500 tracking-tight"
                        >
                            Member Entries
                        </span>
                        <UserCheck class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                    </div>

                    <div
                        v-if="
                            attendanceStore.isLoading &&
                            attendanceStore.liveFeed.length === 0
                        "
                        class="mt-2.5 space-y-2"
                    >
                        <Skeleton class="h-7 w-20 bg-zinc-100" />
                        <Skeleton class="h-3.5 w-28 bg-zinc-100" />
                    </div>
                    <template v-else>
                        <div class="flex items-center gap-2.5 mt-2">
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight leading-none"
                            >
                                {{ memberEntryCount }}
                            </p>
                            <span
                                class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15 tabular-nums"
                            >
                                {{ memberEntryShare }}% of floor
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-2">
                            QR scans &amp; verified member lookups
                        </p>
                    </template>
                </div>

                <!-- Walk-In Guests -->
                <div class="p-5 hover:bg-zinc-50/80 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-xs font-semibold text-zinc-500 tracking-tight"
                        >
                            Walk-In Guests
                        </span>
                        <Ticket class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                    </div>

                    <div
                        v-if="
                            attendanceStore.isLoading &&
                            attendanceStore.liveFeed.length === 0
                        "
                        class="mt-2.5 space-y-2"
                    >
                        <Skeleton class="h-7 w-20 bg-zinc-100" />
                        <Skeleton class="h-3.5 w-28 bg-zinc-100" />
                    </div>
                    <template v-else>
                        <div
                            class="flex items-center justify-between gap-2 mt-2"
                        >
                            <p
                                class="text-2xl font-extrabold text-[#0F1115] tabular-nums tracking-tight leading-none"
                            >
                                {{ walkInEntryCount }}
                            </p>
                            <span
                                class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-zinc-100 text-zinc-700 tabular-nums"
                            >
                                ₱{{ walkInRevenue }}
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-2">
                            Day-pass check-ins logged today
                        </p>
                    </template>
                </div>
            </div>
        </Card>

        <!-- Main Split Workspace: Left (QR Scanner + Check-In Controls) | Right (Live Feed) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- LEFT PANE (5 Cols): QR Scanner & Manual / Walk-In Check-In -->
            <div class="lg:col-span-5 space-y-5">
                <!-- QR Camera Scanner Card -->
                <Card
                    class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
                >
                    <CardHeader
                        class="p-5 pb-3.5 border-b border-zinc-100 flex flex-row items-center justify-between gap-2 space-y-0"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                class="w-8 h-8 rounded-lg bg-zinc-100 text-zinc-800 flex items-center justify-center shrink-0"
                            >
                                <ScanLine class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <CardTitle
                                    class="text-[13px] font-bold tracking-tight text-[#0F1115]"
                                >
                                    QR Pass Scanner
                                </CardTitle>
                                <CardDescription
                                    class="text-[11px] text-zinc-500 mt-0.5 truncate"
                                >
                                    Scan member QR code for instant lookup
                                </CardDescription>
                            </div>
                        </div>

                        <Button
                            type="button"
                            size="sm"
                            :variant="isScanning ? 'outline' : 'default'"
                            @click="toggleScanner"
                            class="h-8 px-3 rounded-lg text-xs font-semibold gap-1.5 shrink-0 cursor-pointer"
                        >
                            <CameraOff v-if="isScanning" class="w-3.5 h-3.5" />
                            <Camera v-else class="w-3.5 h-3.5" />
                            <span>{{
                                isScanning ? "Stop Camera" : "Start Camera"
                            }}</span>
                        </Button>
                    </CardHeader>

                    <CardContent class="p-4">
                        <div
                            class="relative w-full bg-[#0F1115] rounded-xl overflow-hidden min-h-[220px] flex items-center justify-center border border-zinc-800/80"
                        >
                            <!-- html5-qrcode Mount Target (Keep untouched by Vue v-if) -->
                            <div id="qr-reader" class="w-full"></div>

                            <!-- Inactive / Error Overlay -->
                            <div
                                v-if="!isScanning"
                                class="absolute inset-0 flex flex-col items-center justify-center bg-[#0F1115] text-zinc-400 text-xs p-5 text-center"
                            >
                                <div
                                    class="w-10 h-10 rounded-xl bg-zinc-900 border border-zinc-800 flex items-center justify-center mb-2.5 text-zinc-400"
                                >
                                    <QrCode class="w-5 h-5" />
                                </div>
                                <p class="font-medium text-zinc-300">
                                    {{
                                        cameraError
                                            ? "Camera unavailable"
                                            : "Scanner standby"
                                    }}
                                </p>
                                <p
                                    class="text-[11px] text-zinc-500 mt-1 max-w-[230px]"
                                >
                                    {{
                                        cameraError ||
                                        'Click "Start Camera" to scan a member QR pass.'
                                    }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Manual Check-In Card: Member Lookup & Walk-In Guest -->
                <Card
                    class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-visible"
                >
                    <!-- Segmented Mode Switcher -->
                    <div class="px-5 pt-4 pb-3 border-b border-zinc-100">
                        <div
                            role="tablist"
                            aria-label="Check-in mode"
                            class="inline-flex items-center p-1 rounded-lg bg-zinc-100/90 border border-zinc-200/70 w-full"
                        >
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'member'"
                                @click="activeTab = 'member'"
                                :class="[
                                    'flex-1 py-1.5 px-3 rounded-md text-xs font-semibold transition-all cursor-pointer',
                                    activeTab === 'member'
                                        ? 'bg-white text-[#0F1115] shadow-2xs ring-1 ring-zinc-200/80'
                                        : 'text-zinc-500 hover:text-[#0F1115]',
                                ]"
                            >
                                Member Lookup
                            </button>
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'walkin'"
                                @click="activeTab = 'walkin'"
                                :class="[
                                    'flex-1 py-1.5 px-3 rounded-md text-xs font-semibold transition-all cursor-pointer',
                                    activeTab === 'walkin'
                                        ? 'bg-white text-[#0F1115] shadow-2xs ring-1 ring-zinc-200/80'
                                        : 'text-zinc-500 hover:text-[#0F1115]',
                                ]"
                            >
                                Walk-In Guest
                            </button>
                        </div>
                    </div>

                    <CardContent class="p-5">
                        <!-- TAB 1: Member Lookup -->
                        <div v-show="activeTab === 'member'" class="space-y-3">
                            <div class="relative">
                                <label
                                    for="attendance-member-search"
                                    class="block text-[11px] font-semibold text-zinc-600 mb-1.5"
                                >
                                    Search Member Name or ID
                                </label>

                                <div class="relative">
                                    <Search
                                        class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                    />
                                    <Input
                                        id="attendance-member-search"
                                        v-model="searchQuery"
                                        @input="handleSearch"
                                        @keydown.down.prevent="
                                            navigateDropdown('down')
                                        "
                                        @keydown.up.prevent="
                                            navigateDropdown('up')
                                        "
                                        @keydown.enter.prevent="handleEnterKey"
                                        type="text"
                                        placeholder="Name, membership no., or barcode..."
                                        class="pl-8.5 h-9 bg-zinc-50/50 focus:bg-white text-xs text-[#0F1115] border-zinc-200/90"
                                    />
                                </div>

                                <!-- Instant Autocomplete Results -->
                                <div
                                    v-if="
                                        attendanceStore.searchResults.length > 0
                                    "
                                    class="absolute z-30 w-full mt-1.5 bg-white border border-zinc-200/90 rounded-xl shadow-lg max-h-52 overflow-y-auto divide-y divide-zinc-100"
                                >
                                    <button
                                        v-for="(
                                            member, index
                                        ) in attendanceStore.searchResults"
                                        :key="member.id"
                                        type="button"
                                        @click="handleSelectAndVerify(member)"
                                        @mouseenter="activeIndex = index"
                                        :class="[
                                            'w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-3 transition-colors cursor-pointer',
                                            activeIndex === index
                                                ? 'bg-zinc-100/90'
                                                : 'hover:bg-zinc-50',
                                        ]"
                                    >
                                        <div class="min-w-0">
                                            <p
                                                class="text-xs font-semibold text-[#0F1115] truncate"
                                            >
                                                {{ member.first_name }}
                                                {{ member.last_name }}
                                            </p>
                                            <p
                                                class="text-[11px] font-mono text-zinc-500 tabular-nums mt-0.5"
                                            >
                                                {{ member.membership_no }}
                                            </p>
                                        </div>

                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border shrink-0',
                                                member.is_active
                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                                                    : 'bg-red-50 text-red-700 border-red-200',
                                            ]"
                                        >
                                            <span
                                                :class="[
                                                    'w-1.5 h-1.5 rounded-full',
                                                    member.is_active
                                                        ? 'bg-emerald-500'
                                                        : 'bg-red-500',
                                                ]"
                                            />
                                            <span>{{
                                                member.is_active
                                                    ? "Active"
                                                    : "Expired"
                                            }}</span>
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <p class="text-[11px] text-zinc-400">
                                Press
                                <kbd
                                    class="px-1.5 py-0.5 text-[10px] font-mono bg-zinc-100 border border-zinc-200/80 rounded text-zinc-600"
                                    >&uarr;&darr;</kbd
                                >
                                and
                                <kbd
                                    class="px-1.5 py-0.5 text-[10px] font-mono bg-zinc-100 border border-zinc-200/80 rounded text-zinc-600"
                                    >Enter</kbd
                                >
                                to open member verification.
                            </p>
                        </div>

                        <!-- TAB 2: Walk-In Guest -->
                        <div v-show="activeTab === 'walkin'" class="space-y-4">
                            <div class="space-y-1.5">
                                <label
                                    for="walkin-guest-name"
                                    class="block text-[11px] font-semibold text-zinc-600"
                                >
                                    Guest Name
                                </label>
                                <Input
                                    id="walkin-guest-name"
                                    v-model="walkinName"
                                    @keydown.enter.prevent="submitWalkin"
                                    type="text"
                                    placeholder="Enter guest name..."
                                    class="h-9 bg-zinc-50/50 focus:bg-white text-xs text-[#0F1115] border-zinc-200/90"
                                />
                            </div>

                            <Button
                                type="button"
                                @click="submitWalkin"
                                :disabled="
                                    !walkinName.trim() ||
                                    attendanceStore.isLoading
                                "
                                class="w-full h-9 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 flex items-center justify-between px-4 transition-all cursor-pointer disabled:opacity-50"
                            >
                                <span>
                                    {{
                                        attendanceStore.isLoading
                                            ? "Recording..."
                                            : "Log Walk-In Check-In"
                                    }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded bg-black/15 font-mono text-[11px] tabular-nums"
                                >
                                    ₱{{ formattedWalkInFee }}
                                </span>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- RIGHT PANE (7 Cols): Today's Live Check-In Feed -->
            <Card
                class="lg:col-span-7 bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
            >
                <CardHeader
                    class="p-5 pb-3.5 border-b border-zinc-100 flex flex-row items-center justify-between gap-2 space-y-0"
                >
                    <div>
                        <CardTitle
                            class="text-[13px] font-bold tracking-tight text-[#0F1115]"
                        >
                            Today&apos;s Check-Ins
                        </CardTitle>
                        <CardDescription
                            class="text-[11px] text-zinc-500 mt-0.5"
                        >
                            Real-time floor entry log for today
                        </CardDescription>
                    </div>

                    <span
                        class="px-2.5 py-1 rounded-md bg-zinc-100/90 border border-zinc-200/70 font-mono text-[11px] font-semibold text-[#0F1115] tabular-nums"
                    >
                        {{ attendanceStore.liveFeed.length }}
                        {{
                            attendanceStore.liveFeed.length === 1
                                ? "entry"
                                : "entries"
                        }}
                    </span>
                </CardHeader>

                <CardContent class="p-0">
                    <!-- Loading Skeletons -->
                    <div
                        v-if="
                            attendanceStore.isLoading &&
                            attendanceStore.liveFeed.length === 0
                        "
                        class="p-5 space-y-3.5"
                    >
                        <div
                            v-for="n in 5"
                            :key="n"
                            class="flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-3 flex-1">
                                <Skeleton
                                    class="w-9 h-9 rounded-lg bg-zinc-100 shrink-0"
                                />
                                <div class="space-y-1.5 flex-1">
                                    <Skeleton class="h-3.5 w-36 bg-zinc-100" />
                                    <Skeleton class="h-3 w-24 bg-zinc-100" />
                                </div>
                            </div>
                            <Skeleton class="h-3.5 w-14 bg-zinc-100" />
                        </div>
                    </div>

                    <!-- Clean Empty State -->
                    <div
                        v-else-if="attendanceStore.liveFeed.length === 0"
                        class="m-5 flex flex-col items-center justify-center text-center py-12 px-4 border border-dashed border-zinc-200/90 rounded-xl bg-zinc-50/50"
                    >
                        <div
                            class="w-9 h-9 rounded-lg bg-zinc-100 text-zinc-500 flex items-center justify-center mb-2.5"
                        >
                            <ClipboardCheck class="w-4 h-4" />
                        </div>
                        <p class="text-xs font-semibold text-[#0F1115]">
                            No check-ins recorded yet
                        </p>
                        <p
                            class="text-[11px] text-zinc-500 mt-0.5 max-w-[230px]"
                        >
                            Scanned member passes, manual lookups, and walk-in
                            entries will appear here live.
                        </p>
                    </div>

                    <!-- High-Craft Feed Rows -->
                    <div
                        v-else
                        class="divide-y divide-zinc-100 max-h-[580px] overflow-y-auto"
                    >
                        <div
                            v-for="log in attendanceStore.liveFeed"
                            :key="log.id"
                            class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-zinc-50/80 transition-colors"
                        >
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div
                                    class="w-8 h-8 rounded-lg font-bold text-[11px] flex items-center justify-center shrink-0 border bg-zinc-100 text-[#0F1115] border-zinc-200/70"
                                >
                                    {{ getLogInitial(log) }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p
                                            class="text-xs font-semibold text-[#0F1115] truncate leading-tight"
                                        >
                                            {{ getLogName(log) }}
                                        </p>
                                        <span
                                            v-if="!log.member"
                                            class="px-1.5 py-0.5 rounded bg-zinc-100 border border-zinc-200/80 text-zinc-600 text-[10px] font-semibold shrink-0"
                                        >
                                            Walk-In
                                        </span>
                                    </div>

                                    <div
                                        class="flex items-center gap-1.5 mt-0.5 text-[11px] text-zinc-500"
                                    >
                                        <span
                                            class="font-mono text-[10px] tabular-nums"
                                        >
                                            {{
                                                log.member
                                                    ? log.member.membership_no
                                                    : "Guest Pass"
                                            }}
                                        </span>
                                        <span class="text-zinc-300"
                                            >&middot;</span
                                        >
                                        <span class="capitalize">
                                            {{
                                                log.entry_method
                                                    ? log.entry_method.replace(
                                                          "_",
                                                          " ",
                                                      )
                                                    : "Manual"
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <span
                                class="text-[11px] font-mono font-medium text-zinc-500 tabular-nums shrink-0"
                            >
                                {{ formatTime(log.check_in) }}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Member Verification Modal -->
        <MemberVerificationModal
            v-model:open="isModalOpen"
            :member="attendanceStore.lookupMemberData"
            :entryMethod="member_entry_method"
        />
    </div>
</template>

<script setup>
import {
    ref,
    onMounted,
    onBeforeUnmount,
    nextTick,
    computed,
    watch,
} from "vue";
import { Html5Qrcode } from "html5-qrcode";
import { useAttendanceStore } from "@/stores/attendance";
import { useSettingStore } from "@/stores/settingStore";
import MemberVerificationModal from "@/pages/private/Staff/MemberVerificationModal.vue";
import {
    Card,
    CardHeader,
    CardTitle,
    CardDescription,
    CardContent,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import {
    AlertCircle,
    CheckCircle2,
    X,
    ScanLine,
    Camera,
    CameraOff,
    QrCode,
    Search,
    ClipboardCheck,
    Ticket,
    UserCheck,
} from "lucide-vue-next";

const attendanceStore = useAttendanceStore();
const settingsStore = useSettingStore();

const activeTab = ref("member");
const searchQuery = ref("");
const selectedMemberNo = ref("");
const walkinName = ref("");
const isScanning = ref(false);
const shouldResumeScannerAfterModal = ref(false);
const cameraError = ref(null);
const isModalOpen = ref(false);
const activeIndex = ref(-1);
const member_entry_method = ref("manual_member");

// Success Toast Dismissal Timer
const SUCCESS_DISMISS_MS = 5000;

const successRemainingSeconds = ref(0);
let dismissTimeoutId = null;
let countdownIntervalId = null;

let html5QrCode = null;
let debounceTimeout = null;
let restartTimeout = null;
let isComponentAlive = true;

onMounted(() => {
    isComponentAlive = true;
    attendanceStore.fetchLiveFeed();
    if (typeof settingsStore.fetchSettings === "function") {
        settingsStore.fetchSettings();
    }
});

onBeforeUnmount(() => {
    isComponentAlive = false;
    shouldResumeScannerAfterModal.value = false;
    if (debounceTimeout) clearTimeout(debounceTimeout);
    if (restartTimeout) clearTimeout(restartTimeout);
    stopScanner();
    clearSuccessTimers();
});

const clearSuccessTimers = () => {
    if (dismissTimeoutId !== null) {
        clearTimeout(dismissTimeoutId);
        dismissTimeoutId = null;
    }
    if (countdownIntervalId !== null) {
        clearInterval(countdownIntervalId);
        countdownIntervalId = null;
    }
    successRemainingSeconds.value = 0;
};

const dismissSuccessBanner = () => {
    clearSuccessTimers();
    attendanceStore.clearStatus();
};

watch(
    () => attendanceStore.successData,
    (newSuccess) => {
        clearSuccessTimers();

        if (!newSuccess) return;

        successRemainingSeconds.value = Math.ceil(SUCCESS_DISMISS_MS / 1000);

        countdownIntervalId = setInterval(() => {
            successRemainingSeconds.value = Math.max(
                0,
                successRemainingSeconds.value - 1,
            );
        }, 1000);

        dismissTimeoutId = setTimeout(() => {
            dismissSuccessBanner();
        }, SUCCESS_DISMISS_MS);
    },
    { immediate: true },
);

// Resume camera cleanly after verification modal closes if a QR scan paused it
watch(isModalOpen, (open, wasOpen) => {
    if (wasOpen && !open && shouldResumeScannerAfterModal.value) {
        shouldResumeScannerAfterModal.value = false;
        if (restartTimeout) clearTimeout(restartTimeout);
        restartTimeout = setTimeout(() => {
            if (isComponentAlive && !isModalOpen.value && !isScanning.value) {
                startScanner();
            }
        }, 400);
    }
});

const walkInDailyFee = computed(() => {
    const rawFee = Number(settingsStore.walkin_daily_fee);
    return Number.isFinite(rawFee) && rawFee >= 0 ? rawFee : 100;
});

const formattedWalkInFee = computed(() =>
    walkInDailyFee.value.toLocaleString("en-PH"),
);

const memberEntryCount = computed(
    () => attendanceStore.liveFeed.filter((log) => Boolean(log.member)).length,
);

const walkInEntryCount = computed(
    () => attendanceStore.liveFeed.filter((log) => !log.member).length,
);

const memberEntryShare = computed(() => {
    const total = attendanceStore.liveFeed.length;
    if (!total) return 0;
    return Math.round((memberEntryCount.value / total) * 100);
});

const walkInRevenue = computed(() =>
    (walkInEntryCount.value * walkInDailyFee.value).toLocaleString("en-PH"),
);

const startScanner = async () => {
    if (!isComponentAlive) return;
    cameraError.value = null;

    try {
        const devices = await Html5Qrcode.getCameras();
        if (!devices || devices.length === 0) {
            cameraError.value = "No camera devices detected on this system.";
            return;
        }

        await nextTick();
        if (!isComponentAlive) return;

        if (html5QrCode) {
            try {
                await html5QrCode.stop();
                await html5QrCode.clear();
            } catch (_) {}
        }

        html5QrCode = new Html5Qrcode("qr-reader");
        isScanning.value = true;

        await html5QrCode.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: { width: 220, height: 220 },
                aspectRatio: 1.0,
            },
            onScanSuccess,
        );
    } catch (err) {
        console.warn("Camera access failed:", err);
        isScanning.value = false;
        cameraError.value =
            "Unable to start camera. Hardware missing or access blocked.";

        if (html5QrCode) {
            try {
                await html5QrCode.clear();
            } catch (_) {}
            html5QrCode = null;
        }
    }
};

const stopScanner = async () => {
    if (html5QrCode && isScanning.value) {
        try {
            await html5QrCode.stop();
            await html5QrCode.clear();
        } catch (e) {
            console.error("Scanner stop failed:", e);
        } finally {
            html5QrCode = null;
            isScanning.value = false;
        }
    }
};

const toggleScanner = () => {
    shouldResumeScannerAfterModal.value = false;
    if (restartTimeout) {
        clearTimeout(restartTimeout);
        restartTimeout = null;
    }

    if (isScanning.value) {
        stopScanner();
    } else {
        startScanner();
    }
};

const onScanSuccess = async (decodedText) => {
    if (!decodedText || !isComponentAlive) return;

    await stopScanner();
    member_entry_method.value = "qr_scan";
    shouldResumeScannerAfterModal.value = true;

    try {
        const scannedToken = decodedText.trim();
        await handleDirectLookup(scannedToken);
    } catch (error) {
        member_entry_method.value = "manual_member";
        console.warn("Invalid or unreadable QR Code.");
    } finally {
        if (restartTimeout) clearTimeout(restartTimeout);
        restartTimeout = setTimeout(() => {
            if (isComponentAlive && !isModalOpen.value && !isScanning.value) {
                shouldResumeScannerAfterModal.value = false;
                startScanner();
            }
        }, 2000);
    }
};

const handleSearch = () => {
    activeIndex.value = -1;
    if (debounceTimeout) clearTimeout(debounceTimeout);

    if (!searchQuery.value.trim()) {
        attendanceStore.searchResults = [];
        selectedMemberNo.value = "";
        return;
    }

    debounceTimeout = setTimeout(() => {
        attendanceStore.searchMembers(searchQuery.value);
    }, 300);
};

const navigateDropdown = (direction) => {
    const results = attendanceStore.searchResults;
    if (!results.length) return;

    if (direction === "down") {
        activeIndex.value = (activeIndex.value + 1) % results.length;
    } else if (direction === "up") {
        activeIndex.value =
            activeIndex.value <= 0 ? results.length - 1 : activeIndex.value - 1;
    }
};

const handleEnterKey = () => {
    const results = attendanceStore.searchResults;
    if (activeIndex.value >= 0 && results[activeIndex.value]) {
        const member = results[activeIndex.value];
        handleSelectAndVerify(member);
        activeIndex.value = -1;
    } else {
        handleDirectLookup();
    }
};

const handleDirectLookup = async (queryToLookup = null) => {
    const term =
        typeof queryToLookup === "string" ? queryToLookup : searchQuery.value;
    if (!term || typeof term !== "string" || !term.trim()) return;

    const result = await attendanceStore.lookupMember(term.trim());
    if (result.success) {
        isModalOpen.value = true;
        setTimeout(() => {
            searchQuery.value = "";
            selectedMemberNo.value = "";
            attendanceStore.searchResults = [];
            activeIndex.value = -1;
        }, 100);
    }
};

const handleSelectAndVerify = (member) => {
    attendanceStore.searchResults = [];
    activeIndex.value = -1;
    handleDirectLookup(member.membership_no);
};

const submitWalkin = async () => {
    if (!walkinName.value.trim()) return;

    const res = await attendanceStore.submitCheckIn({
        entry_method: "manual_walkin",
        walkin_name: walkinName.value.trim(),
    });

    if (res.success) {
        walkinName.value = "";
    }
};

const getLogName = (log) => {
    if (log?.member) {
        return (
            `${log.member.first_name ?? ""} ${log.member.last_name ?? ""}`.trim() ||
            "Member"
        );
    }
    return log?.walkin?.name || "Walk-In Guest";
};

const getLogInitial = (log) => {
    const name = getLogName(log);
    return name.charAt(0).toUpperCase() || "G";
};

const formatTime = (dateStr) => {
    if (!dateStr) return "";
    return new Date(dateStr).toLocaleTimeString([], {
        hour: "2-digit",
        minute: "2-digit",
    });
};
</script>

<style scoped>
:deep(#qr-reader) {
    border: none !important;
}

:deep(#qr-reader img) {
    display: none !important;
}

:deep(#qr-reader video) {
    object-fit: cover;
    border-radius: 0.75rem;
    width: 100% !important;
}
</style>
