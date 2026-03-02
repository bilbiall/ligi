<script setup>
defineProps({
    className: {
        type: String,
        default: 'h-10 w-10',
    },
});
</script>

<template>
    <img
        :class="`${className} object-contain`"
        src="/img/logo.png"
        alt="HubFC logo"
    >
</template>
