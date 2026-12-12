(() => {
    const thread = document.querySelector('[data-chat-thread]');
    if (!thread) return;

    const pollUrl = thread.getAttribute('data-poll-url');
    const form = document.querySelector('[data-chat-form]');
    const textarea = form ? form.querySelector('textarea[name="body"]') : null;
    const expiryEl = document.querySelector('[data-chat-expiry]');
    let lastId = Number(thread.getAttribute('data-last-id') || '0');

    const escapeHtml = (str) =>
        String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

    const appendMessage = (msg) => {
        if (thread.querySelector(`[data-msg-id="${msg.id}"]`)) return;
        const empty = thread.querySelector('.empty-state');
        if (empty) empty.remove();

        const article = document.createElement('article');
        article.className = `message ${msg.is_own ? 'message-own' : ''}`;
        article.setAttribute('data-msg-id', String(msg.id));
        article.innerHTML =
            `<div class="message-meta"><strong>${escapeHtml(msg.sender_name)}</strong>` +
            `<span class="role-pill">${escapeHtml(msg.sender_role)}</span>` +
            `<time>${escapeHtml(msg.created_at)}</time></div>` +
            `<p>${escapeHtml(msg.body)}</p>`;
        thread.appendChild(article);
        thread.scrollTop = thread.scrollHeight;
        lastId = Math.max(lastId, Number(msg.id));
    };

    const poll = async () => {
        if (!pollUrl || document.hidden) return;
        try {
            const res = await fetch(`${pollUrl}?after_id=${lastId}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.messages)) {
                data.messages.forEach(appendMessage);
            }
            if (expiryEl && data.expires_at) {
                expiryEl.textContent = `Auto-removes ${data.expires_at}`;
            }
        } catch (_) {
            // Silent retry on transient network hiccup
        }
    };

    if (form && textarea) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const body = textarea.value.trim();
            if (!body) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ body }),
                });

                if (res.status === 429) {
                    alert('Rate limit reached. Please wait a few seconds before sending another message.');
                    return;
                }
                if (res.ok) {
                    const data = await res.json();
                    if (data.message) appendMessage(data.message);
                    textarea.value = '';
                } else {
                    form.submit();
                }
            } catch (_) {
                form.submit();
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    thread.scrollTop = thread.scrollHeight;
    setInterval(poll, 8000);
})();
