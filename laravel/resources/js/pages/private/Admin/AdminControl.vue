<template>
    <div class="space-y-5">
        <!-- Top Status Banners -->
        <div class="space-y-2.5">
            <StatusBanner
                v-if="errorMessage"
                variant="error"
                :message="errorMessage"
                @dismiss="errorMessage = ''"
            />

            <StatusBanner
                v-if="successMessage"
                variant="success"
                :message="successMessage"
                :auto-dismiss-ms="5000"
                @dismiss="successMessage = ''"
            />
        </div>

        <!-- One-time fallback password box when email delivery fails -->
        <div
            v-if="fallbackTempPassword"
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950"
        >
            <div class="space-y-0.5">
                <p class="font-bold">
                    One-Time Temporary Password for {{ fallbackTargetEmail }}
                </p>
                <p class="font-medium text-amber-900">
                    Email failed. Share securely; password change is required on
                    first login:
                    <code
                        class="px-1.5 py-0.5 rounded bg-white border border-amber-200 font-mono font-semibold text-[#0F1115]"
                    >
                        {{ fallbackTempPassword }}
                    </code>
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-8 px-3 text-xs font-semibold bg-white border-amber-300 text-amber-950 hover:bg-amber-100 cursor-pointer"
                    @click="copyFallbackPassword"
                >
                    {{ copiedFallback ? "Copied" : "Copy Password" }}
                </Button>

                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="h-8 px-2 text-xs text-amber-900 hover:bg-amber-100 cursor-pointer"
                    @click="clearFallbackPassword"
                >
                    Dismiss
                </Button>
            </div>
        </div>

        <!-- Single Self-Contained User Directory Card -->
        <Card
            class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
        >
            <!-- Unified Toolbar: Filter Tabs + Search + Reset + Add User CTA -->
            <div
                class="pt-1 p-3 sm:px-5 border-b border-zinc-200/80 bg-zinc-50/40 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
            >
                <!-- Segmented Filter Tabs + Count -->
                <div class="flex items-center gap-3 flex-wrap">
                    <div
                        role="tablist"
                        aria-label="Filter users by role or status"
                        class="inline-flex items-center p-1 rounded-lg bg-zinc-100/90 border border-zinc-200/70 overflow-x-auto max-w-full"
                    >
                        <button
                            v-for="tab in filterTabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            :aria-selected="activeFilter === tab.value"
                            @click="activeFilter = tab.value"
                            :class="[
                                'px-2.5 py-1 rounded-md text-xs font-semibold transition-all whitespace-nowrap cursor-pointer',
                                activeFilter === tab.value
                                    ? 'bg-white text-[#0F1115] shadow-2xs ring-1 ring-zinc-200/80'
                                    : 'text-zinc-500 hover:text-[#0F1115]',
                            ]"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <span
                        class="hidden sm:inline text-xs text-zinc-500 tabular-nums font-medium"
                    >
                        <strong class="font-semibold text-[#0F1115]">{{
                            totalItems
                        }}</strong>
                        {{ totalItems === 1 ? "user" : "users" }}
                    </span>
                </div>

                <!-- Right Controls: Search Input + Reset + Add User -->
                <div
                    class="flex flex-col sm:flex-row sm:items-center gap-2 lg:justify-end"
                >
                    <div class="relative w-full sm:w-64">
                        <Search
                            class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        />
                        <Input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search name or email..."
                            class="pl-9 pr-8 h-9 bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                        />
                        <button
                            v-if="searchQuery || activeFilter !== 'all'"
                            type="button"
                            @click="handleResetFilters"
                            title="Clear search and filters"
                            aria-label="Clear search and filters"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-[#0F1115] transition-colors cursor-pointer"
                        >
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            v-if="searchQuery || activeFilter !== 'all'"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="handleResetFilters"
                            class="h-9 px-3 rounded-lg border-zinc-200/90 bg-white hover:bg-zinc-50 text-xs font-semibold text-zinc-600 hover:text-[#0F1115] gap-1.5 cursor-pointer"
                        >
                            <RotateCcw class="w-3.5 h-3.5 text-zinc-500" />
                            <span>Reset</span>
                        </Button>

                        <Button
                            type="button"
                            @click="openCreateModal"
                            class="h-9 px-3.5 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 gap-1.5 transition-all shrink-0 cursor-pointer"
                        >
                            <UserPlus class="w-3.5 h-3.5 shrink-0" />
                            <span>Add User</span>
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="w-full overflow-x-auto">
                <Table
                    class="w-full min-w-[780px] table-auto text-xs border-collapse"
                >
                    <TableHeader
                        class="bg-zinc-50/70 border-b border-zinc-200/80 [&_tr]:border-b-0"
                    >
                        <TableRow class="hover:bg-transparent border-none">
                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[240px]"
                            >
                                User
                            </TableHead>
                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[130px]"
                            >
                                Role
                            </TableHead>
                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[130px]"
                            >
                                Status
                            </TableHead>
                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 w-[1%] whitespace-nowrap min-w-[160px]"
                            >
                                <div class="flex items-center justify-end">
                                    <span>Actions</span>
                                </div>
                            </TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody
                        class="divide-y divide-zinc-100 [&_tr:last-child]:border-0"
                    >
                        <!-- Loading Skeletons -->
                        <template
                            v-if="userStore.loading && !userStore.users.length"
                        >
                            <TableRow
                                v-for="n in 4"
                                :key="n"
                                class="border-zinc-100 hover:bg-transparent"
                            >
                                <TableCell
                                    colspan="4"
                                    class="py-3.5 px-4 sm:px-5"
                                >
                                    <div
                                        class="grid grid-cols-4 items-center gap-4"
                                    >
                                        <div class="flex items-center gap-3">
                                            <Skeleton
                                                class="w-9 h-9 rounded-full bg-zinc-100 shrink-0"
                                            />
                                            <div class="space-y-1.5">
                                                <Skeleton
                                                    class="h-3.5 w-32 bg-zinc-100"
                                                />
                                                <Skeleton
                                                    class="h-3 w-40 bg-zinc-100"
                                                />
                                            </div>
                                        </div>
                                        <Skeleton
                                            class="h-6 w-16 rounded-md bg-zinc-100"
                                        />
                                        <div class="flex justify-center">
                                            <Skeleton
                                                class="h-6 w-20 rounded-md bg-zinc-100"
                                            />
                                        </div>
                                        <div class="flex justify-end">
                                            <Skeleton
                                                class="h-7 w-28 rounded-md bg-zinc-100"
                                            />
                                        </div>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </template>

                        <!-- Empty State -->
                        <TableRow
                            v-else-if="userStore.users.length === 0"
                            class="hover:bg-transparent"
                        >
                            <TableCell
                                colspan="4"
                                class="py-14 px-4 sm:px-5 text-center"
                            >
                                <div
                                    class="max-w-xs mx-auto flex flex-col items-center"
                                >
                                    <div
                                        class="w-10 h-10 rounded-xl bg-zinc-100 text-zinc-500 flex items-center justify-center mb-3"
                                    >
                                        <Users class="w-5 h-5" />
                                    </div>
                                    <p class="text-xs font-bold text-[#0F1115]">
                                        No users found
                                    </p>
                                    <p
                                        class="text-[11px] text-zinc-500 mt-1 leading-relaxed"
                                    >
                                        Try another search term or filter tab,
                                        or add a new user account.
                                    </p>
                                    <Button
                                        type="button"
                                        size="sm"
                                        @click="openCreateModal"
                                        class="mt-4 h-8 px-3 rounded-lg bg-[#0F1115] hover:bg-zinc-800 text-white text-xs font-semibold gap-1.5 cursor-pointer"
                                    >
                                        <UserPlus class="w-3.5 h-3.5" />
                                        <span>Add User</span>
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <!-- User Rows -->
                        <TableRow
                            v-for="user in userStore.users"
                            :key="user.id"
                            class="group border-zinc-100 hover:bg-zinc-50/80 transition-colors"
                        >
                            <!-- 1. User Identity -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-left align-middle"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full border border-zinc-200/80 bg-zinc-100 text-[#0F1115] flex items-center justify-center text-xs font-bold shrink-0 select-none"
                                    >
                                        {{ getUserInitials(user) }}
                                    </div>
                                    <div>
                                        <div
                                            class="font-semibold text-[#0F1115] leading-tight"
                                        >
                                            {{ user.first_name }}
                                            {{ user.last_name }}
                                        </div>
                                        <div
                                            class="text-[11px] text-zinc-500 mt-0.5"
                                        >
                                            {{ user.email }}
                                        </div>
                                    </div>
                                </div>
                            </TableCell>

                            <!-- 2. Role Badge -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-left align-middle whitespace-nowrap"
                            >
                                <span
                                    :class="[
                                        'inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold capitalize border select-none',
                                        user.role?.slug === 'admin'
                                            ? 'bg-[#0F1115] text-white border-[#0F1115]'
                                            : 'bg-zinc-50 text-zinc-700 border-zinc-200/90',
                                    ]"
                                >
                                    {{ user.role?.slug || "staff" }}
                                </span>
                            </TableCell>

                            <!-- 3. Status Pill (Centered) -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-center align-middle whitespace-nowrap"
                            >
                                <span
                                    :class="[
                                        'inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold capitalize border select-none',
                                        user.status === 'active'
                                            ? 'bg-zinc-50 text-[#0F1115] border-zinc-200/90'
                                            : 'bg-[#F8313B]/[0.06] text-[#F8313B] border-[#F8313B]/20',
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'w-1.5 h-1.5 rounded-full shrink-0',
                                            user.status === 'active'
                                                ? 'bg-emerald-500'
                                                : 'bg-[#F8313B]',
                                        ]"
                                    />
                                    <span>{{ user.status }}</span>
                                </span>
                            </TableCell>

                            <!-- 4. Actions Cell -->
                            <!-- 4. Actions Cell -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-right align-middle whitespace-nowrap"
                            >
                                <div
                                    class="inline-flex items-center justify-end gap-1.5"
                                >
                                    <div
                                        class="inline-flex items-center h-7 rounded-md border border-zinc-200/90 bg-white divide-x divide-zinc-200/80 shadow-2xs shrink-0"
                                    >
                                        <!-- Edit -->
                                        <button
                                            type="button"
                                            @click="openEditModal(user)"
                                            title="Edit user account"
                                            class="inline-flex items-center justify-center gap-1.5 h-full px-2.5 text-[11px] font-semibold text-zinc-700 hover:text-[#0F1115] hover:bg-zinc-50 rounded-l-md transition-colors cursor-pointer"
                                        >
                                            <Pencil
                                                class="w-3 h-3 text-zinc-500 shrink-0"
                                            />
                                            <span>Edit</span>
                                        </button>

                                        <!-- Resend Temporary Password (only when active + password change still required + not self) -->
                                        <button
                                            v-if="
                                                user.status === 'active' &&
                                                user.must_change_password &&
                                                user.id !== loggedInUserId
                                            "
                                            type="button"
                                            :disabled="
                                                userStore.mutating ||
                                                resendingUserId === user.id ||
                                                togglingUserId === user.id
                                            "
                                            @click="
                                                handleResendTemporaryPassword(
                                                    user,
                                                )
                                            "
                                            title="Resend temporary password email"
                                            class="inline-flex items-center justify-center gap-1.5 h-full px-2.5 text-[11px] font-semibold text-amber-800 hover:text-amber-950 hover:bg-amber-50/80 transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none"
                                        >
                                            <Send
                                                class="w-3 h-3 text-amber-600 shrink-0"
                                            />
                                            <span>{{
                                                resendingUserId === user.id
                                                    ? "Sending..."
                                                    : "Resend Temp"
                                            }}</span>
                                        </button>

                                        <!-- Activate / Deactivate (always rightmost) -->
                                        <button
                                            type="button"
                                            :disabled="
                                                userStore.mutating ||
                                                togglingUserId === user.id ||
                                                resendingUserId === user.id ||
                                                user.id === loggedInUserId
                                            "
                                            @click="openStatusDialog(user)"
                                            :title="
                                                user.id === loggedInUserId
                                                    ? 'Cannot change your own active status'
                                                    : user.status === 'active'
                                                      ? 'Deactivate user'
                                                      : 'Activate user'
                                            "
                                            :class="[
                                                'inline-flex items-center justify-center gap-1.5 h-full px-2.5 text-[11px] font-semibold rounded-r-md transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none',
                                                user.status === 'active'
                                                    ? 'text-[#F8313B] hover:bg-[#F8313B]/[0.06]'
                                                    : 'text-emerald-700 hover:bg-emerald-50',
                                            ]"
                                        >
                                            <UserX
                                                v-if="user.status === 'active'"
                                                class="w-3 h-3 shrink-0"
                                            />
                                            <UserCheck
                                                v-else
                                                class="w-3 h-3 shrink-0"
                                            />
                                            <span
                                                v-if="
                                                    togglingUserId === user.id
                                                "
                                                >Updating...</span
                                            >
                                            <span v-else>
                                                {{
                                                    user.status === "active"
                                                        ? "Deactivate"
                                                        : "Activate"
                                                }}
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Footer + Pagination -->
            <TablePagination
                :current-page="currentPage"
                :last-page="lastPage"
                :total-items="totalItems"
                :range-start="rangeStart"
                :range-end="rangeEnd"
                :visible-pages="visiblePages"
                :disabled="isLoading"
                singular-label="user"
                plural-label="users"
                @prev="prevPage"
                @next="nextPage"
                @go-to="goToPage"
            />
        </Card>

        <!-- Toggle Status Confirmation AlertDialog -->
        <AlertDialog
            :open="isStatusDialogOpen"
            @update:open="handleStatusDialogOpenChange"
        >
            <AlertDialogContent class="sm:max-w-md">
                <AlertDialogHeader>
                    <AlertDialogTitle class="text-sm font-bold text-[#0F1115]">
                        {{
                            pendingToggleUser?.status === "active"
                                ? "Deactivate user account?"
                                : "Activate user account?"
                        }}
                    </AlertDialogTitle>
                    <AlertDialogDescription
                        class="text-xs text-zinc-500 leading-relaxed"
                    >
                        <template v-if="pendingToggleUser?.status === 'active'">
                            This will immediately revoke login access for
                            <span class="font-semibold text-[#0F1115]">
                                {{ pendingToggleUser?.first_name }}
                                {{ pendingToggleUser?.last_name }}
                            </span>
                            while keeping historical shift and audit records
                            intact.
                        </template>
                        <template v-else>
                            This will restore system login access for
                            <span class="font-semibold text-[#0F1115]">
                                {{ pendingToggleUser?.first_name }}
                                {{ pendingToggleUser?.last_name }}
                            </span>
                            .
                        </template>
                    </AlertDialogDescription>
                </AlertDialogHeader>

                <AlertDialogFooter class="mt-2 gap-2">
                    <AlertDialogCancel
                        :disabled="userStore.mutating"
                        @click="closeStatusDialog"
                        class="h-8 px-3 rounded-lg border border-zinc-200/90 bg-white text-xs font-semibold text-zinc-700 hover:bg-zinc-50 hover:text-[#0F1115] cursor-pointer disabled:opacity-40 disabled:pointer-events-none"
                    >
                        Cancel
                    </AlertDialogCancel>

                    <Button
                        type="button"
                        :disabled="userStore.mutating"
                        @click="confirmToggleStatus"
                        :class="[
                            'h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-40 disabled:pointer-events-none bg-[#F8313B] hover:bg-[#e0242e] text-white',
                        ]"
                    >
                        <span v-if="userStore.mutating">Updating...</span>
                        <span v-else>
                            {{
                                pendingToggleUser?.status === "active"
                                    ? "Deactivate Account"
                                    : "Activate Account"
                            }}
                        </span>
                    </Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <!-- Create / Edit User Modal -->
        <UserFormModal
            v-model:open="isFormModalOpen"
            :is-editing="isEditing"
            :initial-data="editingUserData"
            :loading="userStore.loading"
            :errors="userStore.errors"
            @submit="handleFormSubmit"
        />

        <!-- Created User Confirmation Dialog -->
        <Dialog v-model:open="showSuccessModal">
            <DialogContent class="sm:max-w-md">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center"
                    >
                        <Check class="w-4 h-4" />
                    </div>
                    <div>
                        <DialogTitle class="text-sm font-bold text-[#0F1115]">
                            User account created
                        </DialogTitle>
                        <DialogDescription class="text-xs text-zinc-500">
                            <template v-if="createdUserEmailSent">
                                Temporary credentials were emailed to
                                <span class="font-semibold text-[#0F1115]">{{
                                    createdUserName
                                }}</span>
                                .
                            </template>
                            <template v-else>
                                Account created for
                                <span class="font-semibold text-[#0F1115]">{{
                                    createdUserName
                                }}</span>
                                , but sending the temporary password email
                                failed. Check the alert banner above or resend
                                temporary credentials.
                            </template>
                        </DialogDescription>
                    </div>
                </div>
                <div class="flex justify-end mt-4">
                    <Button
                        type="button"
                        size="sm"
                        @click="showSuccessModal = false"
                        class="cursor-pointer"
                    >
                        Done
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, onBeforeUnmount } from "vue";
import { useUserStore } from "@/stores/userStore";
import { useAuthStore } from "@/stores/auth.js";
import UserFormModal from "../Components/UserFormModal.vue";
import StatusBanner from "../Components/StatusBanner.vue";
import TablePagination from "../Components/TablePagination.vue";
import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from "@/components/ui/dialog";
import {
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
} from "@/components/ui/table";
import {
    Search,
    RotateCcw,
    UserPlus,
    Users,
    Pencil,
    Send,
    UserX,
    UserCheck,
    Check,
    X,
} from "lucide-vue-next";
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
import { usePagination } from "@/composables/usePagination";
import debounce from "lodash.debounce";

