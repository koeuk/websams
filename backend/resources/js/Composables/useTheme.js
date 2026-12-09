import { ref } from 'vue';

// Light/dark theme for the admin panel, remembered in localStorage.
// The initial class is set by an inline script in app.blade.php to avoid a flash.
const theme = ref(document.documentElement.classList.contains('dark') ? 'dark' : 'light');

export function useTheme() {
    const toggleTheme = () => {
        theme.value = theme.value === 'dark' ? 'light' : 'dark';
        document.documentElement.classList.toggle('dark', theme.value === 'dark');
        localStorage.setItem('theme', theme.value);
    };
    return { theme, toggleTheme };
}
