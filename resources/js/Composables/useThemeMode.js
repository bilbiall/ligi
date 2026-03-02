import { computed, ref } from 'vue';

const STORAGE_KEY = 'hubfc.theme.mode';
const mode = ref('light');

const getStoredMode = () => {
    if (typeof window === 'undefined') {
        return 'light';
    }

    const stored = localStorage.getItem(STORAGE_KEY);
    return stored === 'dark' ? 'dark' : 'light';
};

const applyModeToDom = (nextMode) => {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.classList.toggle('theme-dark', nextMode === 'dark');
};

const initializeThemeMode = () => {
    const stored = getStoredMode();
    mode.value = stored;
    applyModeToDom(stored);
};

const setThemeMode = (nextMode) => {
    mode.value = nextMode === 'dark' ? 'dark' : 'light';

    if (typeof window !== 'undefined') {
        localStorage.setItem(STORAGE_KEY, mode.value);
    }

    applyModeToDom(mode.value);
};

const toggleThemeMode = () => {
    setThemeMode(mode.value === 'dark' ? 'light' : 'dark');
};

const isDarkMode = computed(() => mode.value === 'dark');

export function useThemeMode() {
    return {
        mode,
        isDarkMode,
        initializeThemeMode,
        setThemeMode,
        toggleThemeMode,
    };
}