const userStore = useUserStore();
const authStore = useAuthStore();

const filterTabs = [
    { value: "all", label: "All Users" },
    { value: "admin", label: "Admins" },
    { value: "staff", label: "Staff" },
    { value: "active", label: "Active" },
    { value: "deactivated", label: "Deactivated" },
];

const activeFilter = ref("all");
const searchQuery = ref("");
const isFormModalOpen = ref(false);
const isEditing = ref(false);
const currentUserId = ref(null);
const editingUserData = ref({});
const createdUserName = ref("");
const showSuccessModal = ref(false);
const successMessage = ref("");
const errorMessage = ref("");
const pendingToggleUser = ref(null);
const isStatusDialogOpen = ref(false);
const togglingUserId = ref(null);
const resendingUserId = ref(null);
const fallbackTempPassword = ref("");
const fallbackTargetEmail = ref("");
const copiedFallback = ref(false);
const createdUserEmailSent = ref(true);

const loggedInUserId = computed(() => authStore.user?.id ?? null);

const loadUsers = async (page = 1, searchKeyword = searchQuery.value) => {
    errorMessage.value = "";

    const filter = activeFilter.value;
    const roleParam = filter === "admin" || filter === "staff" ? filter : "";
    const statusParam =
        filter === "active" || filter === "deactivated" ? filter : "";

    const result = await userStore.fetchUsers(
        page,
        userStore.itemsPerPage,
        searchKeyword.trim(),
        roleParam,
        statusParam,
    );

    // Ignore intentional request cancellations caused by fast typing/filtering
    if (!result?.success && !result?.aborted) {
        errorMessage.value =
            result?.message || userStore.errors || "Failed to load users.";
    }
};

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
} = usePagination(userStore, loadUsers);

