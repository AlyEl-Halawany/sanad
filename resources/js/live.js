import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Reverb/Echo wiring for the inbox. Everything here degrades to a normal page
 * load when the socket cannot connect, so the desk still works on a bad line.
 */
function connect() {
  const key = import.meta.env.VITE_REVERB_APP_KEY;
  if (!key) {
    return null;
  }

  window.Pusher = Pusher;

  return new Echo({
    broadcaster: 'reverb',
    key,
    wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
  });
}

export function registerInbox(Alpine) {
  Alpine.data('inbox', (config = {}) => ({
    conversationId: config.conversationId ?? null,
    live: false,
    drafting: false,
    toast: null,
    lastDraftId: config.lastDraftId ?? null,

    init() {
      this.echo = connect();
      if (!this.echo) {
        return;
      }

      this.echo.connector.pusher.connection.bind('connected', () => {
        this.live = true;
      });
      this.echo.connector.pusher.connection.bind('unavailable', () => {
        this.live = false;
      });

      this.echo
        .private('inbox')
        .listen('.conversation.created', (event) => this.onConversationCreated(event))
        .listen('.message.received', (event) => this.onMessage(event))
        .listen('.sla.breached', (event) => this.onBreach(event));

      if (this.conversationId) {
        this.echo
          .private(`conversation.${this.conversationId}`)
          .listen('.message.received', (event) => this.onMessage(event))
          .listen('.draft.ready', (event) => this.onDraft(event));
      }
    },

    async onConversationCreated(event) {
      await this.refreshRow(event.id);
      this.notify(`${event.contact ?? ''} · ${event.subject ?? ''}`);
    },

    async onMessage(event) {
      if (Number(event.conversation_id) === Number(this.conversationId)) {
        await this.refreshThread();
      }
      await this.refreshRow(event.conversation_id);
    },

    async onBreach(event) {
      if (Number(event.conversation_id) === Number(this.conversationId)) {
        await this.refreshThread();
      }
      await this.refreshRow(event.conversation_id);
      this.notify('SLA breached');
    },

    async onDraft(event) {
      if (Number(event.conversation_id) !== Number(this.conversationId)) {
        return;
      }
      this.drafting = false;
      this.lastDraftId = event.draft.id;
      const response = await fetch(this.url('draftShow').replace('__DRAFT__', event.draft.id), {
        headers: { Accept: 'text/html' },
      });
      this.replaceDraft(await response.text());
    },

    async refreshThread() {
      if (!this.conversationId) return;
      const response = await fetch(this.url('thread'), { headers: { Accept: 'text/html' } });
      if (!response.ok) return;
      const container = document.getElementById('messages');
      if (container) {
        container.innerHTML = await response.text();
        this.scrollToLatest();
      }
    },

    async refreshRow(id) {
      const response = await fetch(`/inbox/${id}/row`, { headers: { Accept: 'text/html' } });
      if (!response.ok) return;
      const html = await response.text();
      const existing = document.getElementById(`row-${id}`);
      if (existing) {
        existing.outerHTML = html;
        return;
      }
      const list = document.getElementById('conversation-list');
      if (list) {
        list.insertAdjacentHTML('afterbegin', html);
      }
    },

    async generateDraft() {
      if (!this.conversationId || this.drafting) return;
      this.drafting = true;
      const response = await fetch(this.url('draftStore'), {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': this.csrf(),
        },
        body: JSON.stringify({ instruction: this.instruction ?? null }),
      });

      if (!response.ok) {
        this.drafting = false;
        this.notify('Draft request failed');
        return;
      }

      // Socket first, polling as the fallback when the connection is down.
      if (!this.live) {
        this.pollForDraft();
      }
    },

    pollForDraft(attempt = 0) {
      fetch(this.url('draftLatest'), { headers: { Accept: 'application/json' } })
        .then((response) => response.json())
        .then((payload) => {
          if (payload.draft && payload.draft.id !== this.lastDraftId) {
            this.drafting = false;
            this.lastDraftId = payload.draft.id;
            fetch(this.url('draftShow').replace('__DRAFT__', payload.draft.id), {
              headers: { Accept: 'text/html' },
            })
              .then((response) => response.text())
              .then((html) => this.replaceDraft(html));
            return;
          }
          if (attempt < 10) {
            setTimeout(() => this.pollForDraft(attempt + 1), 1500);
          } else {
            this.drafting = false;
          }
        })
        .catch(() => {
          this.drafting = false;
        });
    },

    replaceDraft(html) {
      const panel = document.getElementById('draft-panel');
      if (!panel) return;
      panel.innerHTML = html;
      panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },

    scrollToLatest() {
      const container = document.getElementById('messages');
      if (container) {
        container.scrollTop = container.scrollHeight;
      }
    },

    notify(message) {
      this.toast = message;
      setTimeout(() => {
        this.toast = null;
      }, 4000);
    },

    csrf() {
      return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    },

    url(name) {
      return this.$el?.dataset?.[name] ?? '';
    },
  }));
}
