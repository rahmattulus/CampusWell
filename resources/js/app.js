import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Chart = Chart;
Alpine.start();

window.initIcons = () => {
    createIcons({
        icons,
        attrs: {
            'stroke-width': 1.75,
        },
    });
};

document.addEventListener('DOMContentLoaded', () => {
    window.initIcons();
});
