import test from 'node:test';
import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { createLifecycle, installLifecycle } from '../../resources/js/core/lifecycle.js';
import { createScope, defineModule, lockScroll } from '../../resources/js/core/scope.js';
import { createStatisticsModule } from '../../resources/js/pages/statistics.js';
import { mount as mountForms } from '../../resources/js/components/form-submit.js';

const settle = () => new Promise(resolve => setImmediate(resolve));
const deferred = () => {
    let resolve, reject;
    const promise = new Promise((yes, no) => { resolve = yes; reject = no; });
    return { promise, resolve, reject };
};
class Target extends EventTarget {
    registrations = 0;
    addEventListener(...args) { this.registrations++; super.addEventListener(...args); }
    removeEventListener(...args) { this.registrations--; super.removeEventListener(...args); }
}
function environment(readyState = 'complete') {
    const doc = new Target();
    doc.body = { isConnected: true };
    doc.readyState = readyState;
    const view = new Target();
    const options = { document: doc, window: view, onError: error => { throw error; } };
    return { doc, view, options };
}
function probe() {
    const mounts = [], cleanups = [];
    return { mounts, cleanups, module: { load: async () => ({ mount: root => { mounts.push(root); return () => cleanups.push(root); } }) } };
}

test('normal load and overlapping Livewire/pageshow hooks mount once', async () => {
    const { doc, view, options } = environment('loading');
    const p = probe();
    const lifecycle = createLifecycle([p.module], options).start();
    assert.equal(p.mounts.length, 0);
    doc.dispatchEvent(new Event('DOMContentLoaded'));
    doc.dispatchEvent(new Event('livewire:navigated'));
    view.dispatchEvent(new Event('pageshow'));
    lifecycle.start();
    await settle();
    assert.deepEqual(p.mounts, [doc.body]);
    assert.equal(doc.registrations, 3);
    assert.equal(view.registrations, 2);
    lifecycle.stop();
    lifecycle.stop();
    assert.deepEqual(p.cleanups, [doc.body]);
    assert.equal(doc.registrations + view.registrations, 0);
});

test('entry boot registers once per document, including restart after stop', async () => {
    const { doc, options } = environment();
    const p = probe();
    const first = installLifecycle([p.module], options);
    assert.equal(installLifecycle([p.module], options), first);
    await settle();
    assert.equal(p.mounts.length, 1);
    first.stop();
    installLifecycle([p.module], options);
    await settle();
    assert.equal(p.mounts.length, 2);
    assert.equal(doc.registrations, 3);
    first.stop();
});

test('navigation disposes before swap; old cleanup cannot dispose a new body', async () => {
    const { doc, options } = environment();
    const p = probe();
    const lifecycle = createLifecycle([p.module], options).start();
    await settle();
    const oldBody = doc.body;
    const oldCleanup = lifecycle.mount(oldBody);
    doc.dispatchEvent(new Event('livewire:navigating'));
    assert.deepEqual(p.cleanups, [oldBody]);
    oldBody.isConnected = false;
    doc.body = { isConnected: true };
    doc.dispatchEvent(new Event('livewire:navigated'));
    await settle();
    oldCleanup();
    assert.equal(p.cleanups.length, 1);
    lifecycle.cleanup();
    lifecycle.cleanup();
    assert.deepEqual(p.cleanups, [oldBody, doc.body]);
    lifecycle.stop();
});

test('late import is discarded after replacement and after remount of the same body', async () => {
    const { doc, options } = environment();
    const delayed = deferred();
    let mounts = 0;
    const lifecycle = createLifecycle([{ load: () => delayed.promise }], options).start();
    await settle();
    lifecycle.cleanup();
    lifecycle.mount();
    delayed.resolve({ mount: () => { mounts++; return () => {}; } });
    await settle();
    assert.equal(mounts, 1);
    lifecycle.stop();
});

