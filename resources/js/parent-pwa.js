const app = document.querySelector('[data-parent-app]');
const loginPanel = app?.querySelector('[data-login-panel]');
const childrenPanel = app?.querySelector('[data-children-panel]');
const detailPanel = app?.querySelector('[data-detail-panel]');

const storageKey = 'bodhini-parent-token';

const capabilityLabels = {
    fees_and_receipts: 'Fees & receipts',
    report_absence: 'Attendance',
    leave_requests: 'Leave',
    injury_notes: 'Injury notes',
    family_requests: 'Family requests',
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
            openChildMenu(match, 'fees_and_receipts');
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
        if (capability === 'fees_and_receipts') {
            const feesRes = await api(`/children/${id}/fees`);
            if (!(await ensureAuth(feesRes))) return;
            const feeData = await feesRes.json();
            const balancePaise = feeData.balance_paise ?? Math.round(parseFloat(feeData.balance_inr ?? '0') * 100);
            const receiptsRes = await api(`/children/${id}/receipts`);
            if (!(await ensureAuth(receiptsRes))) return;
            const receiptPayload = await receiptsRes.json();
            const receiptRows = (receiptPayload.data ?? receiptPayload.receipts ?? [])
                .map((receipt) => {
                    const receiptId = receipt.id ?? receipt.receipt_id;
                    const label = receipt.receipt_number ?? receipt.receipt_id ?? receiptId;
                    const amount = receipt.amount_inr ?? receipt.amount ?? '';
                    const pdf = receiptId ? `<a class="text-sky-400" href="/api/v1/receipts/${receiptId}/pdf" target="_blank">PDF</a>` : '';
                    return `<li class="mb-1 flex justify-between gap-2"><span>${label} ${amount !== '' ? `· ₹${amount}` : ''}</span>${pdf}</li>`;
                })
                .join('');
            const payBlock =
                balancePaise > 0
                    ? `
                <p class="mb-2">Balance due: ₹${feeData.balance_inr ?? (balancePaise / 100).toFixed(2)}</p>
                <button data-pay type="button" class="mb-4 rounded-lg bg-emerald-600 px-3 py-2 text-sm">Pay with Razorpay (test)</button>`
                    : '<p class="mb-4 text-slate-400">No dues right now.</p>';
            const extendedRows = (feeData.extended_hours_charges ?? [])
                .map((charge) => `<li class="mb-1 flex justify-between gap-2"><span>${escapeHtml(charge.date ?? '')} · ${escapeHtml(charge.description ?? 'Extended hours')}</span><span>₹${escapeHtml(charge.amount ?? '')}</span></li>`)
                .join('');
            panel.innerHTML = `
                ${payBlock}
                <p class="mb-2 font-medium text-slate-200">Extended hours</p>
                ${extendedRows ? `<ul class="mb-4">${extendedRows}</ul>` : '<p class="mb-4 text-slate-400">No extended-hours charges.</p>'}
                <p class="mb-2 font-medium text-slate-200">Receipts</p>
                ${receiptRows ? `<ul>${receiptRows}</ul>` : '<p>No receipts yet.</p>'}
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
                runCapability(child, 'fees_and_receipts');
            });
            return;
        }

        if (capability === 'report_absence') {
            await renderAttendancePanel(child, panel, error);
            return;
        }

        if (capability === 'leave_requests') {
            await renderLeavePanel(child, panel, error);
            return;
        }

        if (capability === 'injury_notes') {
            const response = await api(`/children/${id}/injury-notes`);
            if (!(await ensureAuth(response))) return;
            const data = await response.json();
            const rows = (data.data ?? [])
                .map((note) => `<div class="mb-3"><p class="font-medium">${escapeHtml(note.date ?? '')}</p><p class="whitespace-pre-line text-slate-300">${escapeHtml(note.parent_note ?? '')}</p></div>`)
                .join('');
            panel.innerHTML = rows || '<p>No reviewed injury notes.</p>';
            return;
        }

        if (capability === 'family_requests') {
            await renderFamilyRequestsPanel(child, panel, error);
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

function localDate(date = new Date()) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function shiftLocalDate(days) {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return localDate(date);
}

async function renderAttendancePanel(child, panel, error, fromValue = null, toValue = null) {
    const id = child.enrollment_id;
    fromValue = fromValue || shiftLocalDate(-14);
    toValue = toValue || shiftLocalDate(14);
    const today = localDate();

    const [attendanceResponse, leaveResponse] = await Promise.all([
        api(`/children/${id}/attendance?from=${fromValue}&to=${toValue}`),
        api(`/children/${id}/leave`),
    ]);
    if (!(await ensureAuth(attendanceResponse)) || !(await ensureAuth(leaveResponse))) {
        return;
    }
    const data = await attendanceResponse.json();
    const leaveData = await leaveResponse.json();

    const dayRows = (data.days ?? [])
        .map((day) => `<li class="flex justify-between gap-2 border-b border-slate-800 py-1"><span>${day.date}</span><span class="text-slate-300">${labelAttendance(day)}</span></li>`)
        .join('');
    const requestRows = (leaveData.data ?? data.leave_requests ?? [])
        .map((leave) => {
            const range = leave.leave_until && leave.leave_until !== leave.leave_date
                ? `${leave.leave_date} – ${leave.leave_until}`
                : leave.leave_date;
            return `<li class="mb-1">${escapeHtml(range)} · ${escapeHtml(leaveDecisionLabel(leave))}${leave.note ? ` · ${escapeHtml(leave.note)}` : ''}</li>`;
        })
        .join('');

    panel.innerHTML = `
        <p class="mb-2 font-medium">Attendance</p>
        <label class="mb-2 block">From <input data-report-from type="date" value="${fromValue}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <label class="mb-2 block">To <input data-report-to type="date" value="${toValue}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <button data-report-load type="button" class="mb-3 rounded-lg bg-slate-700 px-3 py-2 text-sm">Show these dates</button>
        <ul class="mb-4 max-h-56 overflow-y-auto text-sm">${dayRows || '<li>No days in this range.</li>'}</ul>
        <p class="mb-2 font-medium">Absence requests</p>
        <ul class="mb-4 text-sm">${requestRows || '<li>No absence requests yet.</li>'}</ul>
        <p class="mb-2 font-medium">Report absence</p>
        <label class="mb-2 block">From <input data-leave-from type="date" value="${today}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <label class="mb-2 block">To <input data-leave-until type="date" value="${today}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <label class="mb-2 block">Note <input data-leave-note type="text" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <button data-leave-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Submit request</button>
        <p class="mt-2 text-xs text-slate-500">One request can cover several days. The class teacher accepts or rejects it.</p>
    `;

    panel.querySelector('[data-report-load]')?.addEventListener('click', async () => {
        const nextFrom = panel.querySelector('[data-report-from]')?.value;
        const nextTo = panel.querySelector('[data-report-to]')?.value;
        if (!nextFrom || !nextTo) {
            showError(error, 'Choose both dates for the attendance report.');
            return;
        }
        await renderAttendancePanel(child, panel, error, nextFrom, nextTo);
    });

    panel.querySelector('[data-leave-submit]')?.addEventListener('click', async () => {
        const leaveFrom = panel.querySelector('[data-leave-from]')?.value;
        const leaveUntil = panel.querySelector('[data-leave-until]')?.value || leaveFrom;
        if (!leaveFrom) {
            showError(error, 'Choose the first day away.');
            return;
        }
        const submit = await api(`/children/${id}/leave`, {
            method: 'POST',
            body: JSON.stringify({
                leave_from: leaveFrom,
                leave_until: leaveUntil,
                note: panel.querySelector('[data-leave-note]')?.value,
            }),
        });
        if (!submit.ok) {
            const payload = await submit.json().catch(() => ({}));
            showError(error, payload.message ?? 'Could not submit absence.');
            return;
        }
        await renderAttendancePanel(
            child,
            panel,
            error,
            panel.querySelector('[data-report-from]')?.value,
            panel.querySelector('[data-report-to]')?.value,
        );
    });
}

function labelAttendance(day) {
    let label = day.status ?? 'unmarked';
    if (day.leave_status === 'pending') {
        label = 'Absence pending';
    } else if (day.status === 'leave' || day.leave_status === 'confirmed') {
        label = 'Informed leave';
    } else if (day.status === 'pending_leave') {
        label = 'Absence pending';
    }
    const times = [];
    if (day.checked_in_at) {
        times.push(`In ${clockTime(day.checked_in_at)}`);
    }
    if (day.checked_out_at) {
        times.push(`Out ${clockTime(day.checked_out_at)}`);
    }
    return times.length ? `${label} · ${times.join(' · ')}` : label;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function clockTime(value) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return escapeHtml(value);
    }
    return escapeHtml(date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }));
}

function leaveDecisionLabel(leave) {
    if (leave.decision === 'accepted' || leave.status === 'confirmed') {
        return 'Accepted';
    }
    if (leave.decision === 'declined' || leave.status === 'rejected') {
        return 'Declined';
    }
    return 'Waiting for the school';
}

function familyRequestStatusLabel(status) {
    return {
        submitted: 'Sent',
        in_review: 'Being looked at',
        answered: 'Answered',
        declined: 'Declined',
        cancelled: 'Withdrawn',
    }[status] ?? status ?? '';
}

async function renderLeavePanel(child, panel, error) {
    const id = child.enrollment_id;
    const today = localDate();
    const response = await api(`/children/${id}/leave`);
    if (!(await ensureAuth(response))) {
        return;
    }
    const data = await response.json();
    const rows = (data.data ?? [])
        .map((leave) => {
            const range = leave.leave_until && leave.leave_until !== leave.leave_date
                ? `${leave.leave_date} – ${leave.leave_until}`
                : leave.leave_date;
            return `<li class="mb-1">${escapeHtml(range)} · ${escapeHtml(leaveDecisionLabel(leave))}${leave.note ? ` · ${escapeHtml(leave.note)}` : ''}</li>`;
        })
        .join('');

    panel.innerHTML = `
        <p class="mb-2 font-medium">Leave</p>
        <ul class="mb-4 text-sm">${rows || '<li>No leave requests yet.</li>'}</ul>
        <p class="mb-2 font-medium">Ask for leave</p>
        <label class="mb-2 block">From <input data-leave-from type="date" value="${today}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <label class="mb-2 block">To <input data-leave-until type="date" value="${today}" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <label class="mb-2 block">Note <input data-leave-note type="text" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <button data-leave-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Submit leave</button>
    `;

    panel.querySelector('[data-leave-submit]')?.addEventListener('click', async () => {
        const leaveFrom = panel.querySelector('[data-leave-from]')?.value;
        const leaveUntil = panel.querySelector('[data-leave-until]')?.value || leaveFrom;
        if (!leaveFrom) {
            showError(error, 'Choose the first day away.');
            return;
        }
        const submit = await api(`/children/${id}/leave`, {
            method: 'POST',
            body: JSON.stringify({
                leave_from: leaveFrom,
                leave_until: leaveUntil,
                note: panel.querySelector('[data-leave-note]')?.value,
            }),
        });
        if (!submit.ok) {
            const payload = await submit.json().catch(() => ({}));
            showError(error, payload.message ?? 'Could not submit leave.');
            return;
        }
        await renderLeavePanel(child, panel, error);
    });
}

async function renderFamilyRequestsPanel(child, panel, error) {
    const id = child.enrollment_id;
    const response = await api(`/children/${id}/family-requests`);
    if (!(await ensureAuth(response))) {
        return;
    }
    if (response.status === 404) {
        panel.innerHTML = '<p>This school does not take family requests through the parent menu.</p>';
        return;
    }
    const data = await response.json();
    const rows = (data.data ?? [])
        .map((request) => `
            <li class="mb-3">
                <p class="font-medium">${escapeHtml(request.subject)} · ${escapeHtml(familyRequestStatusLabel(request.status))}</p>
                ${request.message ? `<p class="text-slate-400">${escapeHtml(request.message)}</p>` : ''}
                ${request.response ? `<p class="text-slate-300">School: ${escapeHtml(request.response)}</p>` : ''}
            </li>`)
        .join('');

    panel.innerHTML = `
        <p class="mb-2 font-medium">Family requests</p>
        <ul class="mb-4 text-sm">${rows || '<li>No family requests yet.</li>'}</ul>
        <label class="mb-2 block">Subject <input data-request-subject type="text" maxlength="255" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1" /></label>
        <label class="mb-2 block">Message <textarea data-request-message rows="3" maxlength="2000" class="mt-1 w-full rounded border border-slate-600 bg-slate-900 px-2 py-1"></textarea></label>
        <button data-request-submit type="button" class="rounded-lg bg-sky-600 px-3 py-2">Send request</button>
    `;

    panel.querySelector('[data-request-submit]')?.addEventListener('click', async () => {
        const subject = panel.querySelector('[data-request-subject]')?.value?.trim();
        if (!subject) {
            showError(error, 'Say what you need.');
            return;
        }
        const submit = await api(`/children/${id}/family-requests`, {
            method: 'POST',
            body: JSON.stringify({
                subject,
                message: panel.querySelector('[data-request-message]')?.value,
            }),
        });
        if (!submit.ok) {
            const payload = await submit.json().catch(() => ({}));
            showError(error, payload.message ?? 'Could not send the request.');
            return;
        }
        await renderFamilyRequestsPanel(child, panel, error);
    });
}

boot();
