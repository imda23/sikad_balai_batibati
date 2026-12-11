import { spawn } from 'node:child_process';
import { mkdtemp, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, sep } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';

const [binary, base, , screenshotPrefix] = process.argv.slice(2);
const profile = await mkdtemp(join(tmpdir(), 'sikad-register-firefox-'));
const browser = spawn(binary, ['-headless', '-no-remote', '-profile', profile, '--remote-debugging-port', '0', 'about:blank'], { windowsHide: true });
let startup = '';
browser.stderr.on('data', chunk => { startup += chunk; });
let socket;

async function until(check, description) {
    const deadline = Date.now() + 45000;
    while (Date.now() < deadline) {
        const value = await check();
        if (value) return value;
        await delay(100);
    }
    throw new Error(`Timed out: ${description}`);
}

try {
    const endpoint = await until(() => startup.match(/WebDriver BiDi listening on (ws:\/\/127\.0\.0\.1:\d+)/)?.[1], 'Firefox startup');
    socket = new WebSocket(`${endpoint}/session`);
    await new Promise((resolve, reject) => {
        socket.addEventListener('open', resolve, { once: true });
        socket.addEventListener('error', () => reject(new Error('Firefox WebDriver connection failed.')), { once: true });
    });

    let sequence = 0;
    const pending = new Map();
    socket.addEventListener('message', event => {
        const response = JSON.parse(event.data);
        pending.get(response.id)?.(response);
    });
    function send(method, params = {}) {
        return new Promise((resolve, reject) => {
            const id = ++sequence;
            const deadline = setTimeout(() => {
                pending.delete(id);
                reject(new Error(`Firefox command timed out: ${method}`));
            }, 30000);
            pending.set(id, response => {
                pending.delete(id);
                clearTimeout(deadline);
                if (response.type === 'error') reject(new Error(`${method}: ${response.error}`));
                else resolve(response.result);
            });
            socket.send(JSON.stringify({ id, method, params }));
        });
    }

    const { capabilities } = await send('session.new', { capabilities: { alwaysMatch: {} } });
    const { context } = (await send('browsingContext.getTree')).contexts[0];
    async function evaluate(expression) {
        const result = await send('script.evaluate', { expression, target: { context }, awaitPromise: false });
        if (result.type === 'exception') throw new Error('Firefox page evaluation failed.');
        return result.result.value;
    }
    const navigate = path => send('browsingContext.navigate', { context, url: base + path, wait: 'interactive' });
    const resize = (width, height) => send('browsingContext.setViewport', { context, viewport: { width, height } });
    const key = value => send('input.performActions', { context, actions: [{ type: 'key', id: 'keyboard', actions: [
        { type: 'keyDown', value }, { type: 'keyUp', value },
    ] }] });

    async function login(panel, account) {
        await navigate(`/${panel}/login`);
        const username = 'input[autocomplete="username"]';
        const password = 'input[type="password"]';
        await until(() => evaluate(`Boolean(document.querySelector(${JSON.stringify(username)})?._x_model && document.querySelector(${JSON.stringify(password)})?._x_model)`), `${panel} login bindings`);
        for (const [selector, value] of [[username, account], [password, process.env.SIKAD_BROWSER_PASSWORD]]) {
            await evaluate(`(() => {
                const input = document.querySelector(${JSON.stringify(selector)});
                input.focus();
                input.value = ${JSON.stringify(value)};
                input.dispatchEvent(new Event('input', { bubbles: true }));
            })()`);
        }
        await key('\uE007');
        await until(() => evaluate(`location.pathname === '/${panel}' && document.querySelector('.fi-topbar img.sikad-admin-brand')?.naturalWidth > 0`), `${panel} login`);
    }

    await resize(1440, 1000);
    await login('admin', process.env.SIKAD_BROWSER_USERNAME);

    const registerReady = () => evaluate(`Boolean(document.querySelector('.fi-ta-search-field input')?._x_model) && document.querySelector('main')?.innerText.includes('Tanggal mulai')`);
    const overflow = () => evaluate('document.documentElement.scrollWidth > innerWidth + 2');
    await navigate('/admin/registers');
    await until(registerReady, 'Register loaded');
    const desktop = { overflow: await overflow() };
    const screenshot = await send('browsingContext.captureScreenshot', { context });
    await writeFile(`${screenshotPrefix}-desktop.png`, Buffer.from(screenshot.data, 'base64'));

    await evaluate(`document.querySelector('.fi-ta-search-field input').focus()`);
    const focus = [];
    for (let index = 0; index < 5; index++) {
        await key('\uE004');
        const name = await evaluate(`(() => {
            const active = document.activeElement;
            if (!active?.getClientRects().length) return '';
            return active.getAttribute('aria-label') || active.textContent?.trim() || active.getAttribute('title') || '';
        })()`);
        if (!name) throw new Error(`Register focus stop ${index + 1} was hidden or unnamed.`);
        focus.push(name);
    }
    await evaluate(`(() => {
        const input = document.querySelector('.fi-ta-search-field input');
        input.value = 'Firefox tanpa hasil sintetis';
        input.dispatchEvent(new Event('input', { bubbles: true }));
    })()`);
    await until(() => evaluate(`document.querySelector('.fi-ta').textContent.includes('Belum ada keanggotaan sesuai filter')`), 'Register empty search');

    await resize(390, 844);
    await navigate('/admin/registers');
    await until(registerReady, 'Narrow Register loaded');
    const mobile = { overflow: await overflow() };

    await send('storage.deleteCookies');
    await login('kader', process.env.SIKAD_BROWSER_KADER_USERNAME);
    const profileLink = `document.querySelector('main a[href$="/profil-saya"]')`;
    await until(() => evaluate(`Boolean((${profileLink})?.getClientRects().length)`), 'Kader profile link visible');
    await evaluate(`(${profileLink}).focus()`);
    await key('\uE007');
    await until(() => evaluate(`location.pathname.endsWith('/profil-saya') && document.querySelector('main')?.innerText.includes('Identitas dan domisili')`), 'Kader profile keyboard navigation');
    const kader = { overflow: await overflow(), masked: await evaluate(`document.querySelector('main').innerText.includes('******')`) };
    console.log(JSON.stringify({ desktop, mobile, focus, kader, browser: `Firefox ${capabilities.browserVersion}` }));
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
} finally {
    socket?.close();
    browser.kill();
    const resolvedProfile = resolve(profile);
    if (!resolvedProfile.startsWith(`${resolve(tmpdir())}${sep}sikad-register-firefox-`)) throw new Error('Unexpected Firefox profile path.');
    await rm(resolvedProfile, { recursive: true, force: true, maxRetries: 2, retryDelay: 200 }).catch(() => {});
}
