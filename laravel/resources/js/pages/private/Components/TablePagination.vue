<template>
    <div
        class="flex flex-col sm:flex-row items-center justify-between px-5 py-3.5 bg-zinc-50/60 border-t border-zinc-200/80 gap-3"
    >
        <!-- Left: Item Range Summary -->
        <div class="text-[11px] text-zinc-500 font-medium tabular-nums">
            <template v-if="totalItems > 0">
                Showing
                <span class="text-[#0F1115] font-semibold">{{
                    rangeStart
                }}</span>
                to
                <span class="text-[#0F1115] font-semibold">{{ rangeEnd }}</span>
                of
                <span class="text-[#0F1115] font-semibold">{{
                    totalItems
                }}</span>
                {{ totalItems === 1 ? singularLabel : pluralLabel }}
            </template>
            <template v-else>Showing 0 {{ pluralLabel }}</template>
        </div>

        <!-- Right: Page Controls (only shown when multiple pages exist) -->
        <div v-if="lastPage > 1" class="flex items-center gap-1.5">
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="disabled || currentPage <= 1"
                @click="emit('prev')"
                class="h-8 px-3 text-xs font-semibold cursor-pointer disabled:opacity-40 disabled:pointer-events-none"
            >
                Previous
            </Button>

            <Button
                v-for="page in visiblePages"
                :key="page"
                type="button"
                :variant="page === currentPage ? 'default' : 'outline'"
                size="sm"
                :disabled="disabled"
                @click="emit('go-to', page)"
                :class="[
                    'h-8 min-w-8 px-2.5 text-xs font-semibold tabular-nums cursor-pointer',
                    page === currentPage
                        ? 'bg-[#0F1115] text-white border-[#0F1115] hover:bg-zinc-800'
                        : 'bg-white text-zinc-700 hover:text-[#0F1115]',
                ]"
            >
                {{ page }}
            </Button>

            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="disabled || currentPage >= lastPage"
                @click="emit('next')"
                class="h-8 px-3 text-xs font-semibold cursor-pointer disabled:opacity-40 disabled:pointer-events-none"
            >
                Next
            </Button>
        </div>
    </div>
</template>

<script setup>
import { Button } from "@/components/ui/button";

defineProps({
    currentPage: {
        type: Number,
        required: true,
    },
    lastPage: {
        type: Number,
        required: true,
    },
    totalItems: {
        type: Number,
        required: true,
    },
    rangeStart: {
        type: Number,
        required: true,
    },
    rangeEnd: {
        type: Number,
        required: true,
    },
    visiblePages: {
        type: Array,
        default: () => [],
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    singularLabel: {
        type: String,
        default: "item",
    },
    pluralLabel: {
        type: String,
        default: "items",
    },
});

const emit = defineEmits(["prev", "next", "go-to"]);
</script>
