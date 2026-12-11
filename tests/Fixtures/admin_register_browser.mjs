import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const [chromePath, base, record, screenshotPrefix] = process.argv.slice(2);
const profile = await mkdtemp(join(tmpdir(), 'sikad-f5-chrome-'));
const chrome = spawn(chromePath, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore', windowsHide: true });
let socket;
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
async function until(operation, description, timeout = 60000) {
    const end = Date.now() + timeout;
    while (Date.now() < end) { try { const result = await operation(); if (result) return result; } catch {} await delay(100); }
    throw new Error(`Timed out: ${description}`);
}
try {
    const port = await until(async () => (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0], 'browser connection');
    const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT', signal: AbortSignal.timeout(5000) })).json();
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    let sequence = 0;
    const pending = new Map(); const pendingTimer = new Map();
    socket.onmessage = event => {
        const message = JSON.parse(event.data);
        if (message.id && pending.has(message.id)) {
            const { resolve, reject } = pending.get(message.id);
            pending.delete(message.id); clearTimeout(pendingTimer.get(message.id)); pendingTimer.delete(message.id);
            message.error ? reject(new Error(message.error.message)) : resolve(message.result);
        }
    };
    const send = (method, params = {}) => new Promise((resolve, reject) => { const id = ++sequence; pending.set(id, { resolve, reject }); pendingTimer.set(id, setTimeout(() => { pending.delete(id); pendingTimer.delete(id); reject(new Error('Browser command timed out: ' + method)); }, 60000)); socket.send(JSON.stringify({ id, method, params })); });
    const evaluate = async expression => {
        const result = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (result.exceptionDetails) throw new Error('Browser evaluation failed.');
        return result.result.value;
    };
    async function navigate(path, text) {
        try { await send('Page.navigate', { url: base + path }); } catch (error) { throw new Error(path + ': ' + error.message); }
        try { await until(() => evaluate(`document.readyState === 'complete' && document.body.innerText.includes(${JSON.stringify(text)})`), path); } catch (error) { throw new Error(error.message + ': ' + await evaluate('location.pathname + ": " + document.body.innerText')); }
    }
    await send('Page.enable');
    await send('Network.enable');
    await send('Network.setBlockedURLs', { urls: ['https://ui-avatars.com/*'] });
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    await navigate('/admin/login', 'Username');
    await until(() => evaluate(`Boolean(document.querySelector('input[autocomplete="username"]')?._x_model &&
        document.querySelector('input[type="password"]')?._x_model)`), 'Admin login field bindings');
    const credentials = { username: process.env.SIKAD_BROWSER_USERNAME, password: process.env.SIKAD_BROWSER_PASSWORD };
    for (const [field, value] of Object.entries(credentials)) {
        const selector = field === 'username' ? 'input[autocomplete="username"]' : 'input[type="password"]';
        const filled = await evaluate(`(() => { const input = document.querySelector(${JSON.stringify(selector)}); if (!input) return false; input.focus(); input.value = ${JSON.stringify(value)}; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); return true; })()`);
        if (!filled) throw new Error('Login field missing.');
    }
    await evaluate(`document.querySelector('button[type=submit]').click()`);
    try {
        await until(() => evaluate(`location.pathname === '/admin' && document.querySelector('.fi-topbar img.sikad-admin-brand')?.naturalWidth > 0`), 'Admin login');
    } catch (error) {
        await writeFile(screenshotPrefix + '-login-failure.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
        throw new Error(error.message + ': ' + await evaluate(`document.body.innerText`));
    }
    await until(() => evaluate(`document.readyState === 'complete' && document.body.innerText.includes('Total Kader')`), 'dashboard widgets');
    const kaderDropdown = '.sikad-kader-navigation details';
    await until(() => evaluate(`typeof Alpine !== 'undefined' && !!Alpine.store('sidebar')`), 'sidebar hydration');
    await evaluate(`Alpine.store('sidebar').open()`);
    await until(() => evaluate(`(() => {
        const summary = document.querySelector('${kaderDropdown} summary');
        summary?.focus();
        return document.activeElement === summary;
    })()`), 'Kader disclosure focus');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
    await until(() => evaluate(`document.querySelector('${kaderDropdown}').open`), 'Kader dropdown opens with Enter');
    const dallapMenus = await evaluate(`[...document.querySelectorAll('[data-group-label="Dallap"] li[data-sikad-sidebar-dropdown] > details')].map(menu => ({
        label: menu.querySelector('summary').getAttribute('aria-label'),
        children: [...menu.querySelectorAll('li a .fi-sidebar-item-label')].map(link => link.textContent.trim()),
    }))`);
    const kinds = ['BKB', 'BKR', 'BKL', 'UPPKA', 'PIK-R'];
    if (JSON.stringify(dallapMenus) !== JSON.stringify([
        {label: 'Kartu Pendaftaran', children: kinds}, {label: 'Register', children: kinds},
    ])) throw new Error('Unexpected Dallap sidebar: ' + JSON.stringify(dallapMenus));
    await delay(1000);
    await writeFile(screenshotPrefix + '-dashboard.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    await navigate('/admin/registers', 'Tanggal mulai');
    await writeFile(screenshotPrefix + '-desktop.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const desktop = await evaluate(`({width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2})`);
    if (desktop.overflow) throw new Error('Desktop overflow');
    const timings = await evaluate(`(() => {
        const navigation = performance.getEntriesByType('navigation')[0];
        const assets = performance.getEntriesByType('resource').filter(resource => ['link', 'script', 'css'].includes(resource.initiatorType));
        return {
            domReadyMs: Math.round(navigation.domContentLoadedEventEnd),
            loadMs: Math.round(navigation.loadEventEnd),
            firstContentfulPaintMs: Math.round(performance.getEntriesByName('first-contentful-paint')[0]?.startTime ?? 0),
            assetCount: assets.length,
            lastAssetMs: Math.round(Math.max(0, ...assets.map(resource => resource.responseEnd))),
        };
    })()`);
    await evaluate(`document.querySelector('input[type=search]').focus()`);
    const focus = [];
    for (let count = 0; count < 5; count++) {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        focus.push(await evaluate(`({tag: document.activeElement.tagName, visible: document.activeElement.getBoundingClientRect().width > 0, name: document.activeElement.getAttribute('aria-label') || document.activeElement.textContent?.trim() || document.activeElement.getAttribute('title')})`));
    }
    if (focus.some(item => !item.visible || !item.name)) throw new Error('Keyboard controls lack names or visibility: '+JSON.stringify(focus));
    await evaluate(`document.querySelector('.fi-ta-search-field input').focus()`);
    const searchStarted = await evaluate('performance.now()');
    await send('Input.insertText', { text: 'F7 tanpa hasil sintetis' });
    await until(() => evaluate(`document.querySelector('.fi-ta').textContent.includes('Belum ada keanggotaan sesuai filter')`), 'empty search results');
    timings.searchEmptyMs = Math.round(await evaluate('performance.now()') - searchStarted);
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await navigate('/admin/registers', 'Tanggal mulai');
    const mobile = await evaluate(`({width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2})`);
    if (mobile.overflow) throw new Error('Mobile overflow');
    await evaluate(`Alpine.store('sidebar').open()`);
    await evaluate(`document.querySelector('${kaderDropdown} summary').click()`);
    await until(() => evaluate(`Boolean(document.querySelector('${kaderDropdown} a[href$="/penugasan-kader-wilayahs"]').getClientRects().length)`), 'Kader links visible in mobile sidebar');
    await writeFile(screenshotPrefix + '-mobile.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const result = { desktop, focus, mobile, timings, screenshots: screenshotPrefix, browser: (await send('Browser.getVersion')).product };
    await writeFile(screenshotPrefix + '-result.json', JSON.stringify(result, null, 2));
    console.log(JSON.stringify(result));
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
} finally {
    socket?.close();
    chrome.kill();
    await delay(500);
    if (!resolve(profile).startsWith(resolve(tmpdir()) + '\\sikad-f5-chrome-') && !resolve(profile).startsWith(resolve(tmpdir()) + '/sikad-f5-chrome-')) throw new Error('Unexpected browser profile path.');
    await rm(profile, { recursive: true, force: true }).catch(() => {});
}