test('late import never mounts a disconnected body even without navigation hooks', async () => {
    const { doc, options } = environment();
    const delayed = deferred();
    let mounts = 0;
    const lifecycle = createLifecycle([{ load: () => delayed.promise }], options).start();
    await settle();
    doc.body.isConnected = false;
    doc.body = { isConnected: true };
    delayed.resolve({ mount: () => { mounts++; return () => {}; } });
    await settle();
    assert.equal(mounts, 0);
    lifecycle.stop();
});

test('pageshow from BFCache remounts cleanly and restores owned state', async () => {
    const { doc, view, options } = environment();
    const p = probe();
    const lifecycle = createLifecycle([p.module], options).start();
    await settle();
    view.dispatchEvent(new Event('pagehide'));
    const show = new Event('pageshow');
    Object.defineProperty(show, 'persisted', { value: true });
    view.dispatchEvent(show);
    doc.dispatchEvent(new Event('livewire:navigated'));
    await settle();
    assert.equal(p.mounts.length, 2);
    assert.equal(p.cleanups.length, 1);
    lifecycle.stop();
});

test('one import/mount error does not block other SSR enhancements', async () => {
    const { options } = environment();
    const errors = [];
    const p = probe();
    const lifecycle = createLifecycle([
        { load: async () => { throw new Error('import failed'); } },
        { load: async () => ({ mount: () => { throw new Error('setup failed'); } }) },
        p.module,
    ], { ...options, onError: error => errors.push(error.message) }).start();
    await settle();
    assert.deepEqual(errors, ['import failed', 'setup failed']);
    assert.equal(p.mounts.length, 1);
    lifecycle.stop();
});

test('stale import rejection is handled without a misleading current-page error', async () => {
    const { options } = environment();
    const delayed = deferred();
    const errors = [];
    const lifecycle = createLifecycle([{ load: () => delayed.promise }], { ...options, onError: error => errors.push(error) }).start();
    await settle();
    lifecycle.cleanup();
    delayed.reject(new Error('old page'));
    await settle();
    assert.deepEqual(errors, []);
    lifecycle.stop();
});

test('module page marker prevents unnecessary imports', async () => {
    const { options } = environment();
    let imports = 0;
    const lifecycle = createLifecycle([{ matches: () => false, load: async () => { imports++; } }], options).start();
    await settle();
    assert.equal(imports, 0);
    lifecycle.stop();
});

test('resource scope removes listeners, cancels timers and revokes actual object URLs', async () => {
    const scope = createScope();
    const target = new Target();
    let calls = 0;
    scope.listen(target, 'click', () => calls++);
    // Upload previews use own() so replacement can release a URL before unmount.
    const url = URL.createObjectURL(new Blob(['fixture']));
    scope.own(() => URL.revokeObjectURL(url));
    assert.equal(await (await fetch(url)).text(), 'fixture');
    scope.timeout(() => calls++, 10);
    target.dispatchEvent(new Event('click'));
    scope.dispose();
    scope.dispose();
    target.dispatchEvent(new Event('click'));
    await new Promise(resolve => setTimeout(resolve, 20));
    assert.equal(calls, 1);
    assert.equal(target.registrations, 0);
    assert.equal(scope.signal.aborted, true);
    await assert.rejects(fetch(url));
});

test('cleanup aborts a real in-flight request', async () => {
    const received = deferred();
    const server = createServer((_request, response) => { received.resolve(); response.on('error', () => {}); });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const scope = createScope();
    try {
        const request = fetch(`http://127.0.0.1:${server.address().port}`, { signal: scope.signal });
        const rejected = assert.rejects(request, error => error.name === 'AbortError');
        await received.promise;
        scope.dispose();
        await rejected;
    } finally {
        scope.dispose();
        server.closeAllConnections();
        await new Promise(resolve => server.close(resolve));
    }
});

test('disposer failures do not prevent other resources from being released', () => {
    const errors = [];
    const scope = createScope({ onError: error => errors.push(error.message) });
    let released = 0;
    scope.own(() => released++);
    scope.own(() => { throw new Error('fixture disposal'); });
    scope.dispose();
    assert.equal(released, 1);
    assert.deepEqual(errors, ['fixture disposal']);
});

