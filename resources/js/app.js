import { mountCmiCharts } from './cmi-charts';
import { mountPlanningRepeaters } from './planning-forms';

document.addEventListener('DOMContentLoaded', () => {
    mountCmiCharts();
    mountPlanningRepeaters();
});
