import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

export default function useInlineToast(options = {}) {
    const {
        duration = 2600,
        withFlash = true,
    } = options;

    const visible = ref(false);
    const type = ref('success');
    const message = ref('');
    const page = usePage();
    let timeout = null;

    const hideToast = () => {
        if (timeout) {
            clearTimeout(timeout);
            timeout = null;
        }

        visible.value = false;
    };

    const showToast = (nextType, nextMessage, customDuration = duration) => {
        type.value = nextType;
        message.value = nextMessage;
        visible.value = true;

        if (timeout) {
            clearTimeout(timeout);
        }

        timeout = setTimeout(() => {
            hideToast();
        }, customDuration);
    };

    if (withFlash) {
        watch(() => page.props.flash, (flash) => {
            if (flash?.success) {
                showToast('success', flash.success);
                return;
            }

            if (flash?.error) {
                showToast('error', flash.error);
            }
        }, { deep: true, immediate: true });
    }

    return {
        visible,
        type,
        message,
        showToast,
        hideToast,
    };
}