test('module guard is idempotent and old cleanup cannot evict a new instance', () => {
    let mounts = 0, releases = 0;
    const mount = defineModule((_root, scope) => { mounts++; scope.own(() => releases++); });
    const root = {};
    const old = mount(root);
    assert.equal(mount(root), old);
    old();
    const current = mount(root);
    old();
    assert.equal(mount(root), current);
    current();
    assert.equal(mounts, 2);
    assert.equal(releases, 2);
});

test('failed partial setup disposes listeners and permits retry', () => {
    const target = new Target();
    const mount = defineModule((_root, scope) => {
        scope.listen(target, 'click', () => {});
        throw new Error('partial');
    });
    const root = {};
    assert.throws(() => mount(root), /partial/);
    assert.throws(() => mount(root), /partial/);
    assert.equal(target.registrations, 0);
});

test('overlapping scroll locks restore the original overflow once', () => {
    const body = { style: { overflow: 'auto' } };
    const nav = lockScroll(body);
    const dialog = lockScroll(body);
    nav(); nav();
    assert.equal(body.style.overflow, 'hidden');
    dialog(); dialog();
    assert.equal(body.style.overflow, 'auto');
});

function statisticsFixture() {
    const charts = [];
    const canvas = { isConnected: true, dataset: { statisticsTrend: JSON.stringify([{ label: 'Januari 2026', total: 3, hoax: 1, valid: 1 }]) } };
    const panel = { hidden: true };
    const root = {
        querySelector: selector => selector === '[data-statistics-trend]' ? canvas : panel,
        ownerDocument: { documentElement: {}, defaultView: { getComputedStyle: () => ({ getPropertyValue: () => 'fixture-token' }) } },
    };
    const Chart = class {
        constructor(_canvas, config) { this.config = config; this.destroyed = 0; charts.push(this); }
        destroy() { this.destroyed++; }
    };
    return { root, canvas, panel, charts, Chart };
}

test('category chart renders stacked horizontal bars from the table data', async () => {
    const charts = [];
    const canvas = { isConnected: true, dataset: { statisticsTrend: JSON.stringify([{ label: 'Januari 2026', total: 3, hoax: 1, valid: 1 }]) } };
    const panel = { hidden: true };
    const categoriesCanvas = { isConnected: true, dataset: { statisticsCategories: JSON.stringify([
        { label: 'Kesehatan', hoax: 2, valid: 1, meragukan: 1, total: 4 },
        { label: 'Belum dikategorikan', hoax: 0, valid: 1, meragukan: 0, total: 1 },
    ]) } };
    const categoriesPanel = { hidden: true };
    const root = {
        querySelector: selector => selector === '[data-statistics-trend]' ? canvas
            : selector === '[data-statistics-categories]' ? categoriesCanvas
                : selector === '[data-statistics-categories-panel]' ? categoriesPanel : panel,
        ownerDocument: { documentElement: {}, defaultView: { getComputedStyle: () => ({ getPropertyValue: () => 'fixture-token' }) } },
    };
    const Chart = class {
        constructor(_canvas, config) { this.config = config; this.destroyed = 0; charts.push(this); }
        destroy() { this.destroyed++; }
    };

    const dispose = createStatisticsModule(async () => ({ default: Chart }))(root);
    await settle();

    const categoryChart = charts.find(chart => chart.config.type === 'bar');
    assert.ok(categoryChart, 'a bar chart is created for categories');
    assert.equal(categoryChart.config.options.indexAxis, 'y');
    assert.equal(categoryChart.config.options.scales.x.stacked, true);
    assert.deepEqual(categoryChart.config.data.labels, ['Kesehatan', 'Belum dikategorikan']);
    assert.deepEqual(categoryChart.config.data.datasets.map(series => series.data), [[2, 0], [1, 1], [1, 0]]);
    assert.deepEqual(categoryChart.config.data.datasets.map(series => series.label), ['Hoaks', 'Valid', 'Belum terverifikasi']);
    assert.equal(categoriesPanel.hidden, false);
    // No colour literals: every series colour comes from a design token.
    for (const series of categoryChart.config.data.datasets) {
        assert.equal(series.backgroundColor, 'fixture-token');
    }

    dispose();
    assert.equal(categoryChart.destroyed, 1);
    assert.equal(categoriesPanel.hidden, true);
});

