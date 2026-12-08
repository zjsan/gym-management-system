<template>
    <div class="space-y-5">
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
                            filteredUsers.length
                        }}</strong>
                        {{ filteredUsers.length === 1 ? "user" : "users" }}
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
                            class="pl-8.5 pr-8 h-9 bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                        />
                        <button
                            v-if="searchQuery || activeFilter !== 'all'"
                            type="button"
                            @click="handleResetFilters"
                            title="Clear search and filters"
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
                            v-else-if="filteredUsers.length === 0"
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
                            v-for="user in filteredUsers"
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
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-right align-middle whitespace-nowrap"
                            >
                                <div
                                    class="inline-flex items-center justify-end gap-1.5"
                                >
                                    <div
                                        class="inline-flex items-center h-7 rounded-md border border-zinc-200/90 bg-white divide-x divide-zinc-200/80 shadow-2xs shrink-0"
                                    >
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

                                        <button
                                            type="button"
                                            :disabled="userStore.loading"
                                            @click="handleToggleStatus(user.id)"
                                            :title="
                                                user.status === 'active'
                                                    ? 'Deactivate user'
                                                    : 'Activate user'
                                            "
                                            :class="[
                                                'inline-flex items-center justify-center h-full px-2.5 text-[11px] font-semibold rounded-r-md transition-colors cursor-pointer disabled:opacity-50',
                                                user.status === 'active'
                                                    ? 'text-[#F8313B] hover:bg-[#F8313B]/[0.06]'
                                                    : 'text-emerald-700 hover:bg-emerald-50',
                                            ]"
                                        >
                                            {{
                                                user.status === "active"
                                                    ? "Deactivate"
                                                    : "Activate"
                                            }}
                                        </button>
                                    </div>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Footer -->
            <div
                class="flex flex-col sm:flex-row items-center justify-between px-5 py-3.5 bg-zinc-50/60 border-t border-zinc-200/80 gap-3"
            >
                <div class="text-[11px] text-zinc-500 font-medium tabular-nums">
                    Showing
                    <span class="text-[#0F1115] font-semibold">{{
                        filteredUsers.length > 0 ? 1 : 0
                    }}</span>
                    to
                    <span class="text-[#0F1115] font-semibold">{{
                        filteredUsers.length
                    }}</span>
                    of
                    <span class="text-[#0F1115] font-semibold">{{
                        userStore.users.length
                    }}</span>
                    entries
                </div>
            </div>
        </Card>

        <!-- Create / Edit User Modal -->
        <UserFormModal
            v-model:open="isFormModalOpen"
            :is-editing="isEditing"
            :initial-data="editingUserData"
            :loading="userStore.loading"
            :errors="userStore.errors"
            @submit="handleFormSubmit"
        />

        <!-- New User Created Confirmation Dialog -->
        <Dialog
            :open="showSuccessModal"
            @update:open="showSuccessModal = $event"
        >
            <DialogContent
                class="w-[calc(100vw-1.5rem)] sm:max-w-[400px] bg-white border border-zinc-200 rounded-xl p-6 shadow-xl text-center"
            >
                <div
                    class="mx-auto flex items-center justify-center h-11 w-11 rounded-xl bg-emerald-50 text-emerald-600 mb-3"
                >
                    <Check class="w-5 h-5" />
                </div>

                <DialogTitle class="text-sm font-bold text-[#0F1115]">
                    User Created Successfully
                </DialogTitle>

                <DialogDescription
                    class="text-xs text-zinc-500 mt-1.5 leading-relaxed"
                >
                    An account was created for
                    <strong class="text-[#0F1115]">{{ createdUserName }}</strong
                    >. A temporary password has been sent to their email
                    address.
                </DialogDescription>

                <div class="mt-5">
                    <Button
                        type="button"
                        size="sm"
                        @click="showSuccessModal = false"
                        class="w-full h-9 rounded-lg bg-[#0F1115] hover:bg-zinc-800 text-white text-xs font-bold cursor-pointer"
                    >
                        Done
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useUserStore } from "@/stores/userStore";
import UserFormModal from "../Components/UserFormModal.vue";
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
    Check,
    X,
} from "lucide-vue-next";

const userStore = useUserStore();

const filterTabs = [
    { value: "all", label: "All Users" },
    { value: "admin", label: "Admins" },
    { value: "staff", label: "Staff" },
    { value: "active", label: "Active" },
    { value: "inactive", label: "Inactive" },
];

const activeFilter = ref("all");
const searchQuery = ref("");
const isFormModalOpen = ref(false);
const isEditing = ref(false);
const currentUserId = ref(null);
const editingUserData = ref({});
const createdUserName = ref("");
const showSuccessModal = ref(false);

const filteredUsers = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return (userStore.users || []).filter((user) => {
        const roleSlug = user.role?.slug || "staff";
        const statusSlug = user.status || "active";

        const matchesTab =
            activeFilter.value === "all" ||
            roleSlug === activeFilter.value ||
            statusSlug === activeFilter.value;

        if (!matchesTab) return false;
        if (!query) return true;

        const fullName =
            `${user.first_name || ""} ${user.last_name || ""}`.toLowerCase();
        const email = (user.email || "").toLowerCase();
        return fullName.includes(query) || email.includes(query);
    });
});

const getUserInitials = (user) => {
    const first = user?.first_name?.[0] || "";
    const last = user?.last_name?.[0] || "";
    return `${first}${last}`.toUpperCase() || "U";
};

const handleResetFilters = () => {
    activeFilter.value = "all";
    searchQuery.value = "";
};

const openCreateModal = () => {
    isEditing.value = false;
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
    try {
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
                showSuccessModal.value = true;
            }
        }
    } catch (error) {
        console.error("Failed operation:", error);
    }
};

const handleToggleStatus = async (id) => {
    await userStore.toggleUserStatus(id);
};

onMounted(() => {
    userStore.fetchUsers();
});
</script>
