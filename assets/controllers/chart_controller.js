/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
import Chart from 'chart.js/auto';

const DEFAULT_COLORS = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#f97316', '#ec4899'];

export default class extends Controller {
    static values = {
        type: { type: String, default: 'pie' },
        labels: Array,
        data: Array,
        colors: Array,
        datasetLabel: { type: String, default: '' },
    };

    connect() {
        const colors = this.colorsValue.length
            ? this.colorsValue
            : this.labelsValue.map((_, i) => DEFAULT_COLORS[i % DEFAULT_COLORS.length]);

        let dataset;
        if (this.typeValue === 'line') {
            dataset = {
                label: this.datasetLabelValue,
                data: this.dataValue,
                borderColor: colors[0],
                backgroundColor: 'transparent',
                tension: 0.3,
            };
        } else if (this.typeValue === 'bar') {
            dataset = {
                label: this.datasetLabelValue,
                data: this.dataValue,
                backgroundColor: colors,
            };
        } else {
            dataset = {
                data: this.dataValue,
                backgroundColor: colors,
            };
        }

        this._chart = new Chart(this.element, {
            type: this.typeValue,
            data: {
                labels: this.labelsValue,
                datasets: [dataset],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                },
            },
        });
    }

    disconnect() {
        this._chart?.destroy();
        this._chart = null;
    }
}