test('invalid category payload leaves the table as the only source', async () => {
    const charts = [];
    const canvas = { isConnected: true, dataset: { statisticsTrend: JSON.stringify([{ label: 'Januari 2026', total: 3, hoax: 1, valid: 1 }]) } };
    const panel = { hidden: true };
    const categoriesCanvas = { isConnected: true, dataset: { statisticsCategories: JSON.stringify([{ label: '', hoax: -1, valid: 0, meragukan: 0, total: 0 }]) } };
    const categoriesPanel = { hidden: true };
    const root = {
        querySelector: selector => selector === '[data-statistics-trend]' ? canvas
            : selector === '[data-statistics-categories]' ? categoriesCanvas
                : selector === '[data-statistics-categories-panel]' ? categoriesPanel : panel,
        ownerDocument: { documentElement: {}, defaultView: { getComputedStyle: () => ({ getPropertyValue: () => 'fixture-token' }) } },
    };
    const Chart = class {
        constructor(_canvas, config) { this.config = config; charts.push(this); }
        destroy() {}
    };

    const dispose = createStatisticsModule(async () => ({ default: Chart }))(root);
    await settle();

    assert.equal(charts.some(chart => chart.config.type === 'bar'), false);
    assert.equal(categoriesPanel.hidden, true);
    dispose();
});

test('chart instance is destroyed once on cleanup and can remount', async () => {
    const { root, panel, charts, Chart } = statisticsFixture();
    const mountStatistics = createStatisticsModule(async () => ({ default: Chart }));
    const dispose = mountStatistics(root);
    assert.equal(mountStatistics(root), dispose);
    await settle();
    assert.deepEqual(charts[0].config.data.datasets.map(series => series.data), [[3], [1], [1]]);
    assert.equal(charts[0].config.options.animation, false);
    assert.equal(panel.hidden, false);
    dispose(); dispose();
    assert.equal(charts[0].destroyed, 1);
    assert.equal(panel.hidden, true);
    const current = mountStatistics(root);
    await settle();
    current();
    assert.equal(charts.length, 2);
    assert.equal(charts[1].destroyed, 1);
});

function formFixture() {
    const nodes = [{ textContent: 'Original label' }, { tagName: 'SVG' }];
    const attrs = new Map();
    const button = {
        disabled: false, name: '', childNodes: [...nodes],
        getAttribute: name => attrs.get(name) ?? null,
        setAttribute: (name, value) => attrs.set(name, value),
        removeAttribute: name => attrs.delete(name),
        replaceChildren(...children) { this.childNodes = children; },
        set textContent(value) { this.childNodes = [{ textContent: value }]; },
    };
    const named = { ...button, name: 'action', childNodes: [] };
    const disabled = { ...button, disabled: true, childNodes: [] };
    const form = new Target();
    Object.assign(form, { isConnected: true, dataset: { submitLabel: 'Memproses...' }, querySelectorAll: () => [button, named, disabled] });
    const root = { querySelectorAll: () => [form] };
    return { form, root, button, named, disabled, nodes };
}
const submitEvent = () => new Event('submit', { cancelable: true });
const nextTask = () => new Promise(resolve => setTimeout(resolve, 10));

test('late validation cancellation keeps the native form usable', async () => {
    const { form, root, button, nodes } = formFixture();
    const cleanup = mountForms(root);
    form.addEventListener('submit', event => event.preventDefault(), { once: true });
    assert.equal(form.dispatchEvent(submitEvent()), false);
    await nextTask();
    assert.equal(button.disabled, false);
    assert.deepEqual(button.childNodes, nodes);
    assert.equal(form.dispatchEvent(submitEvent()), true);
    await nextTask();
    assert.equal(button.disabled, true);
    cleanup();
});

