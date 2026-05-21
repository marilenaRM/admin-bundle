import { Controller } from '@hotwired/stimulus';
import Chart from 'chart.js/auto';

const DEFAULT_COLORS = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#f97316', '#ec4899'];

export default class extends Controller {
    static values = {
        type: { type: String, default: 'pie' },
        labels: Array,
        data: Array,
        colors: Array,
    };

    connect() {
        new Chart(this.element, {
            type: this.typeValue,
            data: {
                labels: this.labelsValue,
                datasets: [{
                    data: this.dataValue,
                    backgroundColor: this.colorsValue.length
                        ? this.colorsValue
                        : this.labelsValue.map((_, i) => DEFAULT_COLORS[i % DEFAULT_COLORS.length]),
                }],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                },
            },
        });
    }
}
