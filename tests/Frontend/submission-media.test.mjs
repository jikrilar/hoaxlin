import test from 'node:test';
import assert from 'node:assert/strict';
import { urlError, fileError } from '../../resources/js/pages/submission-media.js';

const video = { maxBytes: 100, maxSizeLabel: '100 byte', extensions: ['mp4', 'webm'], uploadTypes: { mp4: ['video/mp4'], webm: ['video/webm'] } };
const image = { maxBytes: 100, maxSizeLabel: '100 byte', mimeTypes: ['image/png', 'image/heic'] };
const remote = { extensions: ['mp4', 'webm', 'mp3'], blockedHosts: ['youtube.com', 'custom.example'] };

test('article URLs require HTTP/HTTPS without contacting the host', () => {
    assert.equal(urlError('https://example.test/news?a=1'), '');
    assert.equal(urlError('http://127.0.0.1/news'), ''); // SSRF remains a server decision.
    assert.match(urlError('javascript:alert(1)'), /HTTP/);
    assert.match(urlError('ftp://example.test/news'), /HTTP/);
    assert.match(urlError('invalid'), /URL lengkap/);
});

test('direct URLs use configured host and remote extension policy', () => {
    assert.match(urlError('https://m.YouTube.com/video.mp4', remote), /Platform/);
    assert.match(urlError('https://sub.custom.example/video.webm', remote), /Platform/);
    assert.equal(urlError('https://notyoutube.com/video.mp4', remote), '');
    assert.equal(urlError('https://example.test/FILE.MP4?signature=fixture#fragment', remote), '');
    assert.equal(urlError('https://example.test/audio.mp3', remote), '');
    assert.match(urlError('https://example.test/player', remote), /langsung/);
    assert.match(urlError('https://example.test/video.exe', remote), /format/);
});

test('file size boundaries and empty files provide recovery', () => {
    assert.equal(fileError({ name: 'file.mp4', type: 'video/mp4', size: 100 }, 'video', video), '');
    assert.match(fileError({ name: 'file.mp4', type: 'video/mp4', size: 101 }, 'video', video), /lebih kecil/);
    assert.match(fileError({ name: 'file.png', type: 'image/png', size: 0 }, 'image', image), /File kosong/);
});

test('upload extension/MIME pairs differ from remote formats; unknown MIME stays server validated', () => {
    assert.match(fileError({ name: 'file.mp3', type: 'audio/mpeg', size: 10 }, 'video', video), /Format/);
    assert.match(fileError({ name: 'file.mp4', type: 'video/webm', size: 10 }, 'video', video), /MIME/);
    assert.equal(fileError({ name: 'FILE.WEBM', type: '', size: 10 }, 'video', video), '');
    assert.equal(fileError({ name: 'FILE.WEBM', type: 'application/octet-stream', size: 10 }, 'video', video), '');
    assert.equal(fileError({ name: 'file.heic', type: 'image/heic', size: 10 }, 'image', image), '');
    assert.match(fileError({ name: 'file.svg', type: 'image/svg+xml', size: 10 }, 'image', image), /Format gambar/);
});

function singleFormFixture() {
    const make = id => ({
        id, hidden: false, disabled: false,
        closest: () => null,
    });
    const panels = ['text', 'url', 'image'].map(key => {
        const panel = make(`input-panel-${key}`);
        const fields = Object.assign(new EventTarget(), { disabled: false });
        fields.closest = () => panel;
        return { panel, fields };
    });
    const form = Object.assign(new EventTarget(), {
        dataset: { activeTab: 'url' },
        querySelectorAll: () => panels.map(p => p.fields),
    });
    const root = { querySelector: selector => selector === '[data-submission-form]' ? form : null, querySelectorAll: () => [] };
    return { root, form, panels };
}

test('single-form tab sync keeps exactly one panel enabled', async () => {
    const { mountMediaInputs } = await import('../../resources/js/pages/submission-media.js');
    const { root, form, panels } = singleFormFixture();
    const scope = { listen: (target, type, handler) => target.addEventListener(type, handler), own: () => {} };
    mountMediaInputs(root, scope);

    assert.deepEqual(panels.map(p => p.fields.disabled), [true, false, true]);
    assert.deepEqual(panels.map(p => p.panel.hidden), [true, false, true]);

    form.dispatchEvent(new CustomEvent('tabchange', { detail: { key: 'image' } }));
    assert.equal(form.dataset.activeTab, 'image');
    assert.deepEqual(panels.map(p => p.fields.disabled), [true, true, false]);
    assert.deepEqual(panels.map(p => p.panel.hidden), [true, true, false]);
});

test('a disabled fieldset never lets an inactive panel block submission', async () => {
    const { mountMediaInputs, isDisabled } = await import('../../resources/js/pages/submission-media.js');

    // A fieldset-disabled control keeps `disabled === false` but matches `:disabled`.
    const inactiveUrl = Object.assign(new EventTarget(), {
        disabled: false, value: '', maxLength: 2048, custom: '',
        dataset: { direct: 'false' },
        matches: selector => selector === ':disabled',
        closest: () => form,
        getAttribute: () => 'false',
        setAttribute() {},
        setCustomValidity(message) { this.custom = message; },
        reportValidity() { return !this.custom; },
        parentElement: { querySelector: () => ({ hidden: true, textContent: '' }) },
    });
    const form = Object.assign(new EventTarget(), {
        querySelectorAll: () => [],
        querySelector: () => ({ textContent: '' }),
    });
    const root = {
        querySelector: selector => selector === '[data-submission-form]' ? form : null,
        querySelectorAll: selector => selector === '[data-source-url]' ? [inactiveUrl] : [],
    };
    const scope = {
        listen: (target, type, handler) => target.addEventListener(type, handler),
        own: () => {},
        timeout: fn => setTimeout(fn, 0),
    };

    assert.equal(isDisabled(inactiveUrl), true, ':disabled matches a fieldset-disabled control');

    mountMediaInputs(root, scope);
    const event = new Event('submit', { cancelable: true, bubbles: true });
    form.dispatchEvent(event);

    assert.equal(event.defaultPrevented, false, 'the inactive URL panel must not cancel submit');
    assert.equal(inactiveUrl.custom, '', 'no custom validity is written to a barred control');
});