test('late chart library load mounts only the current live instance', async () => {
    const { root, canvas, panel, charts, Chart } = statisticsFixture();
    const imports = [];
    const mountStatistics = createStatisticsModule(() => { const item = deferred(); imports.push(item); return item.promise; });
    const stale = mountStatistics(root);
    await settle();
    stale();
    const current = mountStatistics(root);
    await settle();
    imports[0].resolve({ default: Chart });
    await settle();
    assert.equal(charts.length, 0);
    assert.equal(panel.hidden, true);
    imports[1].resolve({ default: Chart });
    await settle();
    assert.equal(charts.length, 1);
    current();
    assert.equal(charts[0].destroyed, 1);
    const detached = mountStatistics(root);
    await settle();
    canvas.isConnected = false;
    imports[2].resolve({ default: Chart });
    await settle();
    assert.equal(charts.length, 1);
    detached();
});

test('a failed chart import or constructor leaves the graphic hidden without an unhandled rejection', async () => {
    const { root, panel } = statisticsFixture();
    const rejected = createStatisticsModule(async () => { throw new Error('fixture chunk unavailable'); })(root);
    await settle();
    assert.equal(panel.hidden, true);
    rejected();
    let destroyed = 0;
    const Broken = class { constructor() { throw new Error('fixture canvas unavailable'); } static getChart() { return { destroy() { destroyed++; } }; } };
    const broken = createStatisticsModule(async () => ({ default: Broken }))(root);
    await settle();
    assert.equal(panel.hidden, true);
    assert.equal(destroyed, 1);
    broken();
});

test('empty and malformed chart payloads never load a library or reveal a fake chart', async () => {
    for (const payload of ['invalid-json', '[]', '{}', JSON.stringify([{ label: 'Januari', total: 1, hoax: 2, valid: 0 }]), JSON.stringify([{ label: 'Januari', total: 0, hoax: 0, valid: 0 }]), JSON.stringify([{ label: 'Januari', total: 1, hoax: 0, valid: null }])]) {
        const { root, canvas, panel } = statisticsFixture();
        canvas.dataset.statisticsTrend = payload;
        let imports = 0;
        const cleanup = createStatisticsModule(async () => { imports++; })(root);
        await settle();
        assert.equal(imports, 0);
        assert.equal(panel.hidden, true);
        cleanup();
    }
});

test('cleanup before the deferred import starts never requests the chart chunk', async () => {
    const { root } = statisticsFixture();
    let imports = 0;
    createStatisticsModule(async () => { imports++; })(root)();
    await settle();
    assert.equal(imports, 0);
});

test('double submit is blocked; cleanup restores original nodes and attributes', async () => {
    const { form, root, button, named, disabled, nodes } = formFixture();
    const cleanup = mountForms(root);
    assert.equal(mountForms(root), cleanup);
    assert.equal(form.dispatchEvent(submitEvent()), true);
    assert.equal(form.dispatchEvent(submitEvent()), false);
    await nextTask();
    assert.equal(button.disabled, true);
    assert.equal(button.getAttribute('aria-busy'), 'true');
    assert.equal(button.childNodes[0].textContent, 'Memproses...');
    assert.equal(named.disabled, false);
    assert.equal(disabled.disabled, true);
    cleanup(); cleanup();
    assert.deepEqual(button.childNodes, nodes);
    assert.equal(button.disabled, false);
    assert.equal(button.getAttribute('aria-busy'), null);
    const remount = mountForms(root);
    assert.equal(form.dispatchEvent(submitEvent()), true);
    remount();
    await nextTask();
    assert.equal(button.disabled, false);
    assert.deepEqual(button.childNodes, nodes);
});

