import { spawn } from 'node:child_process';
import { mkdtemp, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const [chromePath, base, record, screenshotPrefix] = process.argv.slice(2);
const profile = await mkdtemp(join(tmpdir(), 'sikad-f3-chrome-'));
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
    const target = await until(async () => {
        const response = await fetch(`http://127.0.0.1:${port}/json/list`, { signal: AbortSignal.timeout(5000) });
        if (!response.ok) return null;
        return (await response.json()).find(target => target.type === 'page' && target.url === 'about:blank');
    }, 'Chrome DevTools page');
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
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    await navigate('/admin/login', 'Username');
    await until(() => evaluate(`Boolean(window.Livewire?.all().length)`), 'Livewire login form');
    const credentials = { username: process.env.SIKAD_BROWSER_USERNAME, password: process.env.SIKAD_BROWSER_PASSWORD };
    for (const [field, value] of Object.entries(credentials)) {
        const selector = field === 'username' ? 'input[autocomplete="username"]' : 'input[type="password"]';
        const focused = await evaluate(`(() => {
            const input = document.querySelector(${JSON.stringify(selector)});
            input?.focus();
            return Boolean(input && document.activeElement === input);
        })()`);
        if (!focused) throw new Error('Login field cannot receive focus.');
        await send('Input.insertText', { text: value });
    }
    await evaluate(`document.querySelector('button[type=submit]').click()`);
    try {
        await until(() => evaluate(`['/admin', '/admin/'].includes(location.pathname) && document.readyState === 'complete' && Boolean(document.querySelector('.fi-sidebar'))`), 'Admin login');
    } catch (error) {
        const state = await evaluate(`({ path: location.pathname, rejected: document.body.innerText.includes('Tidak dapat masuk'), error: document.title.includes('Server Error') })`);
        throw new Error(error.message + ': ' + JSON.stringify(state));
    }
    await navigate('/admin/plkbs', 'Petugas Browser Sintetis');
    const plkbMenu = '[data-sikad-sidebar-dropdown]:has(> details > summary[aria-label="Data PLKB"])';
    const dropdown = await evaluate(`(() => {
        const details = document.querySelector(${JSON.stringify(plkbMenu)})?.querySelector('details');
        if (!details?.open || details.closest('.fi-sidebar-group')?.querySelector('.fi-sidebar-group-label')?.textContent.trim() !== 'Master Data') return null;
        return [...details.querySelectorAll('a')].map(link => ({
            label: link.textContent.trim(),
            path: new URL(link.href).pathname,
            active: link.getAttribute('aria-current') === 'page',
        }));
    })()`);
    if (dropdown?.length !== 2 || dropdown[0].label !== 'Data PLKB' || dropdown[0].path !== '/admin/plkbs' || !dropdown[0].active || dropdown[1].label !== 'Penugasan PLKB' || dropdown[1].path !== '/admin/penugasan-plkbs') {
        throw new Error('PLKB sidebar hierarchy, links or active state failed.');
    }
    const detailsSelector = JSON.stringify(plkbMenu + ' > details');
    await evaluate(`document.querySelector(${detailsSelector}).querySelector('summary').focus()`);
    for (const open of [false, true]) {
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
        await until(() => evaluate(`document.querySelector(${detailsSelector}).open === ${open}`), 'PLKB dropdown keyboard toggle');
    }
    await evaluate(`document.querySelector(${detailsSelector}).querySelectorAll('a')[1].click()`);
    await until(() => evaluate(`location.pathname === ${JSON.stringify(dropdown[1].path)} && document.querySelector(${detailsSelector})?.open && document.querySelector(${detailsSelector})?.querySelectorAll('a')[1]?.getAttribute('aria-current') === 'page'`), 'Penugasan PLKB navigation');
    await navigate('/admin/plkbs', 'Petugas Browser Sintetis');
    await writeFile(screenshotPrefix + '-desktop.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const desktop = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, hasStatus: document.body.innerText.includes('Aktif'), hasSearch: !!document.querySelector('input[type=search]') })`);
    if (desktop.overflow || !desktop.hasStatus || !desktop.hasSearch) throw new Error('Desktop controls or layout failed.');
    await navigate('/admin/plkbs/' + record + '/edit', 'Nama lengkap');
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
    await navigate('/admin/plkbs/create', 'Nama lengkap');
    const mobile = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, requiredFields: [...document.querySelectorAll('input[required],textarea[required]')].length, submit: [...document.querySelectorAll('button')].some(button => button.type === 'submit' && button.getBoundingClientRect().width > 0) })`);
    if (mobile.overflow || mobile.requiredFields < 8 || !mobile.submit) throw new Error('Mobile form layout failed.');
    await writeFile(screenshotPrefix + '-mobile.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    console.log(JSON.stringify({ desktop, focus, mobile, screenshots: screenshotPrefix, browser: (await send('Browser.getVersion')).product }));
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
} finally {
    socket?.close();
    chrome.kill();
    await delay(500);
    if (!resolve(profile).startsWith(resolve(tmpdir()) + '\\sikad-f3-chrome-') && !resolve(profile).startsWith(resolve(tmpdir()) + '/sikad-f3-chrome-')) throw new Error('Unexpected browser profile path.');
    await rm(profile, { recursive: true, force: true }).catch(() => {});
}
