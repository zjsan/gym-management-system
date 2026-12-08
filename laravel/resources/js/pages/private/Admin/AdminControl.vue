<template>
    <div class="space-y-5">
        <!-- Page Header -->
        <header
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-zinc-200/80"
        >
            <div>
                <h1
                    class="text-xl sm:text-2xl font-bold tracking-tight text-[#0F1115]"
                >
                    User &amp; Access Control
                </h1>
                <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                    Create staff or admin accounts, update roles, and manage
                    access status.
                </p>
            </div>

            <div
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200/80 text-xs font-semibold text-zinc-700 tabular-nums self-start sm:self-auto"
            >
                <Users class="w-3.5 h-3.5 text-zinc-400" />
                <span>{{ userStore.users.length }} Total Users</span>
            </div>
        </header>

        <!-- Inline Status Banner -->
        <div
            v-if="feedbackMessage"
            :class="[
                'flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border text-xs font-medium',
                feedbackType === 'error'
                    ? 'bg-red-50/80 border-red-200 text-red-800'
                    : 'bg-emerald-50 border-emerald-200/80 text-emerald-800',
            ]"
        >
            <div class="flex items-center gap-2">
                <AlertCircle
                    v-if="feedbackType === 'error'"
                    class="w-4 h-4 text-red-600 shrink-0"
                />
                <CheckCircle2
                    v-else
                    class="w-4 h-4 text-emerald-600 shrink-0"
                />
                <span>{{ feedbackMessage }}</span>
            </div>
            <button
                type="button"
                @click="feedbackMessage = ''"
                aria-label="Dismiss notification"
                class="text-current/60 hover:text-current cursor-pointer"
            >
                <X class="w-3.5 h-3.5" />
            </button>
        </div>

        <!-- Main 12-Column Split (4-Col Form / 8-Col Directory Table) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Create / Edit User Form Card -->
            <Card
                class="lg:col-span-4 bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden lg:sticky lg:top-5"
            >
                <div
                    class="px-5 py-4 border-b border-zinc-200/80 bg-zinc-50/40 flex items-center justify-between gap-2"
                >
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-8 h-8 rounded-lg bg-zinc-100 text-[#0F1115] flex items-center justify-center shrink-0"
                        >
                            <UserCog v-if="isEditing" class="w-4 h-4" />
                            <UserPlus v-else class="w-4 h-4" />
                        </div>
                        <div>
                            <h2
                                class="text-sm font-bold tracking-tight text-[#0F1115]"
                            >
                                {{ isEditing ? "Edit User" : "Create User" }}
                            </h2>
                            <p class="text-[11px] text-zinc-500">
                                {{
                                    isEditing
                                        ? "Update profile details or role"
                                        : "Invite a new operator via email"
                                }}
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="isEditing"
                        type="button"
                        @click="resetForm"
                        class="text-xs font-semibold text-zinc-500 hover:text-[#0F1115] transition-colors cursor-pointer"
                    >
                        Cancel
                    </button>
                </div>

                <form @submit.prevent="handleSubmit" class="p-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label
                                for="first_name"
                                class="block text-[11px] font-semibold uppercase tracking-wider text-zinc-500 mb-1.5"
                            >
                                First Name
                            </label>
                            <Input
                                id="first_name"
                                v-model="form.first_name"
                                type="text"
                                required
                                :disabled="userStore.loading"
                                placeholder="Juan"
                                class="h-9 bg-zinc-50/50 focus:bg-white border-zinc-200/90 text-xs text-[#0F1115] focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                            />
                        </div>

                        <div>
                            <label
                                for="last_name"
                                class="block text-[11px] font-semibold uppercase tracking-wider text-zinc-500 mb-1.5"
                            >
                                Last Name
                            </label>
                            <Input
                                id="last_name"
                                v-model="form.last_name"
                                type="text"
                                required
                                :disabled="userStore.loading"
                                placeholder="Dela Cruz"
                                class="h-9 bg-zinc-50/50 focus:bg-white border-zinc-200/90 text-xs text-[#0F1115] focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                            />
                        </div>
                    </div>

                    <div>
                        <label
                            for="email"
                            class="block text-[11px] font-semibold uppercase tracking-wider text-zinc-500 mb-1.5"
                        >
                            Email Address
                        </label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            :disabled="userStore.loading"
                            placeholder="staff@gym.com"
                            :class="[
                                'h-9 bg-zinc-50/50 focus:bg-white text-xs text-[#0F1115] focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]',
                                userStore.errors?.email
                                    ? 'border-red-400 focus-visible:border-red-500'
                                    : 'border-zinc-200/90',
                            ]"
                        />
                        <p
                            v-if="userStore.errors?.email"
                            class="text-[11px] font-medium text-red-600 mt-1"
                        >
                            {{ userStore.errors.email[0] }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="role"
                            class="block text-[11px] font-semibold uppercase tracking-wider text-zinc-500 mb-1.5"
                        >
                            System Role
                        </label>
                        <select
                            id="role"
                            v-model="form.role"
                            :disabled="userStore.loading"
                            class="h-9 w-full px-3 rounded-lg bg-zinc-50/50 focus:bg-white border border-zinc-200/90 text-xs font-medium text-[#0F1115] focus:outline-none focus:ring-2 focus:ring-[#F8313B]/20 focus:border-[#F8313B] cursor-pointer"
                        >
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div
                        v-if="
                            userStore.errors &&
                            typeof userStore.errors === 'string'
                        "
                        class="text-xs font-medium text-red-600"
                    >
                        {{ userStore.errors }}
                    </div>

                    <div
                        class="pt-3 border-t border-zinc-100 flex items-center justify-end gap-2"
                    >
                        <Button
                            v-if="isEditing"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="resetForm"
                            :disabled="userStore.loading"
                            class="h-9 px-3 rounded-lg border-zinc-200/90 bg-white text-xs font-semibold text-zinc-700 cursor-pointer"
                        >
                            Cancel
                        </Button>

                        <Button
                            type="submit"
                            size="sm"
                            :disabled="userStore.loading"
                            class="h-9 px-4 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 gap-1.5 transition-all cursor-pointer disabled:opacity-50"
                        >
                            <Loader2
                                v-if="userStore.loading"
                                class="w-3.5 h-3.5 animate-spin"
                            />
                            <Save v-else class="w-3.5 h-3.5" />
                            <span>
                                {{
                                    userStore.loading
                                        ? "Saving..."
                                        : isEditing
                                          ? "Update User"
                                          : "Create User"
                                }}
                            </span>
                        </Button>
                    </div>
                </form>
            </Card>

            <!-- Users Directory Table Card -->
            <Card
                class="lg:col-span-8 bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
            >
                <div class="w-full overflow-x-auto">
                    <Table
                        class="w-full min-w-[680px] table-fixed text-xs border-collapse"
                    >
                        <colgroup>
                            <col class="w-[40%]" />
                            <col class="w-[16%]" />
                            <col class="w-[16%]" />
                            <col class="w-[28%]" />
                        </colgroup>

                        <TableHeader
                            class="bg-zinc-50/70 border-b border-zinc-200/80 [&_tr]:border-b-0"
                        >
                            <TableRow class="hover:bg-transparent border-none">
                                <TableHead
                                    class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500"
                                >
                                    User
                                </TableHead>
                                <TableHead
                                    class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500"
                                >
                                    Role
                                </TableHead>
                                <TableHead
                                    class="h-10 py-2.5 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500"
                                >
                                    Status
                                </TableHead>
                                <TableHead
                                    class="h-10 py-2.5 px-4 sm:px-5 text-right text-[11px] font-semibold uppercase tracking-wider text-zinc-500"
                                >
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody
                            class="divide-y divide-zinc-100 [&_tr:last-child]:border-0"
                        >
                            <template
                                v-if="
                                    userStore.loading &&
                                    userStore.users.length === 0
                                "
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
                                            <Skeleton
                                                class="h-4 w-36 bg-zinc-100"
                                            />
                                            <Skeleton
                                                class="h-5 w-14 rounded-md bg-zinc-100"
                                            />
                                            <Skeleton
                                                class="h-5 w-16 rounded-md bg-zinc-100"
                                            />
                                            <Skeleton
                                                class="h-4 w-24 ml-auto bg-zinc-100"
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </template>

                            <TableRow
                                v-else-if="userStore.users.length === 0"
                                class="hover:bg-transparent"
                            >
                                <TableCell
                                    colspan="4"
                                    class="py-12 px-5 text-center text-zinc-500 text-xs"
                                >
                                    No system users found.
                                </TableCell>
                            </TableRow>

                            <TableRow
                                v-else
                                v-for="user in userStore.users"
                                :key="user.id"
                                :class="[
                                    'border-zinc-100 transition-colors',
                                    currentUserId === user.id
                                        ? 'bg-zinc-50/90'
                                        : 'hover:bg-zinc-50/70',
                                ]"
                            >
                                <TableCell class="py-3.5 px-4 sm:px-5 truncate">
                                    <div
                                        class="font-semibold text-[#0F1115] truncate"
                                    >
                                        {{ user.first_name }}
                                        {{ user.last_name }}
                                    </div>
                                    <div
                                        class="text-[11px] text-zinc-500 truncate mt-0.5"
                                    >
                                        {{ user.email }}
                                    </div>
                                </TableCell>

                                <TableCell
                                    class="py-3.5 px-4 sm:px-5 whitespace-nowrap"
                                >
                                    <span
                                        :class="[
                                            'inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold capitalize border',
                                            user.role?.slug === 'admin'
                                                ? 'bg-[#F8313B]/10 text-[#F8313B] border-[#F8313B]/25'
                                                : 'bg-zinc-100 text-zinc-700 border-zinc-200/80',
                                        ]"
                                    >
                                        {{ user.role?.slug || "staff" }}
                                    </span>
                                </TableCell>

                                <TableCell
                                    class="py-3.5 px-4 sm:px-5 whitespace-nowrap"
                                >
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold capitalize border',
                                            user.status === 'active'
                                                ? 'bg-emerald-50/80 text-emerald-700 border-emerald-200/80'
                                                : 'bg-zinc-100 text-zinc-500 border-zinc-200/70',
                                        ]"
                                    >
                                        <span
                                            :class="[
                                                'w-1.5 h-1.5 rounded-full',
                                                user.status === 'active'
                                                    ? 'bg-emerald-500'
                                                    : 'bg-zinc-400',
                                            ]"
                                        />
                                        {{ user.status }}
                                    </span>
                                </TableCell>

                                <TableCell
                                    class="py-3.5 px-4 sm:px-5 text-right whitespace-nowrap"
                                >
                                    <div
                                        class="inline-flex items-center justify-end gap-3"
                                    >
                                        <button
                                            type="button"
                                            @click="editUser(user)"
                                            class="text-xs font-semibold text-zinc-700 hover:text-[#0F1115] transition-colors cursor-pointer"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            type="button"
                                            @click="handleToggleStatus(user.id)"
                                            :class="[
                                                'text-xs font-semibold transition-colors cursor-pointer',
                                                user.status === 'active'
                                                    ? 'text-[#F8313B] hover:text-[#d6222b]'
                                                    : 'text-emerald-700 hover:text-emerald-900',
                                            ]"
                                        >
                                            {{
                                                user.status === "active"
                                                    ? "Deactivate"
                                                    : "Activate"
                                            }}
                                        </button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </Card>
        </div>

        <!-- Created User Confirmation Modal -->
        <div
            v-if="showSuccessModal"
            @click.self="showSuccessModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <div
                class="bg-white border border-zinc-200/90 rounded-2xl shadow-xl max-w-md w-full p-6 text-[#0F1115]"
            >
                <div class="text-center">
                    <div
                        class="mx-auto flex items-center justify-center h-11 w-11 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 mb-3.5"
                    >
                        <CheckCircle2 class="w-5 h-5" />
                    </div>
                    <h3 class="text-base font-bold tracking-tight">
                        User Created Successfully
                    </h3>
                    <p class="text-xs text-zinc-500 mt-1.5 leading-relaxed">
                        An account has been created for
                        <strong class="font-semibold text-[#0F1115]">{{
                            createdUserName
                        }}</strong>
                        ({{ createdUserEmail }}). A temporary password has been
                        dispatched to their inbox.
                    </p>
                </div>

                <div class="mt-5">
                    <Button
                        type="button"
                        @click="showSuccessModal = false"
                        class="w-full h-9 rounded-lg bg-[#0F1115] hover:bg-zinc-800 text-white text-xs font-bold cursor-pointer"
                    >
                        Done
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useUserStore } from "@/stores/userStore";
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
    Users,
    UserPlus,
    UserCog,
    Save,
    Loader2,
    CheckCircle2,
    AlertCircle,
    X,
} from "lucide-vue-next";

