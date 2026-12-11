import { spawn } from 'node:child_process';
import { createHmac } from 'node:crypto';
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
    const target = await until(async () => {
        const response = await fetch(`http://127.0.0.1:${port}/json/list`, { signal: AbortSignal.timeout(5000) });
        if (!response.ok) return false;
        return (await response.json()).find(candidate => candidate.type === 'page' && candidate.webSocketDebuggerUrl);
    }, 'browser page target');
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    let sequence = 0;
    const livewireResponses = [];
    let kaderLoginRequest;
    let inspectKaderLogin = false;
    let browserDialog;
    const pending = new Map(); const pendingTimer = new Map();
    socket.onmessage = event => {
        const message = JSON.parse(event.data);
        if (message.method === 'Page.javascriptDialogOpening') browserDialog = message.params;
        if (inspectKaderLogin && message.method === 'Network.requestWillBeSent' && new URL(message.params.request.url).pathname.endsWith('/update')) {
            const component = JSON.parse(message.params.request.postData ?? '{}').components?.find(entry =>
                entry.calls?.some(call => call.method === 'authenticate'));
            if (component) {
                kaderLoginRequest = {
                    usernameMatches: component.updates?.['data.username'] === process.env.SIKAD_BROWSER_KADER_USERNAME,
                    passwordMatches: component.updates?.['data.password'] === process.env.SIKAD_BROWSER_PASSWORD,
                };
            }
        }
        if (message.method === 'Network.responseReceived' && new URL(message.params.response.url).pathname.endsWith('/update')) {
            livewireResponses.push({ id: message.params.requestId, status: message.params.response.status });
        }
        if (message.id && pending.has(message.id)) {
            const { resolve, reject } = pending.get(message.id);
            pending.delete(message.id); clearTimeout(pendingTimer.get(message.id)); pendingTimer.delete(message.id);
            message.error ? reject(new Error(message.error.message)) : resolve(message.result);
        }
    };
    const send = (method, params = {}) => new Promise((resolve, reject) => { const id = ++sequence; pending.set(id, { resolve, reject }); pendingTimer.set(id, setTimeout(() => { pending.delete(id); pendingTimer.delete(id); reject(new Error('Browser command timed out: ' + method)); }, record === 'k08' ? 60000 : method === 'Page.navigate' ? 30000 : 10000)); socket.send(JSON.stringify({ id, method, params })); });
    const evaluate = async expression => {
        const result = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (result.exceptionDetails) throw new Error('Browser evaluation failed.');
        return result.result.value;
    };
    async function pressKey(key, windowsVirtualKeyCode) {
        const params = { key, code: key, windowsVirtualKeyCode };
        await send('Input.dispatchKeyEvent', { type: 'keyDown', ...params, ...(key === 'Enter' ? { text: '\r' } : {}) });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', ...params });
    }
    async function setBrowserZoom(factor) {
        await send('Page.navigate', { url: 'chrome://settings/appearance' });
        await until(() => evaluate(`typeof chrome.settingsPrivate?.setDefaultZoom === 'function'`), 'Chrome zoom setting');
        await evaluate(`chrome.settingsPrivate.setDefaultZoom(${factor})`);
        await until(() => evaluate(`new Promise(resolve => chrome.settingsPrivate.getDefaultZoom(value => resolve(Math.abs(value - ${factor}) < 0.01)))`), 'Chrome zoom applied');
    }
    async function checkPasswordValidation(panel, expectedWidth) {
        await navigate(`/${panel}/ubah-password`, 'Password lama');
        const form = `document.querySelector('main form:has(input[autocomplete="current-password"])')`;
        const fields = `Array.from((${form}).querySelectorAll('input[type=password]'))`;
        await until(() => evaluate(`(${fields}).length === 3 && (${fields}).every(input => input._x_model)`), `${panel} password field bindings`);
        const layout = await evaluate(`(() => {
            const inputs = ${fields};
            return { width: innerWidth, ratio: devicePixelRatio, overflow: document.documentElement.scrollWidth > innerWidth + 2,
                labelled: inputs.every(input => input.required && input.labels.length > 0 && input.getBoundingClientRect().height >= 44) };
        })()`);
        if (layout.width !== expectedWidth || Math.abs(layout.ratio - 2) > 0.01 || layout.overflow || !layout.labelled) {
            throw new Error(`${panel} password form at 200%: ${JSON.stringify(layout)}`);
        }
        await evaluate(`(${fields})[0].focus()`);
        const values = ['kata sandi lama keliru', 'kata sandi baru sintetis', 'kata sandi baru sintetis'];
        for (const [index, value] of values.entries()) {
            await until(() => evaluate(`document.activeElement === (${fields})[${index}]`), `${panel} password focus order`);
            await send('Input.insertText', { text: value });
            await until(() => evaluate(`(${fields})[${index}]._x_model.get() === ${JSON.stringify(value)}`), `${panel} password input binding`);
            await pressKey('Tab', 9);
            await pressKey('Tab', 9);
        }
        if (!await evaluate(`document.activeElement === (${form}).querySelector('button[type=submit]')`)) {
            throw new Error(`${panel} password submit was not reachable in keyboard order.`);
        }
        await pressKey('Enter', 13);
        await until(() => evaluate(`(() => {
            const input = (${fields})[0];
            const describedBy = (input.getAttribute('aria-describedby') ?? '').split(/\\s+/);
            return input.getAttribute('aria-invalid') === 'true' && describedBy.some(id => {
                const error = document.getElementById(id);
                return error?.getClientRects().length && /password lama/i.test(error.textContent);
            });
        })()`), `${panel} visible and associated password validation`);
    }
    async function navigate(path, text) {
        try { await send('Page.navigate', { url: base + path }); } catch (error) { throw new Error(path + ': ' + error.message); }
        try {
            await until(() => evaluate(`location.pathname === ${JSON.stringify(path)} && document.body?.innerText.includes(${JSON.stringify(text)})`), path);
        } catch (error) {
            const state = await evaluate(`({ path: location.pathname, title: document.title, ready: document.readyState })`);
            throw new Error(error.message + ' ' + JSON.stringify({ ...state, livewireResponses }));
        }
    }
    await send('Page.enable');
    await send('Network.enable');
    await send('Network.setBlockedURLs', { urls: ['https://ui-avatars.com/*'] });
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    await navigate('/admin/login', 'Username');
    if (record !== 'k08' && record !== 'mfa') {
        const login = await evaluate(`({
            overflow: document.documentElement.scrollWidth > innerWidth + 2,
            kaderLink: !!document.querySelector('a[href$="/kader/login"]'),
            height: document.querySelector('input[autocomplete="username"]').getBoundingClientRect().height
        })`);
        if (login.overflow || login.kaderLink || login.height < 44) throw new Error('Admin login layout or feature flag failed.');
        await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
        const mobileLogin = await evaluate(`document.documentElement.scrollWidth <= innerWidth + 2 &&
            getComputedStyle(document.querySelector('.sikad-login-photo')).display === 'none'`);
        if (!mobileLogin) throw new Error('Mobile Admin login layout failed.');
        await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    }
    await until(() => evaluate(`Boolean(document.querySelector('input[autocomplete="username"]')?._x_model &&
        document.querySelector('input[type="password"]')?._x_model)`), 'Admin login field bindings');
    const credentials = { username: process.env.SIKAD_BROWSER_USERNAME, password: process.env.SIKAD_BROWSER_PASSWORD };
    for (const [field, value] of Object.entries(credentials)) {
        const selector = field === 'username' ? 'input[autocomplete="username"]' : 'input[type="password"]';
        const filled = await evaluate(`(() => { const input = document.querySelector(${JSON.stringify(selector)}); if (!input) return false; input.focus(); input.value = ${JSON.stringify(value)}; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); return true; })()`);
        if (!filled) throw new Error('Login field missing.');
    }
    if (record === 'k08') {
        await until(() => evaluate(`(() => {
            const photo = document.querySelector('.sikad-login-photo img');
            return photo?.src.endsWith('/images/hal_login.jpg') && photo.naturalWidth > 0 && photo.getClientRects().length > 0;
        })()`), 'visible login photo');
        await writeFile(join(tmpdir(), 'sikad-login-desktop.png'), Buffer.from((await send('Page.captureScreenshot', { format: 'png' })).data, 'base64'));
        await evaluate(`document.querySelector('[data-username-storage-key] input[type=checkbox]').click()`);
    }
    await evaluate(`document.querySelector('button[type=submit]').click()`);
    if (record === 'mfa' && process.env.SIKAD_BROWSER_MFA_TEST_CODE) {
        await until(() => evaluate(`Boolean(document.querySelector('#multiFactorChallengeForm input[inputmode=numeric]'))`), 'TOTP challenge');
        for (const [selector, value] of [
            ['#multiFactorChallengeForm input[type=password]', credentials.password],
            ['#multiFactorChallengeForm input[inputmode=numeric]', process.env.SIKAD_BROWSER_MFA_TEST_CODE],
        ]) {
            await evaluate(`document.querySelector(${JSON.stringify(selector)}).focus()`);
            await send('Input.insertText', { text: value });
        }
        await evaluate(`document.querySelector('#multiFactorChallengeForm button[type=submit]').click()`);
        await until(() => evaluate(`location.pathname === '/admin'`), 'dashboard after TOTP verification');
        console.log('TOTP sign-in verified.');
    } else if (record === 'mfa') {
        try {
            await until(() => evaluate(`location.pathname.endsWith('/set-up') &&
                document.body.innerText.includes('Siapkan aplikasi autentikator')`), 'mandatory authenticator setup');
        } catch (error) {
            const state = await evaluate(`({ path: location.pathname, title: document.title, ready: document.readyState })`);
            throw new Error(error.message + ' ' + JSON.stringify({ ...state, livewireResponses }));
        }
        await until(() => evaluate(`typeof Livewire !== 'undefined' && Livewire.all().length > 0`), 'setup hydration');
        const secret = await evaluate(`document.body.innerText.match(/\\b[A-Z2-7]{16}\\b/)?.[0]`);
        if (!secret) throw new Error('Authenticator setup key missing.');
        const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        const bits = [...secret].map(char => alphabet.indexOf(char).toString(2).padStart(5, '0')).join('');
        const key = Buffer.from(bits.match(/.{8}/g).map(byte => parseInt(byte, 2)));
        const counter = Buffer.alloc(8);
        counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
        const digest = createHmac('sha1', key).update(counter).digest();
        const code = String((digest.readUInt32BE(digest.at(-1) & 15) & 0x7fffffff) % 1000000).padStart(6, '0');
        for (const [selector, value] of [['input[autocomplete="current-password"]', credentials.password], ['input[autocomplete="one-time-code"]', code]]) {
            await evaluate(`(() => { const input = document.querySelector(${JSON.stringify(selector)});
                input.focus(); input.value = ${JSON.stringify(value)};
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            })()`);
        }
        await evaluate(`[...document.querySelectorAll('button')].find(button => button.textContent.trim() === 'Simpan autentikator').focus()`);
        await pressKey('Enter', 13);
        try {
            await until(() => evaluate(`document.body.innerText.includes('Kode cadangan baru') &&
                (document.body.innerText.match(/\\b[A-Za-z0-9]{10}-[A-Za-z0-9]{10}\\b/g) ?? []).length === 8`), 'eight recovery codes');
        } catch (error) {
            const state = await evaluate(`({ path: location.pathname, resultVisible: document.body.innerText.includes('Kode cadangan baru'),
                validationFailed: document.body.innerText.includes('Verifikasi gagal') })`);
            throw new Error(error.message + ' ' + JSON.stringify({ ...state, livewireResponses }));
        }
        await navigate('/admin', 'Dashboard');
        console.log('Authenticator enrollment and dashboard access verified.');
    } else {
    const visibleBrand = `[...document.querySelectorAll('.fi-topbar img.sikad-admin-brand')].some(logo =>
        logo.src.endsWith('/images/logo-sikad-hitam.svg') && logo.naturalWidth > 0 && logo.getClientRects().length > 0)`;
    await until(() => evaluate(`location.pathname === '/admin' && (${visibleBrand})`), 'Admin login and visible logo');
    if (record === 'k08') {
        await writeFile(join(tmpdir(), 'sikad-admin-desktop.png'), Buffer.from((await send('Page.captureScreenshot', { format: 'png' })).data, 'base64'));
        await navigate('/admin/pendataan-tpk', 'Bentuk tim');
        const createTeam = "[...document.querySelectorAll('button')].find(button => button.textContent.trim() === 'Bentuk tim')";
        await until(() => evaluate('typeof Livewire !== "undefined" && Livewire.all().length > 0 && Boolean(' + createTeam + ')'), 'TPK table hydration');
        for (let tabs = 0; tabs < 70 && !await evaluate(`document.activeElement === (${createTeam})`); tabs++) {
            await pressKey('Tab', 9);
        }
        if (!await evaluate(`document.activeElement === (${createTeam})`)) throw new Error('TPK button could not be reached with Tab.');
        await evaluate(`window.tpkRequest = null;
            Livewire.hook('request', ({ succeed, fail }) => {
                window.tpkRequest = 'sent';
                succeed(({ status }) => { window.tpkRequest = status; });
                fail(({ status }) => { window.tpkRequest = status; });
            }); true`);
        await pressKey('Enter', 13);
        const teamDialog = 'document.querySelector(".fi-modal-open .fi-modal-window")';
        try {
            await until(() => evaluate(`Boolean((${teamDialog})?.querySelector('input[type=date]')?.getClientRects().length)`), 'desktop TPK dialog');
        } catch (error) {
            const state = await evaluate(`({ request: window.tpkRequest, open: !!(${teamDialog}),
                focus: document.activeElement?.tagName })`);
            throw new Error(error.message + ' ' + JSON.stringify(state));
        }
        await until(() => evaluate(`(${teamDialog}).contains(document.activeElement)`), 'TPK dialog focus');
        if (!await evaluate('document.documentElement.scrollWidth <= innerWidth + 2')) throw new Error('Desktop TPK table overflow.');
        const villageControl = `(${teamDialog})?.querySelector('button[aria-haspopup=listbox]')`;
        await until(() => evaluate(`Boolean(${villageControl})`), 'TPK village selector hydration');
        await evaluate(`(${villageControl}).focus()`);
        await pressKey('Enter', 13);
        await until(() => evaluate(`document.activeElement?.matches('input') && (${teamDialog}).contains(document.activeElement)`), 'TPK village search focus');
        try {
            await until(() => evaluate(`[...document.querySelectorAll('[role=option]')].some(option => option.getClientRects().length && option.textContent.trim() === 'Desa Pembentukan Browser')`), 'TPK initial village options');
        } catch (error) {
            const options = await evaluate(`[...document.querySelectorAll('[role=listbox]')].map(list => ({ busy: list.getAttribute('aria-busy'), count: list.querySelectorAll('[role=option]').length }))`);
            const responses = await Promise.all(livewireResponses.map(async ({ id, status }) => {
                try {
                    const { body } = await send('Network.getResponseBody', { requestId: id });
                    return { status, expectedVillage: body.includes('Desa Pembentukan Browser'), returns: JSON.parse(body).components?.map(component => component.effects?.returns?.map(value => Array.isArray(value) ? value.length : typeof value)) };
                } catch {
                    return { status };
                }
            }));
            throw new Error(error.message + ' ' + JSON.stringify({ options, responses }));
        }
        await send('Input.insertText', { text: 'Desa Pembentukan Browser' });
        try {
            await until(() => evaluate(`[...document.querySelectorAll('[role=option]')].filter(
                option => option.getClientRects().length && option.innerText.trim() === 'Desa Pembentukan Browser'
            ).length === 1`), 'TPK village search result');
        } catch (error) {
            const state = await evaluate(`({ search: document.activeElement?.value,
                optionCount: (${teamDialog})?.querySelectorAll('[role=option]').length,
                expectedOption: (${teamDialog})?.innerText.includes('Desa Pembentukan Browser') })`);
            throw new Error(error.message + ' ' + JSON.stringify(state));
        }
        await pressKey('ArrowDown', 40);
        await pressKey('Enter', 13);
        await until(() => evaluate(`(${villageControl})?.innerText.includes('Desa Pembentukan Browser')`), 'TPK village selection');
        await evaluate(`(() => {
            const form = ${teamDialog};
            const date = form.querySelector('input[type=date]');
            date.value = '2025-01-01';
            date.dispatchEvent(new Event('input', { bubbles: true }));
            date.dispatchEvent(new Event('change', { bubbles: true }));
            form.querySelector('button[type=submit]').focus();
            window.tpkRequest = null;
            window.tpkNoticeSeen = false;
            const observer = new MutationObserver(() => {
                if (!document.body.innerText.includes('Data TPK diperbarui')) return;
                window.tpkNoticeSeen = true;
                observer.disconnect();
            });
            observer.observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true });
        })()`);
        await pressKey('Enter', 13);
        try {
            await until(() => evaluate(`document.querySelector('table')?.innerText.includes('Desa Pembentukan Browser')
                && window.tpkNoticeSeen`), 'new TPK team and success notification');
        } catch (error) {
            const state = await evaluate(`({ request: window.tpkRequest,
                saved: document.querySelector('table')?.innerText.includes('Desa Pembentukan Browser'),
                dialog: (${teamDialog})?.innerText.slice(0, 500),
                notices: [...document.querySelectorAll('.fi-no-notification')].map(notice => notice.innerText)
            })`);
            throw new Error(error.message + ' ' + JSON.stringify(state));
        }
        await navigate('/admin/akun-kader', 'Buat akun Kader');
        const desktop = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2 })`);
        if (desktop.overflow) throw new Error('Admin account page overflow.');
        const resetTrigger = `[...document.querySelectorAll('tr')].find(row =>
            [...row.cells].some(cell => cell.textContent.trim() === 'k08.for-reset'))?.querySelector('button[aria-label="Aksi lainnya"]')`;
        await until(() => evaluate(`(() => {
            const trigger = ${resetTrigger};
            return !!trigger?.closest('.fi-dropdown')?._x_dataStack && trigger.getClientRects().length > 0;
        })()`), 'account action menu hydration');
        const trigger = await evaluate(`(() => {
            const rect = (${resetTrigger}).getBoundingClientRect();
            return { x: rect.x + rect.width / 2, y: rect.y + rect.height / 2 };
        })()`);
        await send('Input.dispatchMouseEvent', { type: 'mousePressed', ...trigger, button: 'left', clickCount: 1 });
        await send('Input.dispatchMouseEvent', { type: 'mouseReleased', ...trigger, button: 'left', clickCount: 1 });
        const resetAction = `[...document.querySelectorAll('.fi-dropdown-list-item')].find(item => item.textContent.includes('Atur ulang kata sandi') && item.getClientRects().length)`;
        await until(() => evaluate(`Boolean(${resetAction})`), 'visible reset password action');
        await evaluate(`${resetAction}.click()`);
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
        if (!await evaluate(`document.querySelector('dialog[open] [x-ref="username"]')?.textContent === 'k08.for-reset'`)) {
            throw new Error('Password dialog did not identify the reset account.');
        }
        const focused = await evaluate(`document.activeElement.textContent.trim() === 'Tutup'`);
        if (!focused) throw new Error('Password dialog did not receive keyboard focus.');
        await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
        await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
        await until(() => evaluate(`!document.querySelector('dialog[open]') && !document.querySelector('[x-ref="password"]').textContent`), 'secret cleared on close');

        const adminReportPeriod = process.env.SIKAD_BROWSER_R1_ADMIN_PERIOD;
        const adminReportQuery = new URLSearchParams({ desa: process.env.SIKAD_BROWSER_R1_VILLAGE, periode: adminReportPeriod });
        await setBrowserZoom(2);
        await send('Page.navigate', { url: `${base}/admin/register-r1-pus?${adminReportQuery}` });
        await until(() => evaluate(`Boolean(document.querySelector('#catatan')?._x_model)`), 'Admin R1/PUS correction form ready');
        const zoomed = await evaluate(`({ width: innerWidth, ratio: devicePixelRatio, overflow: document.documentElement.scrollWidth > innerWidth + 2 })`);
        if (zoomed.width !== 720 || Math.abs(zoomed.ratio - 2) > 0.01 || zoomed.overflow) {
            throw new Error('Admin R1/PUS 200% browser zoom failed: ' + JSON.stringify(zoomed));
        }
        await evaluate(`document.querySelector('#catatan').focus()`);
        await send('Input.insertText', { text: 'Catatan browser sintetis' });
        await evaluate(`setTimeout(() => document.querySelector('#catatan').form.requestSubmit(), 0); true`);
        await until(() => browserDialog?.type === 'confirm', 'Admin R1/PUS correction confirmation');
        const expectedCorrectionPrompt = `Kembalikan laporan Desa TPK Browser periode ${adminReportPeriod} kepada PPKBD untuk koreksi?`;
        const correctionPromptMatches = browserDialog.message === expectedCorrectionPrompt;
        await send('Page.handleJavaScriptDialog', { accept: false });
        if (!correctionPromptMatches) throw new Error('Correction confirmation did not identify the village and period.');
        await until(() => evaluate(`document.querySelector('#catatan')?.value === 'Catatan browser sintetis'`), 'Admin correction preserved after cancellation');
        browserDialog = undefined;
        await checkPasswordValidation('admin', 720);
        await setBrowserZoom(1);

        await send('Network.enable');
        await send('Network.clearBrowserCookies');
        await navigate('/admin/login', 'Masuk ke Panel Admin');
        await until(() => evaluate(`(() => {
            const username = document.querySelector('[autocomplete=username]');
            return username?.value === ${JSON.stringify(credentials.username)} &&
                document.querySelector('[data-username-storage-key] input[type=checkbox]').checked;
        })()`), 'remembered Admin username restored after login session ended');
        await evaluate(`document.querySelector('[data-username-storage-key] input[type=checkbox]').click()`);
        await until(() => evaluate(`localStorage.getItem('sikad.login.username.admin') === null`), 'remembered username removed');

        await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
        await navigate('/kader/login', 'Username');
        await until(() => evaluate(`Boolean(document.querySelector('input[autocomplete="username"]')?._x_model &&
            document.querySelector('input[type="password"]')?._x_model)`), 'Kader login field bindings');
        const personalCredentials = { username: process.env.SIKAD_BROWSER_KADER_USERNAME, password: process.env.SIKAD_BROWSER_PASSWORD };
        for (const [field, value] of Object.entries(personalCredentials)) {
            const selector = field === 'username' ? 'input[autocomplete="username"]' : 'input[type="password"]';
            const focused = await evaluate(`(() => {
                const input = document.querySelector(${JSON.stringify(selector)});
                if (!input) return false;
                input.focus();
                input.select();
                return document.activeElement === input;
            })()`);
            if (!focused) throw new Error('Kader login field could not receive focus.');
            await send('Input.insertText', { text: value });
            await until(() => evaluate(`document.querySelector(${JSON.stringify(selector)})?._x_model?.get() === ${JSON.stringify(value)}`), `Kader ${field} bound to Livewire`);
        }
        const responseCountBeforeLogin = livewireResponses.length;
        inspectKaderLogin = true;
        await pressKey('Enter', 13);
        try {
            await until(() => evaluate(`location.pathname === '/kader' && Boolean(document.querySelector('main a[href$="/profil-saya"]'))`), 'Kader login');
        } catch (error) {
            const state = await evaluate(`({ path: location.pathname, title: document.title,
                validation: Boolean(document.querySelector('.sikad-login-error, [aria-invalid="true"]')) })`);
            throw new Error(error.message + ' ' + JSON.stringify({ ...state, request: kaderLoginRequest, statuses: livewireResponses.slice(responseCountBeforeLogin).map(response => response.status) }));
        }
        inspectKaderLogin = false;
        await until(() => evaluate(visibleBrand), 'visible Kader logo');
        await writeFile(join(tmpdir(), 'sikad-kader-mobile.png'), Buffer.from((await send('Page.captureScreenshot', { format: 'png' })).data, 'base64'));
        await evaluate(`document.querySelector('main a[href$="/profil-saya"]').focus()`);
        await pressKey('Enter', 13);
        await until(() => evaluate(`location.pathname.endsWith('/profil-saya') && document.querySelector('main').innerText.includes('Identitas dan domisili')`), 'profile keyboard navigation');
        const mobile = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, masked: document.querySelector('main').innerText.includes('******') })`);
        if (mobile.overflow || !mobile.masked) throw new Error('Kader profile mobile check failed.');
        await navigate('/kader/riwayat-penugasan-saya', 'Kader PKK · Desa TPK Browser');
        if (!await evaluate(`(() => {
            const main = document.querySelector('main');
            const history = [...main.querySelectorAll('.fi-section')].find(section => section.innerText.includes('Kader PKK'));
            return document.documentElement.scrollWidth <= innerWidth + 2
                && history?.innerText.includes('1 Januari 2025')
                && history.innerText.includes('Aktif')
                && !main.innerText.includes('Desa TPK Akun Lain');
        })()`)) throw new Error('Mobile TPK history content, isolation, or layout failed.');

        const registerPath = '/kader/register-r1-pus';
        const registerQuery = new URLSearchParams({ desa: process.env.SIKAD_BROWSER_R1_VILLAGE, periode: process.env.SIKAD_BROWSER_R1_PERIOD });
        await send('Page.navigate', { url: `${base}${registerPath}?${registerQuery}` });
        const addRow = `[...document.querySelectorAll('button')].find(button => button.textContent.trim() === 'Tambah pasangan')`;
        await until(() => evaluate(`Boolean((${addRow})?._x_marker && Livewire.all().length > 0)`), 'R1/PUS form hydration');
        await evaluate(`(${addRow}).click()`);
        const husbandName = `document.querySelector('input[id$=".nama_suami"]')`;
        await until(() => evaluate(`Boolean((${husbandName})?._x_model)`), 'R1/PUS couple row added');
        await evaluate(`(${husbandName}).focus()`);
        await pressKey('Home', 36);
        await send('Input.insertText', { text: 'Suami Browser Sintetis' });
        await evaluate(`document.querySelector('button[aria-label="Hapus"]').click()`);
        await until(() => evaluate(`document.querySelector('.fi-modal-open')?.innerText.includes('Hapus baris pasangan?')`), 'R1/PUS delete confirmation');
        await pressKey('Escape', 27);
        await until(() => evaluate(`!document.querySelector('.fi-modal-open')`), 'R1/PUS delete cancelled');
        await evaluate(`setTimeout(() => [...document.querySelectorAll('main a')].find(link => link.textContent.trim() === 'Kembali').click(), 0); true`);
        await until(() => browserDialog?.type === 'beforeunload', 'R1/PUS unsaved changes warning');
        await send('Page.handleJavaScriptDialog', { accept: false });
        const registerPreserved = await evaluate(`(${husbandName})?.value === 'Suami Browser Sintetis'`);
        if (!registerPreserved) throw new Error('R1/PUS draft disappeared after cancelling navigation.');
        browserDialog = undefined;
        const zoomNavigation = send('Page.navigate', { url: 'chrome://settings/appearance' });
        await until(() => browserDialog?.type === 'beforeunload', 'R1/PUS leave confirmed');
        await send('Page.handleJavaScriptDialog', { accept: true });
        await zoomNavigation;
        await send('Emulation.setDeviceMetricsOverride', { width: 780, height: 844, deviceScaleFactor: 1, mobile: false });
        await setBrowserZoom(2);
        await checkPasswordValidation('kader', 390);
        console.log(JSON.stringify({ desktop, mobile, focused, registerPreserved, browser: (await send('Browser.getVersion')).product }));
    } else {
    await until(() => evaluate(`document.querySelector('.sikad-admin-brand') &&
        document.body.innerText.includes('Kader Wilayah aktif')`), 'Admin dashboard shell and assignment summary');
    await writeFile(screenshotPrefix + '-dashboard.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    const chartSummary = '.sikad-chart-data summary';
    await until(() => evaluate(`!!document.querySelector('${chartSummary}')`), 'dashboard chart table');
    const chartFocused = await evaluate(`(() => {
        const summary = document.querySelector('${chartSummary}');
        summary.focus();
        return document.activeElement === summary;
    })()`);
    if (!chartFocused) throw new Error('Chart data summary could not receive focus.');
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: ' ', code: 'Space', text: ' ', windowsVirtualKeyCode: 32 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: ' ', code: 'Space', windowsVirtualKeyCode: 32 });
    const chartRows = await evaluate(`document.querySelectorAll('.sikad-chart-data[open] tbody tr').length`);
    if (chartRows !== 5) throw new Error(`Keyboard activation revealed ${chartRows} of 5 chart data rows.`);
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    if (!await evaluate(`document.documentElement.scrollWidth <= innerWidth + 2`)) throw new Error('Mobile Admin dashboard overflow.');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false });
    await navigate('/admin/kaders/create', 'Tambah Kader');
    await until(() => evaluate("document.body.innerText.includes('Simpan dan tambah lagi')"), 'localized Kader create action');
    await navigate('/admin/kaders', 'Kader Browser Sintetis');
    const primaryAction = await evaluate(`(() => {
        const button = document.querySelector('.fi-header .fi-btn.fi-color-primary');
        if (!button) return false;
        const style = getComputedStyle(button);
        return style.backgroundColor === 'rgb(35, 105, 175)' && style.color === 'rgb(255, 255, 255)';
    })()`);
    if (!primaryAction) throw new Error('Admin primary action does not use the shared theme colors.');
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
    await navigate('/admin/kaders', 'Kader Browser Sintetis');
    const mobileList = await evaluate(`({
        overflow: document.documentElement.scrollWidth > innerWidth + 2,
        labels: [...document.querySelectorAll('.fi-ta-cell-label')].some(label => label.getBoundingClientRect().width > 0)
    })`);
    if (mobileList.overflow || !mobileList.labels) throw new Error('Mobile Kader list layout or labels failed.');
    await navigate('/admin/kaders/create', 'Nama lengkap');
    const mobile = await evaluate(`({ width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth + 2, requiredFields: [...document.querySelectorAll('input[required],textarea[required]')].length, submit: [...document.querySelectorAll('button')].some(button => button.type === 'submit' && button.getBoundingClientRect().width > 0) })`);
    if (mobile.overflow || mobile.requiredFields < 3 || !mobile.submit) throw new Error('Mobile form layout failed.');
    await writeFile(screenshotPrefix + '-mobile.png', Buffer.from((await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false })).data, 'base64'));
    console.log(JSON.stringify({ desktop, focus, mobile, screenshots: screenshotPrefix, browser: (await send('Browser.getVersion')).product }));
    }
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
