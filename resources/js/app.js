import './bootstrap';

window.addEventListener('DOMContentLoaded', () => {
    if (window.AOS) {
        window.AOS.init({
            duration: 800,
            easing: 'ease-out-cubic',
            once: true,
            offset: 80,
            anchorPlacement: 'top-bottom',
            disable: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        });
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (! reducedMotion) {
        document.querySelectorAll('[data-pointer-glow]').forEach((card) => {
            card.addEventListener('pointermove', (event) => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--pointer-x', `${event.clientX - rect.left}px`);
                card.style.setProperty('--pointer-y', `${event.clientY - rect.top}px`);
            });
        });
    }

    initChatWidget();
    initMobileMenu();
});

function initMobileMenu() {
    const toggle = document.getElementById('mobile-menu-toggle');
    const panel = document.getElementById('mobile-nav');
    const overlay = document.getElementById('mobile-menu-overlay');
    const close = document.getElementById('mobile-menu-close');
    if (! toggle || ! panel || ! overlay || ! close) return;

    let previousOverflow = '';

    const setOpen = (open) => {
        panel.classList.toggle('translate-x-full', !open);
        panel.setAttribute('aria-hidden', String(!open));
        toggle.setAttribute('aria-expanded', String(open));
        overlay.hidden = !open;

        if (open) {
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            close.focus();
        } else {
            document.body.style.overflow = previousOverflow;
        }
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    close.addEventListener('click', () => setOpen(false));
    overlay.addEventListener('click', () => setOpen(false));
    panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) setOpen(false);
    });
}

function initChatWidget() {
    const widget = document.getElementById('chat-widget');
    if (! widget) return;

    const toggle = document.getElementById('chat-toggle');
    const close = document.getElementById('chat-close');
    const panel = document.getElementById('chat-panel');
    const messagesEl = document.getElementById('chat-messages');
    const replyForm = document.getElementById('chat-reply');
    const unreadEl = document.getElementById('chat-unread');
    const token = () => localStorage.getItem('bl_chat_token');
    let polling = null;
    let after = 0;
    let isOpen = false;

    const setOpen = (open) => {
        isOpen = open;
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            unreadEl.hidden = true;
            unreadEl.textContent = '0';
            if (token()) loadMessages(true);
        }
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);

    const renderMessage = (message) => {
        const div = document.createElement('div');
        div.className = `chat-message ${message.sender_type === 'admin' ? 'admin' : 'visitor'}`;
        div.innerHTML = `<p>${escapeHtml(message.body)}</p><time>${new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</time>`;
        messagesEl.appendChild(div);
        after = Math.max(after, message.id);
    };

    const loadMessages = async (initial = false) => {
        if (! token()) return;
        try {
            const response = await fetch(`/chat/conversations/${encodeURIComponent(token())}/messages?after=${initial ? 0 : after}`, {
                headers: { Accept: 'application/json' },
            });
            if (! response.ok) throw new Error('Unable to load messages');
            const data = await response.json();
            if (initial) {
                messagesEl.innerHTML = '';
                after = 0;
            }
            data.messages.forEach(renderMessage);
            if (initial && data.messages.length) {
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }
            if (data.messages.length && ! isOpen) {
                const count = data.messages.filter((m) => m.sender_type === 'admin').length;
                unreadEl.textContent = String(count);
                unreadEl.hidden = count === 0;
            }
        } catch {
            // The next poll retries without interrupting the visitor.
        }
    };

    const showChat = () => {
        if (token()) loadMessages(true);
    };

    toggle.addEventListener('click', () => setOpen(!isOpen));
    close.addEventListener('click', () => setOpen(false));

    replyForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = replyForm.querySelector('textarea');
        const body = input.value.trim();
        if (! body) return;
        input.value = '';
        const submit = replyForm.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const existingToken = token();
            const url = existingToken
                ? `/chat/conversations/${encodeURIComponent(existingToken)}/messages`
                : '/chat/conversations';
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(existingToken ? { message: body } : {
                    name: null,
                    email: null,
                    message: body,
                }),
            });
            const data = await response.json();
            if (! response.ok) throw new Error(data.message || 'Unable to send message');
            if (! existingToken) {
                localStorage.setItem('bl_chat_token', data.token);
                messagesEl.querySelector('.chat-date')?.remove();
                messagesEl.querySelector('.chat-welcome')?.remove();
                messagesEl.querySelector('.chat-quick-replies')?.remove();
            }
            renderMessage(data.message);
            messagesEl.scrollTop = messagesEl.scrollHeight;
        } catch (error) {
            input.value = body;
            input.setCustomValidity(error.message);
            input.reportValidity();
        } finally {
            submit.disabled = false;
        }
    });

    document.querySelectorAll('[data-chat-quick]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = replyForm.querySelector('textarea');
            input.value = button.dataset.chatQuick;
            replyForm.requestSubmit();
        });
    });

    if (token()) showChat();
    polling = window.setInterval(() => loadMessages(false), 2500);
    window.addEventListener('beforeunload', () => window.clearInterval(polling));
}
