/** @type {import('tailwindcss').Config} */
module.exports = {
    content: ['./resources/views/**/*.blade.php'],
    theme: {
        extend: {
            colors: {
                'qwentry-bg': '#0D0F14',
                'qwentry-panel': '#15181F',
                'qwentry-panel-hover': '#1B1F28',
                'qwentry-border': '#242835',
                'qwentry-text': '#ECEEF2',
                'qwentry-muted': '#7C8296',
                'qwentry-accent': '#FFB020',
                'qwentry-blue': '#4C9FFF',
                'qwentry-emerald': '#34D399',
                'qwentry-red': '#FB4B4B',
            },
            fontFamily: {
                mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'monospace'],
                sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
