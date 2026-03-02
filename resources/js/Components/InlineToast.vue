<script setup>
defineProps({
    visible: {
        type: Boolean,
        default: false,
    },
    type: {
        type: String,
        default: 'success',
    },
    message: {
        type: String,
        default: '',
    },
    dismissible: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['close']);
</script>

<template>
    <Transition name="inline-toast">
        <div
            v-if="visible"
            class="fixed right-4 top-4 z-50 rounded-lg border px-3 py-2 pr-8 text-xs font-semibold shadow"
            :class="type === 'success' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-red-300 bg-red-50 text-red-700'"
        >
            {{ message }}
            <button
                v-if="dismissible"
                type="button"
                class="absolute right-2 top-1.5 text-sm leading-none opacity-70 transition hover:opacity-100"
                aria-label="Dismiss toast"
                @click="$emit('close')"
            >
                ×
            </button>
        </div>
    </Transition>
</template>

<style scoped>
.inline-toast-enter-active,
.inline-toast-leave-active {
    transition: opacity 180ms ease, transform 180ms ease;
}

.inline-toast-enter-from,
.inline-toast-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

.inline-toast-enter-to,
.inline-toast-leave-from {
    opacity: 1;
    transform: translateY(0);
}
</style>