const debouncedSearch = debounce((targetQuery) => {
    loadUsers(1, targetQuery);
}, 500);

watch(activeFilter, () => {
    debouncedSearch.cancel();
    loadUsers(1);
});

watch(searchQuery, (newVal, oldVal) => {
    const currentText = newVal?.trim() || "";
    const previousText = oldVal?.trim() || "";

    if (currentText === previousText) {
        return;
    }

    debouncedSearch(currentText);
});

onBeforeUnmount(() => {
    debouncedSearch.cancel();
    if (userStore.currentAbortController) {
        userStore.currentAbortController.abort();
    }
});

const getUserInitials = (user) => {
    const first = user?.first_name?.[0] || "";
    const last = user?.last_name?.[0] || "";
    return `${first}${last}`.toUpperCase() || "U";
};

const handleResetFilters = async () => {
    debouncedSearch.cancel();
    clearFallbackPassword();
    activeFilter.value = "all";
    searchQuery.value = "";
    await loadUsers(1, "");
};

const openCreateModal = () => {
    isEditing.value = false;
    createdUserEmailSent.value = true;
    currentUserId.value = null;
    editingUserData.value = {
        first_name: "",
        last_name: "",
        email: "",
        role: "staff",
    };
    userStore.errors = null;
    isFormModalOpen.value = true;
};

