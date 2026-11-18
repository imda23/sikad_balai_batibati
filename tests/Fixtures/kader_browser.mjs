import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const [chromePath, base, record, screenshotPrefix] = process.argv.slice(2);
const profile = await mkdtemp(join(tmpdir(), 'sikad-f4-chrome-'));
const chrome = spawn(chromePath, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore', windowsHide: true });
let socket;
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
async function until(operation, description, timeout = record === 'k08' ? 60000 : 25000) {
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
    const send = (method, params = {}) => new Promise((resolve, reject) => { const id = ++sequence; pending.set(id, { resolve, reject }); pendingTimer.set(id, setTimeout(() => { pending.delete(id); pendingTimer.delete(id); reject(new Error('Browser command timed out: ' + method)); }, record === 'k08' ? 60000 : 10000)); socket.send(JSON.stringify({ id, method, params })); });
    const evaluate = async expression => {
        const result = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (result.exceptionDetails) throw new Error('Browser evaluation failed.');
        return result.result.value;
    };
    async function navigate(path, text) {
        try { await send('Page.navigate', { url: base + path }); } catch (error) { throw new Error(path + ': ' + error.message); }
        await until(() => evaluate(`document.readyState === 'complete' && document.body.innerText.includes(${JSON.stringify(text)})`), path);
    }
    await send('Page.enable');
    if (record === 'k08') {
        await send('Network.enable');
        await send('Network.setBlockedURLs', { urls: ['https://ui-avatars.com/*'] });
    }
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    await navigate('/admin/login', 'Username');
    if (record === 'k08') await until(() => evaluate(`typeof Livewire !== "undefined" && typeof Alpine !== "undefined" && Livewire.all().length > 0`), 'Admin login hydration');
    const credentials = { username: process.env.SIKAD_BROWSER_USERNAME, password: process.env.SIKAD_BROWSER_PASSWORD };
    for (const [field, value] of Object.entries(credentials)) {
        const selector = field === 'username' ? 'input[autocomplete="username"]' : 'input[type="password"]';
        const filled = await evaluate(`(() => { const input = document.querySelector(${JSON.stringify(selector)}); if (!input) return false; input.focus(); input.value = ${JSON.stringify(value)}; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); return true; })()`);
        if (!filled) throw new Error('Login field missing.');
    }
    await evaluate(`document.querySelector('button[type=submit]').click()`);
    await until(() => evaluate(`location.pathname === '/admin' && document.body.innerText.includes('SIKAD')`), 'Admin login');
    if (record === 'k08') {
        await navigate('/admin/akun-kader', 'Buat akun Kader');
        const desktop = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2 })`);
        if (desktop.overflow) throw new Error('Admin account page overflow.');
        await evaluate(`[...document.querySelectorAll('button')].find(button => button.textContent.includes('Reset password')).click()`);
        await until(() => evaluate(`[...document.querySelectorAll('textarea')].some(input => input.getBoundingClientRect().width > 0)`), 'reset form');
        await evaluate(`(() => {
            const field = [...document.querySelectorAll('textarea')].find(input => input.getBoundingClientRect().width > 0);
            field.focus();
            field.value = 'Reset browser sintetis';
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
            field.form.requestSubmit();
        })()`);
        await until(() => evaluate(`!!document.querySelector('dialog[open] [x-ref="password"]')?.textContent`), 'one-time password result');
        const focused = await evaluate(`document.activeElement.textContent.trim() === 'Tutup'`);
        if (!focused) throw new Error('Password dialog did not receive keyboard focus.');
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
        await until(() => evaluate(`!document.querySelector('dialog[open]') && !document.querySelector('[x-ref="password"]').textContent`), 'secret cleared on close');

        await send('Network.enable');
        await send('Network.clearBrowserCookies');
        await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
        await navigate('/kader/login', 'Username');
        await until(() => evaluate(`typeof Livewire !== "undefined" && typeof Alpine !== "undefined" && Livewire.all().length > 0`), 'Kader login hydration');
        const personalCredentials = { username: process.env.SIKAD_BROWSER_KADER_USERNAME, password: process.env.SIKAD_BROWSER_PASSWORD };
        for (const [field, value] of Object.entries(personalCredentials)) {
            const selector = field === 'username' ? 'input[autocomplete="username"]' : 'input[type="password"]';
            await evaluate(`(() => { const input = document.querySelector(${JSON.stringify(selector)}); input.focus(); input.value = ${JSON.stringify(value)}; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); })()`);
        }
        await evaluate(`document.querySelector('button[type=submit]').click()`);
        await until(() => evaluate(`location.pathname === '/kader' && document.body.innerText.includes('Belum ada penugasan aktif')`), 'Kader login');
        await evaluate(`document.querySelector('main a[href$="/profil-saya"]').focus()`);
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
        await until(() => evaluate(`location.pathname.endsWith('/profil-saya') && document.querySelector('main').innerText.includes('Identitas dan domisili')`), 'profile keyboard navigation');
        const mobile = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, masked: document.querySelector('main').innerText.includes('******') })`);
        if (mobile.overflow || !mobile.masked) throw new Error('Kader profile mobile check failed.');
        await navigate('/kader/riwayat-penugasan-saya', 'Belum ada riwayat');
        console.log(JSON.stringify({ desktop, mobile, focused, browser: (await send('Browser.getVersion')).product }));
    } else {
    await navigate('/admin/kaders', 'Kader Browser Sintetis');
    await writeFile(screenshotPrefix + '-desktop.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const desktop = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, hasStatus: document.body.innerText.includes('Tugas Wilayah aktif'), hasSearch: !!document.querySelector('input[type=search]') })`);
    if (desktop.overflow || !desktop.hasStatus || !desktop.hasSearch) throw new Error('Desktop controls or layout failed.');
    await navigate('/admin/kaders/' + record + '/edit', 'Nama lengkap');
    await evaluate(`document.getElementById([...document.querySelectorAll('label')].find(label => label.textContent.includes('Nama lengkap')).htmlFor).focus()`);
    const focus = [];
    for (let count = 0; count < 5; count++) {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        focus.push(await evaluate(`({ id: document.activeElement.id, tag: document.activeElement.tagName, label: !!document.querySelector('label[for="' + CSS.escape(document.activeElement.id) + '"]'), visible: document.activeElement.getBoundingClientRect().width > 0, outline: getComputedStyle(document.activeElement).outlineStyle, shadow: getComputedStyle(document.activeElement).boxShadow })`));
    }
    if (new Set(focus.map(item => item.id)).size < 3 || focus.some(item => !item.visible || !item.label)) throw new Error('Keyboard focus or labels failed.');
    await writeFile(screenshotPrefix + '-focus.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await navigate('/admin/kaders/create', 'Nama lengkap');
    const mobile = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, requiredFields: [...document.querySelectorAll('input[required],textarea[required]')].length, submit: [...document.querySelectorAll('button')].some(button => button.type === 'submit' && button.getBoundingClientRect().width > 0) })`);
    if (mobile.overflow || mobile.requiredFields < 3 || !mobile.submit) throw new Error('Mobile form layout failed.');
    await writeFile(screenshotPrefix + '-mobile.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    console.log(JSON.stringify({ desktop, focus, mobile, screenshots: screenshotPrefix, browser: (await send('Browser.getVersion')).product }));
    }
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
} finally {
    socket?.close();
    chrome.kill();
    await delay(500);
    if (!resolve(profile).startsWith(resolve(tmpdir()) + '\\sikad-f4-chrome-') && !resolve(profile).startsWith(resolve(tmpdir()) + '/sikad-f4-chrome-')) throw new Error('Unexpected browser profile path.');
    await rm(profile, { recursive: true, force: true }).catch(() => {});
}
