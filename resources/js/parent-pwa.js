const app = document.querySelector('[data-parent-app]');
const loginPanel = app?.querySelector('[data-login-panel]');
const childrenPanel = app?.querySelector('[data-children-panel]');
const detailPanel = app?.querySelector('[data-detail-panel]');

const storageKey = 'bodhini-parent-token';

const capabilityLabels = {
    dues: 'Dues',
    pay_dues: 'Pay dues',
    receipts: 'Receipts',
    report_absence: 'Report absence',
    faq: 'FAQs',
    talk_to_school: 'Talk to school',
    tour_booking: 'Book a tour',
    announcements: 'Announcements',
    edit_child_details: 'Edit details',
    update_health: 'Health updates',
    manage_pickups: 'Pickup people',
    refer_friend: 'Refer a friend',
};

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

function showError(el, message) {
    if (!el) {
        return;
    }
    el.textContent = message;
    el.classList.remove('hidden');
}

function renderLogin() {
    if (!loginPanel) {
        return;
    }

    detailPanel?.classList.add('hidden');
    childrenPanel?.classList.add('hidden');
    loginPanel.classList.remove('hidden');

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
            showError(error, 'Number not found.');
        }
    });

    loginPanel.querySelector('[data-verify]')?.addEventListener('click', async () => {
        error?.classList.add('hidden');
        const response = await api('/auth/otp/verify', {
            method: 'POST',
            body: JSON.stringify({ phone: phone?.value ?? '', code: code?.value ?? '' }),
        });
        if (!response.ok) {
            showError(error, 'Invalid code.');
            return;
        }
        const payload = await response.json();
        localStorage.setItem(storageKey, payload.token);
        await loadChildren();
    });
}

async function ensureAuth(response) {
    if (response.status !== 401) {
        return true;
    }
    localStorage.removeItem(storageKey);
    renderLogin();
    return false;
}

async function loadChildren() {
    const response = await api('/children');
    if (!(await ensureAuth(response))) {
        return;
    }

    const payload = await response.json();
    loginPanel?.classList.add('hidden');
    detailPanel?.classList.add('hidden');
    childrenPanel?.classList.remove('hidden');

    const rows = (payload.data ?? [])
        .map(
            (child) => `
            <button type="button" data-open-child='${JSON.stringify(child).replace(/'/g, '&#39;')}'
                class="mb-3 w-full rounded-lg border border-slate-700 p-3 text-left hover:border-sky-500">
                <p class="font-medium text-slate-100">${child.child_name}</p>
                <p class="text-sm text-slate-400">${child.campus_name}</p>
                <p class="mt-1 text-xs text-slate-500">${(child.programme_types ?? []).join(', ') || 'Programmes'}</p>
            </button>`,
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
        renderLogin();
    });

    childrenPanel.querySelectorAll('[data-open-child]').forEach((button) => {
        button.addEventListener('click', () => {
            const child = JSON.parse(button.getAttribute('data-open-child'));
            openChildMenu(child);
        });
    });

    const hash = window.location.hash.replace(/^#/, '');
    if (hash.startsWith('pay=')) {
        const publicId = hash.slice(4);
        const match = (payload.data ?? []).find((child) => child.child_public_id === publicId);
        if (match) {
            openChildMenu(match, 'pay_dues');
        }
    }
}

function openChildMenu(child, focusCapability = null) {
    childrenPanel?.classList.add('hidden');
    detailPanel?.classList.remove('hidden');

    const capabilities = child.menu_capabilities ?? Object.keys(capabilityLabels);
    const buttons = capabilities
        .map(
            (capability) => `
            <button type="button" data-capability="${capability}"
                class="rounded-lg border border-slate-700 px-3 py-2 text-left text-sm text-slate-100 hover:border-sky-500">
                ${capabilityLabels[capability] ?? capability}
            </button>`,
        )
        .join('');

    detailPanel.innerHTML = `
        <div class="mb-3 flex items-center justify-between gap-2">
            <div>
                <button data-back type="button" class="text-sm text-sky-400">← Children</button>
                <h2 class="text-lg font-medium text-slate-100">${child.child_name}</h2>
                <p class="text-sm text-slate-400">${child.campus_name}</p>
            </div>
        </div>
        <div class="mb-4 grid gap-2">${buttons}</div>
        <div data-capability-panel class="rounded-lg border border-slate-800 bg-slate-950/60 p-3 text-sm text-slate-200"></div>
        <p data-detail-error class="mt-2 hidden text-sm text-red-400"></p>
    `;

    detailPanel.querySelector('[data-back]')?.addEventListener('click', () => loadChildren());
    detailPanel.querySelectorAll('[data-capability]').forEach((button) => {
        button.addEventListener('click', () => runCapability(child, button.getAttribute('data-capability')));
    });

    if (focusCapability) {
        runCapability(child, focusCapability);
    }
}