const userStore = useUserStore();

const initialState = {
    first_name: "",
    last_name: "",
    email: "",
    role: "staff",
};

const isEditing = ref(false);
const currentUserId = ref(null);
const createdUserName = ref("");
const createdUserEmail = ref("");
const showSuccessModal = ref(false);
const feedbackMessage = ref("");
const feedbackType = ref("success");

const form = ref({ ...initialState });

const setFeedback = (message, type = "success") => {
    feedbackMessage.value = message;
    feedbackType.value = type;
};

const editUser = (user) => {
    isEditing.value = true;
    currentUserId.value = user.id;
    feedbackMessage.value = "";
    userStore.errors = null;

    form.value = {
        first_name: user.first_name || "",
        last_name: user.last_name || "",
        email: user.email || "",
        role: user.role?.slug || "staff",
    };
};

const resetForm = () => {
    isEditing.value = false;
    currentUserId.value = null;
    form.value = { ...initialState };
    userStore.errors = null;
};

const handleSubmit = async () => {
    feedbackMessage.value = "";
    const wasEditing = isEditing.value;
    const submittedName =
        `${form.value.first_name} ${form.value.last_name}`.trim();
    const submittedEmail = form.value.email.trim();

    try {
        if (wasEditing) {
            const result = await userStore.updateUser(
                currentUserId.value,
                form.value,
            );
            if (result?.success) {
                setFeedback("User details updated successfully.", "success");
                resetForm();
            } else {
                setFeedback(
                    result?.message || "Failed to update user.",
                    "error",
                );
            }
        } else {
            const result = await userStore.addUser(form.value);
            if (result?.success) {
                createdUserName.value = submittedName;
                createdUserEmail.value = submittedEmail;
                showSuccessModal.value = true;
                resetForm();
            } else {
                setFeedback(
                    result?.message || "Failed to create user.",
                    "error",
                );
            }
        }
    } catch (error) {
        console.error("Failed operation:", error);
        setFeedback("An unexpected error occurred while saving.", "error");
    }
};

const handleToggleStatus = async (id) => {
    feedbackMessage.value = "";
    const result = await userStore.toggleUserStatus(id);
    if (result && result.success === false) {
        setFeedback(result.message || "Unable to change user status.", "error");
    }
};

onMounted(() => {
    userStore.fetchUsers();
});
</script>
