<template>
    <div class="max-w-3xl mx-auto space-y-6 pb-8">
        <!-- Refined SaaS Page Header (No Back Button) -->
        <header
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-zinc-200/80"
        >
            <div class="flex items-center gap-3.5 min-w-0">
                <div
                    class="w-11 h-11 rounded-xl bg-[#0F1115] text-white flex items-center justify-center text-sm font-bold tracking-tight shrink-0 select-none shadow-2xs"
                >
                    {{ userInitials }}
                </div>

                <div class="min-w-0">
                    <p
                        class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400"
                    >
                        Account &amp; Credentials
                    </p>

                    <div class="flex items-center gap-2 flex-wrap mt-0.5">
                        <h1
                            class="text-lg sm:text-xl font-bold tracking-tight text-[#0F1115] truncate"
                        >
                            {{ fullName }}
                        </h1>

                        <span
                            :class="[
                                'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wider border',
                                roleSlug === 'admin'
                                    ? 'bg-[#F8313B]/10 text-[#F8313B] border-[#F8313B]/25'
                                    : 'bg-zinc-100 text-zinc-700 border-zinc-200/80',
                            ]"
                        >
                            <ShieldCheck class="w-3 h-3" />
                            <span>{{ roleSlug || "staff" }}</span>
                        </span>
                    </div>

                    <p class="text-xs text-zinc-500 truncate mt-0.5">
                        {{ authStore.user?.email || "—" }}
                    </p>
                </div>
            </div>
        </header>

        <!-- Unified Settings Surface -->
        <Card
            class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden divide-y divide-zinc-200/80"
        >
            <!-- Section 1: Account Profile (Split Left Label / Right Structured Metadata) -->
            <section class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-4 space-y-1">
                    <h2
                        class="text-xs font-bold uppercase tracking-wider text-[#0F1115]"
                    >
                        Account Details
                    </h2>
                    <p class="text-xs text-zinc-500 leading-relaxed">
                        Your personal operator identity and assigned workspace
                        access level.
                    </p>
                </div>

                <div class="md:col-span-8">
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-zinc-200/80 rounded-xl border border-zinc-200/80 bg-zinc-50/40 overflow-hidden"
                    >
                        <div class="p-3.5 space-y-3">
                            <div>
                                <p
                                    class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400"
                                >
                                    Full Name
                                </p>
                                <p
                                    class="text-xs font-semibold text-[#0F1115] mt-0.5"
                                >
                                    {{ fullName }}
                                </p>
                            </div>

                            <div class="pt-2.5 border-t border-zinc-200/70">
                                <p
                                    class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400"
                                >
                                    Email Address
                                </p>
                                <p
                                    class="text-xs font-medium text-[#0F1115] mt-0.5 break-all"
                                >
                                    {{ authStore.user?.email || "—" }}
                                </p>
                            </div>
                        </div>

                        <div class="p-3.5 space-y-3">
                            <div>
                                <p
                                    class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400"
                                >
                                    Role &amp; Permissions
                                </p>
                                <p
                                    class="text-xs font-semibold text-[#0F1115] capitalize mt-0.5"
                                >
                                    {{ roleLabel }}
                                </p>
                            </div>

                            <div class="pt-2.5 border-t border-zinc-200/70">
                                <p
                                    class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400"
                                >
                                    Session State
                                </p>
                                <p
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 mt-0.5"
                                >
                                    <span
                                        class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                                    />
                                    Authenticated
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 2: Password & Security (Split Left Label / Right Form) -->
            <section class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-4 space-y-1">
                    <h2
                        class="text-xs font-bold uppercase tracking-wider text-[#0F1115]"
                    >
                        Password &amp; Security
                    </h2>
                    <p class="text-xs text-zinc-500 leading-relaxed">
                        Choose a strong password with at least 8 characters to
                        secure your login.
                    </p>
                </div>

                <div class="md:col-span-8">
                    <!-- Feedback Banners -->
                    <div
                        v-if="successMessage"
                        class="mb-4 flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs"
                    >
                        <CheckCircle2
                            class="w-4 h-4 text-emerald-600 shrink-0"
                        />
                        <span class="font-medium">{{ successMessage }}</span>
                    </div>

                    <div
                        v-if="errorMessage"
                        role="alert"
                        class="mb-4 flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg bg-red-50/80 border border-red-200 text-red-800 text-xs"
                    >
                        <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
                        <span class="font-medium">{{ errorMessage }}</span>
                    </div>

                    <form
                        @submit.prevent="handleUpdatePassword"
                        class="space-y-4"
                    >
                        <!-- Current Password -->
                        <div>
                            <label
                                for="current_password"
                                class="block text-[11px] font-semibold text-zinc-700 mb-1.5"
                            >
                                Current Password
                            </label>
                            <div class="relative">
                                <Input
                                    id="current_password"
                                    :type="
                                        showCurrentPassword
                                            ? 'text'
                                            : 'password'
                                    "
                                    v-model="form.current_password"
                                    :disabled="authStore.loading"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="h-9 pr-9 bg-zinc-50/50 focus:bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                                />
                                <button
                                    type="button"
                                    @click="
                                        showCurrentPassword =
                                            !showCurrentPassword
                                    "
                                    :aria-label="
                                        showCurrentPassword
                                            ? 'Hide current password'
                                            : 'Show current password'
                                    "
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-[#0F1115] transition-colors cursor-pointer"
                                >
                                    <EyeOff
                                        v-if="showCurrentPassword"
                                        class="w-3.5 h-3.5"
                                    />
                                    <Eye v-else class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- New Password -->
                        <div>
                            <label
                                for="new_password"
                                class="block text-[11px] font-semibold text-zinc-700 mb-1.5"
                            >
                                New Password
                            </label>
                            <div class="relative">
                                <Input
                                    id="new_password"
                                    :type="
                                        showNewPassword ? 'text' : 'password'
                                    "
                                    v-model="form.password"
                                    :disabled="authStore.loading"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Minimum 8 characters"
                                    class="h-9 pr-9 bg-zinc-50/50 focus:bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                                />
                                <button
                                    type="button"
                                    @click="showNewPassword = !showNewPassword"
                                    :aria-label="
                                        showNewPassword
                                            ? 'Hide new password'
                                            : 'Show new password'
                                    "
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-[#0F1115] transition-colors cursor-pointer"
                                >
                                    <EyeOff
                                        v-if="showNewPassword"
                                        class="w-3.5 h-3.5"
                                    />
                                    <Eye v-else class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label
                                for="password_confirmation"
                                class="block text-[11px] font-semibold text-zinc-700 mb-1.5"
                            >
                                Confirm New Password
                            </label>
                            <div class="relative">
                                <Input
                                    id="password_confirmation"
                                    :type="
                                        showConfirmPassword
                                            ? 'text'
                                            : 'password'
                                    "
                                    v-model="form.password_confirmation"
                                    :disabled="authStore.loading"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Re-enter new password"
                                    class="h-9 pr-9 bg-zinc-50/50 focus:bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                                />
                                <button
                                    type="button"
                                    @click="
                                        showConfirmPassword =
                                            !showConfirmPassword
                                    "
                                    :aria-label="
                                        showConfirmPassword
                                            ? 'Hide confirm password'
                                            : 'Show confirm password'
                                    "
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-[#0F1115] transition-colors cursor-pointer"
                                >
                                    <EyeOff
                                        v-if="showConfirmPassword"
                                        class="w-3.5 h-3.5"
                                    />
                                    <Eye v-else class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- Anchored Action Bar -->
                        <div
                            class="pt-3 flex items-center justify-between gap-3 border-t border-zinc-100"
                        >
                            <span class="text-[11px] text-zinc-400">
                                Applies immediately across active sessions
                            </span>

                            <Button
                                type="submit"
                                size="sm"
                                :disabled="authStore.loading"
                                class="h-9 px-4 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 gap-1.5 transition-all cursor-pointer disabled:opacity-50 shrink-0"
                            >
                                <Loader2
                                    v-if="authStore.loading"
                                    class="w-3.5 h-3.5 animate-spin"
                                />
                                <Lock v-else class="w-3.5 h-3.5" />
                                <span>
                                    {{
                                        authStore.loading
                                            ? "Updating..."
                                            : "Update Password"
                                    }}
                                </span>
                            </Button>
                        </div>
                    </form>
                </div>
            </section>
        </Card>
    </div>
</template>

<script setup>
import { reactive, ref, computed } from "vue";
import { useAuthStore } from "@/stores/auth";
import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import {
    ShieldCheck,
    Lock,
    Eye,
    EyeOff,
    Loader2,
    CheckCircle2,
    AlertCircle,
} from "lucide-vue-next";

const authStore = useAuthStore();

const form = reactive({
    current_password: "",
    password: "",
    password_confirmation: "",
});

const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
const successMessage = ref(null);
const errorMessage = ref(null);

const roleSlug = computed(() => authStore.user?.role?.slug || "");

const roleLabel = computed(() => {
    if (authStore.user?.role?.name) return authStore.user.role.name;
    return roleSlug.value === "admin" ? "Administrator" : "Front-Desk Staff";
});

const fullName = computed(() => {
    const user = authStore.user;
    const combined = [user?.first_name, user?.last_name]
        .filter(Boolean)
        .join(" ")
        .trim();
    return combined || user?.name || "User";
});

const userInitials = computed(() => {
    const user = authStore.user;
    if (user?.first_name || user?.last_name) {
        return `${user?.first_name?.[0] || ""}${user?.last_name?.[0] || ""}`.toUpperCase();
    }
    const parts = (user?.name || "U").trim().split(/\s+/);
    return `${parts[0]?.[0] || ""}${parts[1]?.[0] || ""}`.toUpperCase() || "U";
});

const handleUpdatePassword = async () => {
    successMessage.value = null;
    errorMessage.value = null;

    if (form.password !== form.password_confirmation) {
        errorMessage.value = "New password and confirmation do not match.";
        return;
    }

    const result = await authStore.updatePassword(form);

    if (result?.success) {
        successMessage.value = "Password updated successfully.";
        form.current_password = "";
        form.password = "";
        form.password_confirmation = "";
        showCurrentPassword.value = false;
        showNewPassword.value = false;
        showConfirmPassword.value = false;
    } else {
        errorMessage.value =
            typeof result?.message === "string"
                ? result.message
                : "Failed to update password.";
    }
};
</script>