test('native reset releases a busy form and allows another submission', async () => {
    const { form, root, button, nodes } = formFixture();
    const cleanup = mountForms(root);
    form.dispatchEvent(submitEvent());
    await nextTask();
    assert.equal(button.disabled, true);
    form.dispatchEvent(new Event('reset', { cancelable: true }));
    await nextTask();
    assert.equal(button.disabled, false);
    assert.deepEqual(button.childNodes, nodes);
    assert.equal(form.dispatchEvent(submitEvent()), true);
    cleanup();
});

test('cancelled reset retains the double-submit guard', async () => {
    const { form, root, button } = formFixture();
    const cleanup = mountForms(root);
    form.dispatchEvent(submitEvent());
    await nextTask();
    form.addEventListener('reset', event => event.preventDefault());
    form.dispatchEvent(new Event('reset', { cancelable: true }));
    await nextTask();
    assert.equal(button.disabled, true);
    assert.equal(form.dispatchEvent(submitEvent()), false);
    cleanup();
});

test('label distribution chart renders the table values and degrades independently', async () => {
    const charts = [];
    const canvas = { isConnected: true, dataset: { statisticsTrend: JSON.stringify([{ label: 'Januari 2026', total: 3, hoax: 1, valid: 1 }]) } };
    const labelsCanvas = { isConnected: true, dataset: { statisticsLabels: JSON.stringify([
        { label: 'Prediksi model: Valid', count: 3, tone: 'neutral' },
        { label: 'Prediksi model: Hoaks', count: 2, tone: 'danger' },
    ]) } };
    const panel = { hidden: true }, labelsPanel = { hidden: true };
    const root = {
        querySelector: selector => selector === '[data-statistics-trend]' ? canvas
            : selector === '[data-statistics-labels]' ? labelsCanvas
                : selector === '[data-statistics-labels-panel]' ? labelsPanel : panel,
        ownerDocument: { documentElement: {}, defaultView: { getComputedStyle: () => ({ getPropertyValue: () => 'fixture-token' }) } },
    };
    const Chart = class {
        constructor(target, config) { this.target = target; this.config = config; this.destroyed = 0; charts.push(this); }
        destroy() { this.destroyed++; }
    };
    const dispose = createStatisticsModule(async () => ({ default: Chart }))(root);
    await settle();

    const labelsChart = charts.find(chart => chart.target === labelsCanvas);
    assert.ok(labelsChart, 'label chart is created');
    assert.equal(labelsChart.config.type, 'doughnut');
    assert.deepEqual(labelsChart.config.data.datasets[0].data, [3, 2]);
    assert.equal(labelsPanel.hidden, false);
    dispose();
    assert.equal(labelsChart.destroyed, 1);
    assert.equal(labelsPanel.hidden, true);
});

test('invalid label payload keeps the label chart hidden while the trend chart renders', async () => {
    const charts = [];
    const canvas = { isConnected: true, dataset: { statisticsTrend: JSON.stringify([{ label: 'Januari 2026', total: 3, hoax: 1, valid: 1 }]) } };
    const labelsCanvas = { isConnected: true, dataset: { statisticsLabels: JSON.stringify([{ label: '', count: -1, tone: 'purple' }]) } };
    const panel = { hidden: true }, labelsPanel = { hidden: true };
    const root = {
        querySelector: selector => selector === '[data-statistics-trend]' ? canvas
            : selector === '[data-statistics-labels]' ? labelsCanvas
                : selector === '[data-statistics-labels-panel]' ? labelsPanel : panel,
        ownerDocument: { documentElement: {}, defaultView: { getComputedStyle: () => ({ getPropertyValue: () => 'fixture-token' }) } },
    };
    const Chart = class { constructor(target) { this.target = target; charts.push(this); } destroy() {} };
    const dispose = createStatisticsModule(async () => ({ default: Chart }))(root);
    await settle();

    assert.equal(labelsPanel.hidden, true, 'invalid data never renders a chart');
    assert.ok(charts.every(chart => chart.target !== labelsCanvas));
    assert.equal(panel.hidden, false);
    dispose();
});
