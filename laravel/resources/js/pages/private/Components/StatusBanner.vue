<template>
    <Transition
        enter-active-class="transition ease-out duration-150"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-1"
    >
        <div
            v-if="visible"
            :role="variant === 'error' ? 'alert' : 'status'"
            :aria-live="variant === 'error' ? 'assertive' : 'polite'"
            :class="[
                'flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-xs',
                variantClasses.container,
            ]"
        >
            <div class="flex items-start gap-2.5 min-w-0">
                <span
                    :class="[
                        'mt-1 w-2 h-2 rounded-full shrink-0',
                        variantClasses.dot,
                    ]"
                />

                <div class="min-w-0 space-y-0.5">
                    <p
                        v-if="title"
                        :class="[
                            'font-bold leading-snug',
                            variantClasses.title,
                        ]"
                    >
                        {{ title }}
                    </p>
                    <p
                        :class="[
                            'font-medium leading-relaxed',
                            variantClasses.text,
                        ]"
                    >
                        <slot>{{ message }}</slot>
                    </p>
                </div>
            </div>

            <button
                v-if="dismissible"
                type="button"
                @click="handleDismiss"
                aria-label="Dismiss message"
                :class="[
                    'transition-colors cursor-pointer shrink-0 p-0.5 rounded',
                    variantClasses.dismiss,
                ]"
            >
                <X class="w-4 h-4" />
            </button>
        </div>
    </Transition>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount } from "vue";
import { X } from "lucide-vue-next";

const props = defineProps({
    // "error" | "success" | "warning" | "info"
    variant: {
        type: String,
        default: "error",
        validator: (val) =>
            ["error", "success", "warning", "info"].includes(val),
    },
    title: {
        type: String,
        default: "",
    },
    message: {
        type: String,
        default: "",
    },
    // Increment or pass a timestamp/key to re-show even when message text is unchanged
    triggerKey: {
        type: [String, Number],
        default: 0,
    },
    dismissible: {
        type: Boolean,
        default: true,
    },
    // Optional auto-dismiss delay in milliseconds (0 = stay visible until dismissed or cleared)
    autoDismissMs: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(["dismiss"]);

const dismissed = ref(false);
let dismissTimer = null;

const clearDismissTimer = () => {
    if (dismissTimer) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
    }
};

const visible = computed(() => !dismissed.value && Boolean(props.message));

const variantClasses = computed(() => {
    if (props.variant === "success") {
        return {
            container: "border-emerald-200/90 bg-emerald-50/80 text-[#0F1115]",
            dot: "bg-emerald-500",
            title: "text-emerald-950",
            text: "text-emerald-900",
            dismiss: "text-emerald-700/70 hover:text-emerald-950",
        };
    }

    if (props.variant === "warning") {
        return {
            container: "border-amber-200/90 bg-amber-50/85 text-[#0F1115]",
            dot: "bg-amber-500",
            title: "text-amber-950",
            text: "text-amber-900",
            dismiss: "text-amber-700/70 hover:text-amber-950",
        };
    }

    if (props.variant === "info") {
        return {
            container: "border-slate-200/90 bg-slate-50/90 text-[#0F1115]",
            dot: "bg-slate-500",
            title: "text-slate-900",
            text: "text-slate-700",
            dismiss: "text-slate-600/70 hover:text-slate-900",
        };
    }

    return {
        container: "border-[#F8313B]/25 bg-[#F8313B]/[0.06] text-[#0F1115]",
        dot: "bg-[#F8313B]",
        title: "text-[#7f1d1d]",
        text: "text-[#991b1b]",
        dismiss: "text-[#991b1b]/70 hover:text-[#991b1b]",
    };
});

const handleDismiss = () => {
    clearDismissTimer();
    dismissed.value = true;
    emit("dismiss");
};

watch(
    [() => props.message, () => props.triggerKey],
    ([newMessage]) => {
        clearDismissTimer();
        dismissed.value = false;

        if (newMessage && props.autoDismissMs > 0) {
            dismissTimer = setTimeout(() => {
                dismissed.value = true;
                emit("dismiss");
            }, props.autoDismissMs);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearDismissTimer();
});
</script>