const openEditModal = (user) => {
    isEditing.value = true;
    currentUserId.value = user.id;
    editingUserData.value = {
        first_name: user.first_name,
        last_name: user.last_name,
        email: user.email,
        role: user.role?.slug || "staff",
    };
    userStore.errors = null;
    isFormModalOpen.value = true;
};

const handleFormSubmit = async (payload) => {
    errorMessage.value = "";
    successMessage.value = "";
    const wasEditing = isEditing.value;

    const result = wasEditing
        ? await userStore.updateUser(currentUserId.value, payload)
        : await userStore.addUser(payload);

    if (result?.success) {
        isFormModalOpen.value = false;
        isEditing.value = false;
        currentUserId.value = null;

        if (!wasEditing) {
            createdUserName.value =
                `${payload.first_name} ${payload.last_name}`.trim();
            createdUserEmailSent.value = result.emailSent !== false;
            showSuccessModal.value = true;
        }

        await loadUsers(currentPage.value);

        if (!wasEditing && result.emailSent === false) {
            errorMessage.value =
                result.message ||
                "User created, but the temporary password email could not be sent.";
            successMessage.value = "";
        } else {
            successMessage.value =
                result.message ||
                (wasEditing
                    ? "User account updated successfully."
                    : "User account created successfully.");
        }

        return;
    }

    errorMessage.value =
        result?.message || userStore.errors || "Failed user operation.";
};

