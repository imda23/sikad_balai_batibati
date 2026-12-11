import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const [chromePath, base, record, screenshotPrefix] = process.argv.slice(2);
const profile = await mkdtemp(join(tmpdir(), 'sikad-f5-chrome-'));
const chrome = spawn(chromePath, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore', windowsHide: true });
let socket;
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
async function until(operation, description, timeout = 25000) {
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
    const send = (method, params = {}) => new Promise((resolve, reject) => { const id = ++sequence; pending.set(id, { resolve, reject }); pendingTimer.set(id, setTimeout(() => { pending.delete(id); pendingTimer.delete(id); reject(new Error('Browser command timed out: ' + method)); }, 10000)); socket.send(JSON.stringify({ id, method, params })); });
    const evaluate = async expression => {
        const result = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (result.exceptionDetails) throw new Error('Browser evaluation failed.');
        return result.result.value;
    };
    async function navigate(path, text) {
        await send('Page.navigate', { url: base + path });
        await until(() => evaluate(`document.readyState === 'complete' && document.body.innerText.includes(${JSON.stringify(text)})`), path);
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
    await navigate('/admin/kelompok-kegiatans', 'Kelompok Browser Sintetis');
    await writeFile(screenshotPrefix + '-desktop.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const desktop = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, hasStatus: document.body.innerText.includes('Anggota aktif'), hasSearch: !!document.querySelector('input[type=search]') })`);
    if (desktop.overflow || !desktop.hasStatus || !desktop.hasSearch) throw new Error('Desktop controls or layout failed.');
    await navigate('/admin/kelompok-kegiatans/' + record + '/edit', 'Nama kelompok');
    await evaluate(`document.getElementById([...document.querySelectorAll('label')].find(label => label.textContent.includes('Kode kelompok SIGA')).htmlFor).focus()`);
    const focus = [];
    for (let count = 0; count < 5; count++) {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        focus.push(await evaluate(`({ id: document.activeElement.id, tag: document.activeElement.tagName, label: !!document.querySelector('label[for="' + CSS.escape(document.activeElement.id) + '"]') || !!document.activeElement.getAttribute('aria-label') || !!document.activeElement.getAttribute('aria-labelledby') || !!document.activeElement.getAttribute('title'), visible: document.activeElement.getBoundingClientRect().width > 0, outline: getComputedStyle(document.activeElement).outlineStyle, shadow: getComputedStyle(document.activeElement).boxShadow })`));
    }
    await writeFile(screenshotPrefix + '-focus.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    if (new Set(focus.map(item => item.id)).size < 3 || focus.some(item => !item.visible || !item.label)) throw new Error('Keyboard focus or labels failed: ' + JSON.stringify(focus));
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await navigate('/admin/kelompok-kegiatans/create', 'Nama kelompok');
    const mobile = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, requiredFields: [...document.querySelectorAll('input[required],textarea[required]')].length, submit: [...document.querySelectorAll('button')].some(button => button.type === 'submit' && button.getBoundingClientRect().width > 0) })`);
    if (mobile.overflow || mobile.requiredFields < 2 || !mobile.submit) throw new Error('Mobile form layout failed.');
    await writeFile(screenshotPrefix + '-mobile.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const result = { desktop, focus, mobile, screenshots: screenshotPrefix, browser: (await send('Browser.getVersion')).product };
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
