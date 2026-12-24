<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent
            class="w-[calc(100vw-1.5rem)] sm:max-w-[480px] max-h-[90dvh] flex flex-col bg-white border border-zinc-200 rounded-xl p-0 shadow-xl overflow-hidden"
        >
            <!-- Pinned Modal Header -->
            <DialogHeader
                class="px-5 sm:px-6 py-4 border-b border-zinc-200/80 bg-white text-left shrink-0"
            >
                <div class="flex items-center gap-3 pr-7">
                    <div
                        class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 bg-zinc-100 text-zinc-700 border border-zinc-200/80"
                    >
                        <UserCog v-if="isEditing" class="w-4 h-4" />
                        <UserPlus v-else class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <DialogTitle
                            class="text-[15px] font-semibold tracking-tight text-zinc-900 truncate"
                        >
                            {{ isEditing ? "Edit User" : "Create New User" }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-zinc-500 mt-0.5 line-clamp-1"
                        >
                            {{
                                isEditing
                                    ? "Update operator account details and system role."
                                    : "Provision an account and email a temporary password."
                            }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Scrollable Form Body -->
            <form
                id="user-form-modal-form"
                @submit.prevent="handleSubmit"
                class="flex-1 overflow-y-auto px-5 sm:px-6 py-5 space-y-4"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="space-y-1.5">
                        <label
                            for="user-first-name"
                            class="block text-xs font-medium text-zinc-700"
                        >
                            First Name
                        </label>
                        <Input
                            id="user-first-name"
                            v-model="localForm.first_name"
                            autocomplete="given-name"
                            placeholder="First name"
                            required
                            :aria-invalid="Boolean(errors?.first_name?.length)"
                            :class="[
                                'h-9 bg-white text-xs text-zinc-900 placeholder:text-zinc-400 focus-visible:ring-2 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]',
                                errors?.first_name?.length
                                    ? 'border-red-500 focus-visible:border-red-500 focus-visible:ring-red-500/20'
                                    : 'border-zinc-200',
                            ]"
                        />
                        <p
                            v-if="errors?.first_name?.length"
                            class="text-[11px] font-medium text-red-600"
                        >
                            {{ errors.first_name[0] }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="user-last-name"
                            class="block text-xs font-medium text-zinc-700"
                        >
                            Last Name
                        </label>
                        <Input
                            id="user-last-name"
                            v-model="localForm.last_name"
                            autocomplete="family-name"
                            placeholder="Last name"
                            required
                            :aria-invalid="Boolean(errors?.last_name?.length)"
                            :class="[
                                'h-9 bg-white text-xs text-zinc-900 placeholder:text-zinc-400 focus-visible:ring-2 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]',
                                errors?.last_name?.length
                                    ? 'border-red-500 focus-visible:border-red-500 focus-visible:ring-red-500/20'
                                    : 'border-zinc-200',
                            ]"
                        />
                        <p
                            v-if="errors?.last_name?.length"
                            class="text-[11px] font-medium text-red-600"
                        >
                            {{ errors.last_name[0] }}
                        </p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="user-email"
                        class="block text-xs font-medium text-zinc-700"
                    >
                        Email Address
                    </label>
                    <Input
                        id="user-email"
                        v-model="localForm.email"
                        type="email"
                        autocomplete="email"
                        placeholder="staff@example.com"
                        required
                        :aria-invalid="Boolean(errors?.email?.length)"
                        :class="[
                            'h-9 bg-white text-xs text-zinc-900 placeholder:text-zinc-400 focus-visible:ring-2 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]',
                            errors?.email?.length
                                ? 'border-red-500 focus-visible:border-red-500 focus-visible:ring-red-500/20'
                                : 'border-zinc-200',
                        ]"
                    />
                    <p
                        v-if="errors?.email?.length"
                        class="text-[11px] font-medium text-red-600"
                    >
                        {{ errors.email[0] }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="user-role"
                        class="block text-xs font-medium text-zinc-700"
                    >
                        System Role
                    </label>
                    <select
                        id="user-role"
                        v-model="localForm.role"
                        :aria-invalid="Boolean(errors?.role?.length)"
                        :class="[
                            'w-full h-9 px-3 rounded-md bg-white border text-xs text-zinc-900 transition-colors focus:outline-none focus:ring-2 focus:ring-[#F8313B]/20 focus:border-[#F8313B] cursor-pointer',
                            errors?.role?.length
                                ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20'
                                : 'border-zinc-200',
                        ]"
                    >
                        <option value="staff">Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                    <p
                        v-if="errors?.role?.length"
                        class="text-[11px] font-medium text-red-600"
                    >
                        {{ errors.role[0] }}
                    </p>
                </div>

                <p
                    v-if="typeof errors === 'string' && errors"
                    class="text-[11px] font-medium text-red-600"
                >
                    {{ errors }}
                </p>
            </form>

            <!-- Pinned Modal Footer -->
            <DialogFooter
                class="px-5 sm:px-6 py-3.5 bg-zinc-50 border-t border-zinc-200/80 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 shrink-0"
            >
                <Button
                    type="button"
                    variant="outline"
                    :disabled="loading"
                    @click="handleOpenChange(false)"
                    class="w-full sm:w-auto h-9 px-4 rounded-lg border-zinc-200 bg-white hover:bg-zinc-100/70 text-xs font-medium text-zinc-700 cursor-pointer"
                >
                    Cancel
                </Button>
                <Button
                    type="submit"
                    form="user-form-modal-form"
                    :disabled="loading"
                    class="w-full sm:w-auto h-9 px-4 rounded-lg bg-[#F8313B] hover:bg-[#df202a] active:scale-[0.99] text-white text-xs font-medium shadow-xs transition-all cursor-pointer"
                >
                    <Loader2
                        v-if="loading"
                        class="w-3.5 h-3.5 mr-1.5 animate-spin"
                    />
                    {{
                        loading
                            ? "Saving..."
                            : isEditing
                              ? "Save Changes"
                              : "Create User"
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup>
import { reactive, watch } from "vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { UserPlus, UserCog, Loader2 } from "lucide-vue-next";

const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },
    isEditing: {
        type: Boolean,
        default: false,
    },
    initialData: {
        type: Object,
        default: () => ({}),
    },
    loading: {
        type: Boolean,
        default: false,
    },
    errors: {
        type: [Object, String, null],
        default: null,
    },
});

const emit = defineEmits(["update:open", "submit"]);

const createEmptyForm = () => ({
    first_name: "",
    last_name: "",
    email: "",
    role: "staff",
});

const localForm = reactive(createEmptyForm());

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            Object.assign(
                localForm,
                createEmptyForm(),
                props.initialData || {},
            );
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    emit("submit", { ...localForm });
};

const handleOpenChange = (value) => {
    if (props.loading) return;
    emit("update:open", value);
};
</script>