const handleResendTemporaryPassword = async (user) => {
    if (!user || user.status !== "active") return;

    errorMessage.value = "";
    successMessage.value = "";
    fallbackTempPassword.value = "";
    fallbackTargetEmail.value = "";
    resendingUserId.value = user.id;

    try {
        const result = await userStore.resendTemporaryPassword(user.id);

        if (!result?.success) {
            errorMessage.value =
                result?.message || "Unable to resend temporary password.";
            return;
        }

        if (result.emailSent) {
            successMessage.value =
                result.message || `Temporary password sent to ${user.email}.`;
        } else {
            fallbackTempPassword.value = result.temporaryPassword || "";
            fallbackTargetEmail.value = user.email;
            errorMessage.value =
                result.message ||
                "Email delivery failed. Use the one-time fallback password below.";
        }
    } finally {
        resendingUserId.value = null;
    }
};

const copyFallbackPassword = async () => {
    if (!fallbackTempPassword.value) return;

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(fallbackTempPassword.value);
            copiedFallback.value = true;
            return;
        }
    } catch {
        // Fall through to error message
    }

    errorMessage.value =
        "Could not copy automatically. Copy the temporary password manually.";
};

const clearFallbackPassword = () => {
    fallbackTempPassword.value = "";
    fallbackTargetEmail.value = "";
    copiedFallback.value = false;
};

