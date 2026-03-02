<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
    ? 'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-semibold leading-5 text-amber-600 nav-active-gold-pulse dark:text-amber-300 focus:outline-none transition duration-200 ease-in-out'
        : 'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-semibold leading-5 text-emerald-700 hover:text-emerald-800 dark:text-emerald-200 dark:hover:text-emerald-100 focus:outline-none transition duration-200 ease-in-out',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>

<style scoped>
@keyframes navGoldPulse {
    0% {
        text-shadow: 0 0 0 rgba(245, 158, 11, 0.06);
        transform: scale(1);
    }

    50% {
        text-shadow: 0 0 10px rgba(245, 158, 11, 0.75), 0 0 16px rgba(245, 158, 11, 0.5);
        transform: scale(1.01);
    }

    100% {
        text-shadow: 0 0 0 rgba(245, 158, 11, 0.06);
        transform: scale(1);
    }
}

.nav-active-gold-pulse {
    animation: navGoldPulse 2.6s ease-in-out infinite;
}
</style>
