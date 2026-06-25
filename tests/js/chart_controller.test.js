import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';

// Mock chart.js/auto before importing controller
vi.mock('chart.js/auto', () => {
    const MockChart = vi.fn(function (element, config) {
        this.element = element;
        this.config = config;
        this.destroy = vi.fn();
    });
    return { default: MockChart };
});

const { default: ChartController } = await import('../../assets/controllers/chart_controller.js');
const { default: MockChart } = await import('chart.js/auto');

async function mount({ type = 'pie', labels = ['A', 'B'], data = [10, 20], colors = [], datasetLabel = '' } = {}) {
    const app = Application.start();
    app.register('chart', ChartController);

    const canvas = document.createElement('canvas');
    canvas.setAttribute('data-controller', 'chart');
    canvas.setAttribute('data-chart-type-value', type);
    canvas.setAttribute('data-chart-labels-value', JSON.stringify(labels));
    canvas.setAttribute('data-chart-data-value', JSON.stringify(data));
    canvas.setAttribute('data-chart-colors-value', JSON.stringify(colors));
    canvas.setAttribute('data-chart-dataset-label-value', datasetLabel);

    document.body.appendChild(canvas);

    await new Promise((resolve) => setTimeout(resolve, 0));

    const controller = app.getControllerForElementAndIdentifier(canvas, 'chart');

    return { app, canvas, controller, teardown: () => { app.stop(); document.body.innerHTML = ''; } };
}

describe('chart_controller', () => {
    afterEach(() => {
        vi.clearAllMocks();
        document.body.innerHTML = '';
    });

    it('connect() instantiates Chart with the canvas element', async () => {
        const { canvas, teardown } = await mount({ type: 'pie' });

        expect(MockChart).toHaveBeenCalledOnce();
        const [element] = MockChart.mock.calls[0];
        expect(element).toBe(canvas);

        teardown();
    });

    it('connect() creates a pie chart by default', async () => {
        const { teardown } = await mount({ type: 'pie' });

        const [, config] = MockChart.mock.calls[0];
        expect(config.type).toBe('pie');

        teardown();
    });

    it('connect() creates a line chart with correct dataset shape', async () => {
        const { teardown } = await mount({ type: 'line', labels: ['Jan', 'Feb'], data: [5, 10] });

        const [, config] = MockChart.mock.calls[0];
        expect(config.type).toBe('line');
        expect(config.data.datasets[0].backgroundColor).toBe('transparent');
        expect(config.data.datasets[0].tension).toBe(0.3);
        expect(config.data.datasets[0].borderColor).toBeDefined();

        teardown();
    });

    it('connect() creates a bar chart with backgroundColor array', async () => {
        const { teardown } = await mount({ type: 'bar', labels: ['X', 'Y'], data: [3, 7] });

        const [, config] = MockChart.mock.calls[0];
        expect(config.type).toBe('bar');
        expect(Array.isArray(config.data.datasets[0].backgroundColor)).toBe(true);

        teardown();
    });

    it('connect() passes labels and data to chart config', async () => {
        const { teardown } = await mount({ labels: ['Red', 'Blue', 'Green'], data: [1, 2, 3] });

        const [, config] = MockChart.mock.calls[0];
        expect(config.data.labels).toEqual(['Red', 'Blue', 'Green']);
        expect(config.data.datasets[0].data).toEqual([1, 2, 3]);

        teardown();
    });

    it('connect() uses custom colors when provided', async () => {
        const customColors = ['#ff0000', '#00ff00'];
        const { teardown } = await mount({ colors: customColors, labels: ['A', 'B'], data: [1, 2] });

        const [, config] = MockChart.mock.calls[0];
        expect(config.data.datasets[0].backgroundColor).toEqual(customColors);

        teardown();
    });

    it('connect() falls back to DEFAULT_COLORS when no colors provided', async () => {
        const { teardown } = await mount({ colors: [], labels: ['A', 'B'], data: [1, 2] });

        const [, config] = MockChart.mock.calls[0];
        expect(Array.isArray(config.data.datasets[0].backgroundColor)).toBe(true);
        expect(config.data.datasets[0].backgroundColor[0]).toBe('#3b82f6');

        teardown();
    });

    it('connect() cycles DEFAULT_COLORS modulo when more labels than colors', async () => {
        const labels = Array.from({ length: 10 }, (_, i) => `L${i}`);
        const data = labels.map((_, i) => i + 1);
        const { teardown } = await mount({ colors: [], labels, data });

        const [, config] = MockChart.mock.calls[0];
        const colors = config.data.datasets[0].backgroundColor;
        expect(colors).toHaveLength(10);
        // 9th item (index 8) should wrap to DEFAULT_COLORS[8 % 8] = DEFAULT_COLORS[0]
        expect(colors[8]).toBe('#3b82f6');

        teardown();
    });

    it('connect() sets legend position to bottom', async () => {
        const { teardown } = await mount();

        const [, config] = MockChart.mock.calls[0];
        expect(config.options.plugins.legend.position).toBe('bottom');

        teardown();
    });

    it('connect() sets responsive: true', async () => {
        const { teardown } = await mount();

        const [, config] = MockChart.mock.calls[0];
        expect(config.options.responsive).toBe(true);

        teardown();
    });

    it('connect() sets datasetLabel for line chart', async () => {
        const { teardown } = await mount({ type: 'line', datasetLabel: 'Revenue', labels: ['Q1'], data: [100] });

        const [, config] = MockChart.mock.calls[0];
        expect(config.data.datasets[0].label).toBe('Revenue');

        teardown();
    });

    it('disconnect() calls chart.destroy()', async () => {
        const { canvas, teardown } = await mount();

        // Get the chart instance from the mock constructor's result
        const chartInstance = MockChart.mock.results[0].value;
        expect(chartInstance.destroy).not.toHaveBeenCalled();

        // Remove element from DOM to trigger Stimulus disconnect lifecycle
        canvas.remove();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(chartInstance.destroy).toHaveBeenCalledOnce();

        document.body.innerHTML = '';
    });
});