const openStatusDialog = (user) => {
    if (!user || user.id === loggedInUserId.value) return;
    pendingToggleUser.value = user;
    isStatusDialogOpen.value = true;
};

const closeStatusDialog = () => {
    if (userStore.mutating) return;
    isStatusDialogOpen.value = false;
    pendingToggleUser.value = null;
};

const handleStatusDialogOpenChange = (open) => {
    if (!open && !userStore.mutating) {
        isStatusDialogOpen.value = false;
        pendingToggleUser.value = null;
    }
};

const confirmToggleStatus = async () => {
    const targetUser = pendingToggleUser.value;
    if (!targetUser) return;

    errorMessage.value = "";
    clearFallbackPassword();
    successMessage.value = "";
    togglingUserId.value = targetUser.id;

    try {
        const result = await userStore.toggleUserStatus(targetUser.id);

        if (result?.success) {
            isStatusDialogOpen.value = false;
            pendingToggleUser.value = null;
            successMessage.value =
                result.message || "User account status updated.";
            await loadUsers(currentPage.value);
            return;
        }

        isStatusDialogOpen.value = false;
        pendingToggleUser.value = null;
        errorMessage.value =
            result?.message ||
            userStore.errors ||
            "Unable to update user status.";
    } finally {
        togglingUserId.value = null;
    }
};

onMounted(() => {
    loadUsers(currentPage.value || 1);
});
</script>
