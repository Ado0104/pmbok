import Chart from 'chart.js/auto';

export function mountCmiCharts() {
    const canvases = document.querySelectorAll('canvas[data-chart]');

    canvases.forEach((canvas) => {
        const raw = canvas.getAttribute('data-chart');
        if (!raw) {
            return;
        }

        try {
            const config = JSON.parse(raw);
            new Chart(canvas, config);
        } catch (error) {
            console.error('No se pudo renderizar la gráfica del CMI:', error);
        }
    });
}
