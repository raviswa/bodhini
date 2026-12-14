const app = document.querySelector('[data-parent-app]');
const loginPanel = app?.querySelector('[data-login-panel]');
const childrenPanel = app?.querySelector('[data-children-panel]');

const storageKey = 'bodhini-parent-token';

function api(path, options = {}) {
    const token = localStorage.getItem(storageKey);
    const headers = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(options.headers ?? {}),
    };
    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    return fetch(`/api/v1${path}`, { ...options, headers });
}

function renderLogin() {
    if (!loginPanel) {
        return;
    }

    loginPanel.innerHTML = `
        <h2 class="mb-3 text-lg font-medium text-slate-100">Sign in with OTP</h2>
        <label class="mb-2 flex flex-col gap-1 text-sm text-slate-300">
            <span>Mobile number</span>
            <input data-phone type="tel" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2" placeholder="+91…" />
        </label>
        <button data-request-otp type="button" class="mb-3 w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium">Send code</button>
        <label class="mb-2 flex flex-col gap-1 text-sm text-slate-300">
            <span>6-digit code</span>
            <input data-code type="text" maxlength="6" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2" />
        </label>
        <button data-verify type="button" class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium">Verify</button>
        <p data-login-error class="mt-2 hidden text-sm text-red-400"></p>
    `;

    const phone = loginPanel.querySelector('[data-phone]');
    const code = loginPanel.querySelector('[data-code]');
    const error = loginPanel.querySelector('[data-login-error]');

    loginPanel.querySelector('[data-request-otp]')?.addEventListener('click', async () => {
        error?.classList.add('hidden');
        const response = await api('/auth/otp/request', {
            method: 'POST',
            body: JSON.stringify({ phone: phone?.value ?? '' }),
        });
        if (!response.ok) {
            error.textContent = 'Number not found.';
            error?.classList.remove('hidden');
        }
    });

    loginPanel.querySelector('[data-verify]')?.addEventListener('click', async () => {
        error?.classList.add('hidden');
        const response = await api('/auth/otp/verify', {
            method: 'POST',
            body: JSON.stringify({ phone: phone?.value ?? '', code: code?.value ?? '' }),
        });
        if (!response.ok) {
            error.textContent = 'Invalid code.';
            error?.classList.remove('hidden');
            return;
        }
        const payload = await response.json();
        localStorage.setItem(storageKey, payload.token);
        await loadChildren();
    });
}

async function loadChildren() {
    const response = await api('/children');
    if (response.status === 401) {
        localStorage.removeItem(storageKey);
        childrenPanel?.classList.add('hidden');
        loginPanel?.classList.remove('hidden');
        renderLogin();
        return;
    }

    const payload = await response.json();
    loginPanel?.classList.add('hidden');
    childrenPanel?.classList.remove('hidden');

    const rows = (payload.data ?? [])
        .map(
            (child) => `
            <article class="mb-3 rounded-lg border border-slate-700 p-3">
                <p class="font-medium text-slate-100">${child.child_name}</p>
                <p class="text-sm text-slate-400">${child.campus_name}</p>
                <p class="mt-1 text-xs text-slate-500">${(child.programme_types ?? []).join(', ') || 'Programmes'}</p>
            </article>`,
        )
        .join('');

    childrenPanel.innerHTML = `
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-medium text-slate-100">Your children</h2>
            <button data-sign-out type="button" class="text-sm text-sky-400">Sign out</button>
        </div>
        ${rows || '<p class="text-sm text-slate-400">No linked children.</p>'}
    `;

    childrenPanel.querySelector('[data-sign-out]')?.addEventListener('click', () => {
        localStorage.removeItem(storageKey);
        childrenPanel.classList.add('hidden');
        loginPanel?.classList.remove('hidden');
        renderLogin();
    });
}

async function boot() {
    if (localStorage.getItem(storageKey)) {
        await loadChildren();
    } else {
        renderLogin();
    }
}

boot();