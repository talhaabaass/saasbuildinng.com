
<!-- SAAS BUILDING LIVE CHAT -->
<div id="chat-widget" class="chat-widget" aria-live="polite">
    <button id="chat-toggle" class="chat-toggle" type="button" aria-label="Open live chat" aria-expanded="false">
        <span class="material-symbols-outlined chat-icon">chat_bubble_outline</span>
        <span id="chat-unread" class="chat-unread" hidden>0</span>
    </button>

    <section id="chat-panel" class="chat-panel" aria-label="Live chat" hidden>
        <header class="chat-header">
            <div class="chat-header-info">
                <strong>Chat with our team</strong>
                <span><i></i> Usually replies quickly</span>
            </div>
            <button id="chat-close" type="button" aria-label="Close chat">
                <span class="material-symbols-outlined">close</span>
            </button>
        </header>

        <div id="chat-messages" class="chat-messages">
            <div class="chat-welcome">
                <div class="chat-message-content">
                    <div class="chat-bubble received">Hello! 👋 Welcome to SaaS Building. How can we help you today?</div>
                </div>
            </div>
            <div class="chat-quick-replies">
                <button type="button" data-chat-quick="I need help with SEO services.">I need help with SEO services.</button>
            </div>
        </div>

        <form id="chat-reply" class="chat-reply">
            <textarea name="message" maxlength="2000" required rows="1" placeholder="Write a reply..."></textarea>
            <button type="submit" aria-label="Send message">
                <span class="material-symbols-outlined">send</span>
            </button>
        </form>
    </section>
</div>
