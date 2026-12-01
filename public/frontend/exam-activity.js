(() => {
    const form = document.getElementById('exam-questions');
    const warning = document.getElementById('exam-activity-warning');
    const key = form.dataset.draftKey + ':activity';
    const startTime = performance.now();
    const serverTime = Number(form.dataset.activityNow);
    const endsAt = Number(form.dataset.activityEnds);
    const now = () => Math.floor((serverTime + performance.now() - startTime) / 1000);
    let active = null;
    let count = Number(form.dataset.activityCount);
    let submitted = false;
    let sending = false;
    let retry;
    const pending = new Map();
    const graceMs = 1000;
    let lastViolationAt = -Infinity;
    const dialogOpen = () => document.querySelector('dialog[open]') !== null;
    const reasons = {
        keyboard: 'Bạn vừa sử dụng bàn phím trong khi làm bài.',
        mouse: 'Bạn vừa di chuyển chuột ra khỏi vùng làm bài.',
        fullscreen: 'Bạn vừa thoát khỏi chế độ toàn màn hình.',
    };

    try {
        const saved = JSON.parse(sessionStorage.getItem(key));
        active = saved?.active ?? null;
        count = Math.max(count, saved?.count ?? (active ? 1 : 0));
        for (const event of saved?.pending ?? []) {
            pending.set(event.event_token, event);
        }
    } catch {
        // A browser may restrict session storage.
    }

    const persist = () => {
        try {
            sessionStorage.setItem(key, JSON.stringify({active, count, pending: [...pending.values()]}));
        } catch {
            // The current page still retains the activity in memory.
        }
    };

    const flush = async () => {
        if (sending || !navigator.onLine || pending.size === 0) {
            return;
        }
        window.clearTimeout(retry);
        sending = true;
        try {
            while (pending.size > 0) {
                const [id, event] = pending.entries().next().value;
                const response = await fetch(form.dataset.activityUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': form.elements._token.value,
                    },
                    body: JSON.stringify(event),
                    keepalive: true,
                    signal: AbortSignal.timeout(8000),
                });
                if (!response.ok && (response.status >= 500 || response.status === 429)) {
                    throw new Error('Could not record activity');
                }
                if (response.ok) {
                    const activity = await response.json();
                    count = Math.max(count, activity.count);
                    submitted ||= activity.submitted;
                }
                if (pending.get(id) === event) {
                    pending.delete(id);
                }
            }
        } catch {
            retry = window.setTimeout(flush, 8000);
        } finally {
            sending = false;
            persist();
            if (submitted && !document.hidden) {
                window.location.reload();
            }
        }
    };

    const makeToken = () => {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
        return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
    };

    const showWarning = (reason) => {
        const message = warning.querySelector('[data-activity-reason]');
        message.textContent = reasons[reason] ?? '';
        message.hidden = !(reason in reasons);
        warning.querySelector('[data-activity-absence]').hidden = reason in reasons;
        warning.showModal();
    };

    const recordInstant = (reason, ignoreDialog = false) => {
        const time = now();
        if (submitted || document.hidden || active !== null || (!ignoreDialog && dialogOpen()) || time >= endsAt
            || performance.now() - lastViolationAt < graceMs) {
            return;
        }
        lastViolationAt = performance.now();
        const event = {event_token: makeToken(), left_at: time, returned_at: time, reason};
        count++;
        pending.set(event.event_token, event);
        if (count === 1) {
            showWarning(reason);
        }
        persist();
        void flush();
    };

    const recordVisibility = () => {
        lastViolationAt = performance.now();
        const time = now();
        if (!submitted && document.hidden && active === null && time < endsAt) {
            active = {event_token: makeToken(), left_at: time};
            count++;
            pending.set(active.event_token, active);
        } else if (!document.hidden && active !== null) {
            const returned = Math.max(active.left_at, Math.min(time, endsAt));
            pending.set(active.event_token, {...active, returned_at: returned});
            if (count === 1 && !submitted && time < endsAt) {
                const format = new Intl.DateTimeFormat('vi-VN', {
                    hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
                    timeZone: 'Asia/Ho_Chi_Minh',
                });
                const duration = returned - active.left_at;
                const absence = warning.querySelector('[data-activity-absence]');
                warning.querySelector('[data-activity-reason]').hidden = true;
                absence.hidden = false;
                warning.querySelector('[data-absence-left]').textContent = format.format(active.left_at * 1000);
                warning.querySelector('[data-absence-returned]').textContent = format.format(returned * 1000);
                warning.querySelector('[data-absence-duration]').textContent = `${Math.floor(duration / 60)} phút ${duration % 60} giây`;
                warning.showModal();
            }
            active = null;
        }
        persist();
        void flush();
    };

    document.addEventListener('keydown', (event) => {
        const dialogKeys = ['Enter', ' ', 'Tab', 'Shift'];
        if (!event.isTrusted || event.repeat || (dialogOpen() && dialogKeys.includes(event.key))) {
            return;
        }
        event.preventDefault();
        recordInstant('keyboard', true);
    }, true);
    document.documentElement.addEventListener('mouseleave', (event) => {
        if (event.isTrusted) {
            recordInstant('mouse');
        }
    });
    document.addEventListener('exam:fullscreen-exit', () => recordInstant('fullscreen'));
    warning.addEventListener('close', () => {
        lastViolationAt = performance.now();
    });
    document.addEventListener('visibilitychange', recordVisibility);
    window.addEventListener('online', flush);
    recordVisibility();
})();