async function runCapability(child, capability) {
    const panel = detailPanel?.querySelector('[data-capability-panel]');
    const error = detailPanel?.querySelector('[data-detail-error]');
    error?.classList.add('hidden');
    if (!panel) {
        return;
    }

    panel.innerHTML = '<p class="text-slate-400">Loading…</p>';
    const id = child.enrollment_id;

    try {
        if (capability === 'dues') {
            const response = await api(`/children/${id}/fees`);
            if (!(await ensureAuth(response))) return;
            const data = await response.json();
            panel.innerHTML = `<p>Balance due: ₹${data.balance_inr}</p>`;
            return;
        }

        if (capability === 'pay_dues') {
            const fees = await api(`/children/${id}/fees`);
            if (!(await ensureAuth(fees))) return;
            const feeData = await fees.json();
            if ((feeData.balance_paise ?? 0) <= 0) {
                panel.innerHTML = '<p>No dues right now.</p>';
                return;
            }
            panel.innerHTML = `
                <p class="mb-2">Amount due: ₹${feeData.balance_inr}</p>
                <button data-pay type="button" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm">Pay with Razorpay (test)</button>
            `;
            panel.querySelector('[data-pay]')?.addEventListener('click', async () => {
                const intentRes = await api(`/children/${id}/payments/intent`, { method: 'POST', body: '{}' });
                if (!intentRes.ok) {
                    showError(error, 'Could not start payment.');
                    return;
                }
                const intent = await intentRes.json();
                const intentId = intent.data?.id ?? intent.id;
                const confirmRes = await api(`/payments/${intentId}/confirm`, { method: 'POST', body: '{}' });
                if (!confirmRes.ok) {
                    showError(error, 'Payment confirmation failed.');
                    return;
                }
                panel.innerHTML = '<p class="text-emerald-400">Payment recorded. Thank you.</p>';
            });
            return;
        }

        if (capability === 'receipts') {
            const response = await api(`/children/${id}/receipts`);
            if (!(await ensureAuth(response))) return;
            const data = await response.json();
            const rows = (data.data ?? data.receipts ?? [])
                .map((receipt) => {
                    const receiptId = receipt.id ?? receipt.receipt_id;
                    const label = receipt.receipt_number ?? receipt.receipt_id ?? receiptId;
                    const amount = receipt.amount_inr ?? receipt.amount ?? '';
                    const pdf = receiptId ? `<a class="text-sky-400" href="/api/v1/receipts/${receiptId}/pdf" target="_blank">PDF</a>` : '';
                    return `<li class="mb-1 flex justify-between gap-2"><span>${label} ${amount !== '' ? `· ₹${amount}` : ''}</span>${pdf}</li>`;
                })
                .join('');
            panel.innerHTML = rows ? `<ul>${rows}</ul>` : '<p>No receipts yet.</p>';
            return;
        }

        if (capability === 'report_absence') {
            panel.innerHTML = `
                <label class="mb-2 block">Date <input data-leave-date type="date" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Note <input data-leave-note type="text" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <button data-leave-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Submit</button>
            `;
            panel.querySelector('[data-leave-submit]')?.addEventListener('click', async () => {
                const response = await api(`/children/${id}/leave`, {
                    method: 'POST',
                    body: JSON.stringify({
                        leave_date: panel.querySelector('[data-leave-date]')?.value,
                        note: panel.querySelector('[data-leave-note]')?.value,
                    }),
                });
                panel.innerHTML = response.ok
                    ? '<p class="text-emerald-400">Absence submitted for staff confirmation.</p>'
                    : '<p class="text-red-400">Could not submit absence.</p>';
            });
            return;
        }

        if (capability === 'faq') {
            const response = await api(`/faq?enrollment_id=${id}`);
            if (!(await ensureAuth(response))) return;
            const data = await response.json();
            const rows = (data.data ?? [])
                .map((entry) => `<div class="mb-3"><p class="font-medium">${entry.question}</p><p class="text-slate-400">${entry.answer}</p></div>`)
                .join('');
            panel.innerHTML = rows || `<p>${data.message ?? 'No FAQ yet.'}</p>`;
            return;
        }

        if (capability === 'talk_to_school') {
            panel.innerHTML = `
                <label class="mb-2 block">Message <textarea data-talk-reason class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" rows="3"></textarea></label>
                <button data-talk-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Request a call-back</button>
            `;
            panel.querySelector('[data-talk-submit]')?.addEventListener('click', async () => {
                const response = await api(`/children/${id}/talk`, {
                    method: 'POST',
                    body: JSON.stringify({ reason: panel.querySelector('[data-talk-reason]')?.value }),
                });
                panel.innerHTML = response.ok
                    ? '<p class="text-emerald-400">The school will get back to you.</p>'
                    : '<p class="text-red-400">Could not send the request.</p>';
            });
            return;
        }

        if (capability === 'tour_booking') {
            panel.innerHTML = `
                <label class="mb-2 block">Preferred visit <input data-visit-at type="datetime-local" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <button data-tour-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Request tour</button>
            `;
            panel.querySelector('[data-tour-submit]')?.addEventListener('click', async () => {
                const visitAt = panel.querySelector('[data-visit-at]')?.value;
                const response = await api(`/children/${id}/tour`, {
                    method: 'POST',
                    body: JSON.stringify({ visit_at: visitAt ? new Date(visitAt).toISOString() : null }),
                });
                panel.innerHTML = response.ok
                    ? '<p class="text-emerald-400">Tour request sent.</p>'
                    : '<p class="text-red-400">Could not book a tour.</p>';
            });
            return;
        }

        if (capability === 'announcements') {
            const response = await api(`/children/${id}/announcements`);
            if (!(await ensureAuth(response))) return;
            const data = await response.json();
            const rows = (data.data ?? [])
                .map((notice) => `<div class="mb-3"><p class="font-medium">${notice.title}</p><p class="text-slate-400">${notice.body}</p></div>`)
                .join('');
            panel.innerHTML = rows || '<p>No announcements.</p>';
            return;
        }

        if (capability === 'edit_child_details') {
            panel.innerHTML = `
                <p class="mb-2 text-slate-400">Update contact details the school can use today.</p>
                <label class="mb-2 block">Address <input data-address class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">City <input data-city class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Alternate phone <input data-alt-phone class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <p class="mb-2 text-xs text-slate-500">Name and date of birth need a correction request — use the WhatsApp edit link for those.</p>
            `;
            return;
        }

        if (capability === 'update_health') {
            const response = await api(`/children/${id}/health`);
            if (!(await ensureAuth(response))) return;
            const data = await response.json();
            panel.innerHTML = `
                <label class="mb-2 block">Allergies <input data-allergies value="${data.allergies ?? ''}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Medications <input data-medications value="${data.medications ?? ''}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Dietary needs <input data-dietary value="${data.dietary_needs ?? ''}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <button data-health-save type="button" class="rounded-lg bg-sky-600 px-3 py-2">Save</button>
            `;
            panel.querySelector('[data-health-save]')?.addEventListener('click', async () => {
                const save = await api(`/children/${id}/health`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        allergies: panel.querySelector('[data-allergies]')?.value,
                        medications: panel.querySelector('[data-medications]')?.value,
                        dietary_needs: panel.querySelector('[data-dietary]')?.value,
                    }),
                });
                panel.innerHTML = save.ok
                    ? '<p class="text-emerald-400">Health details updated.</p>'
                    : '<p class="text-red-400">Could not save health details.</p>';
            });
            return;
        }

        if (capability === 'manage_pickups') {
            const response = await api(`/children/${id}/pickups`);
            if (!(await ensureAuth(response))) return;
            if (response.status === 404) {
                panel.innerHTML = '<p>Pickup verification is not enabled at this campus.</p>';
                return;
            }
            const data = await response.json();
            const list = (data.data ?? [])
                .map((pickup) => `<li class="mb-1">${pickup.name}${pickup.phone ? ` · ${pickup.phone}` : ''}</li>`)
                .join('');
            panel.innerHTML = `
                <ul class="mb-3">${list || '<li class="text-slate-400">No pickup people yet.</li>'}</ul>
                <label class="mb-2 block">Name <input data-pickup-name class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Phone <input data-pickup-phone class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <button data-pickup-add type="button" class="rounded-lg bg-sky-600 px-3 py-2">Add pickup person</button>
            `;
            panel.querySelector('[data-pickup-add]')?.addEventListener('click', async () => {
                const add = await api(`/children/${id}/pickups`, {
                    method: 'POST',
                    body: JSON.stringify({
                        name: panel.querySelector('[data-pickup-name]')?.value,
                        phone: panel.querySelector('[data-pickup-phone]')?.value,
                    }),
                });
                if (add.ok) {
                    runCapability(child, 'manage_pickups');
                } else {
                    showError(error, 'Could not add pickup person.');
                }
            });
            return;
        }

        if (capability === 'refer_friend') {
            panel.innerHTML = `
                <label class="mb-2 block">Friend's name <input data-ref-name class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Friend's phone <input data-ref-phone class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <label class="mb-2 block">Child's name <input data-ref-child class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
                <button data-ref-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Send referral</button>
            `;
            panel.querySelector('[data-ref-submit]')?.addEventListener('click', async () => {
                const response = await api('/referrals', {
                    method: 'POST',
                    body: JSON.stringify({
                        enrollment_id: id,
                        contact_name: panel.querySelector('[data-ref-name]')?.value,
                        contact_phone: panel.querySelector('[data-ref-phone]')?.value,
                        child_name: panel.querySelector('[data-ref-child]')?.value,
                    }),
                });
                panel.innerHTML = response.ok
                    ? '<p class="text-emerald-400">Referral sent. Thank you!</p>'
                    : '<p class="text-red-400">Could not send referral.</p>';
            });
            return;
        }

        panel.innerHTML = '<p class="text-slate-400">This action is not available yet.</p>';
    } catch (e) {
        panel.innerHTML = '<p class="text-red-400">Something went wrong.</p>';
    }
}

async function boot() {
    if (localStorage.getItem(storageKey)) {
        await loadChildren();
    } else {
        renderLogin();
    }
}

boot();
