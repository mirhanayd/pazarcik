import { defineBehavior } from '../core/behavior';
import { attribute, numericAttribute, query, queryAll, setHidden, setText, toggleClass } from '../core/dom';
import { post } from '../core/http';
import {
    isInboxCountsEvent,
    isInboxMessageEvent,
    type InboxCountsEvent,
    type InboxMessage,
    type InboxMessageEvent,
} from '../core/types';
import { subscribe } from '../realtime/echo';

function appendBubble(list: HTMLElement, message: InboxMessage): void {
    const item = document.createElement('li');
    item.className = `thread__bubble ${message.is_mine ? 'thread__bubble--out' : 'thread__bubble--in'}`;

    const text = document.createElement('p');
    text.className = 'thread__text';
    text.textContent = message.body;

    const time = document.createElement('time');
    time.className = 'thread__time';
    time.textContent = message.time;

    item.append(text, time);
    list.append(item);
    list.scrollTop = list.scrollHeight;
}

export const inboxThread = defineBehavior<HTMLElement>({
    name: 'inbox-thread',
    selector: '[data-inbox-thread]',
    mount(root) {
        const list = query<HTMLElement>('[data-thread-messages]', HTMLElement, root);
        const form = query<HTMLFormElement>('[data-thread-form]', HTMLFormElement, root);
        const field = query<HTMLTextAreaElement>('[data-thread-input]', HTMLTextAreaElement, root);
        const submit = query<HTMLButtonElement>('[data-thread-submit]', HTMLButtonElement, root);
        const error = query<HTMLElement>('[data-thread-error]', HTMLElement, root);
        const conversationId = numericAttribute(root, 'data-inbox-thread');
        const readEndpoint = attribute(root, 'data-thread-read');

        if (list === null || form === null || field === null || submit === null || error === null || conversationId === null) {
            return;
        }

        const shown = new Set<number>();

        const show = (message: InboxMessage): void => {
            if (shown.has(message.id)) {
                return;
            }

            shown.add(message.id);
            appendBubble(list, message);
        };

        const setBusy = (busy: boolean): void => {
            field.disabled = busy;
            submit.disabled = busy;
        };

        const send = async (): Promise<void> => {
            const message = field.value.trim();

            if (message === '') {
                return;
            }

            setBusy(true);
            const result = await post<unknown>(form.action, { message });
            const delivered = result.ok && isInboxMessageEvent(result.value);
            setBusy(false);
            setHidden(error, delivered);

            if (result.ok && isInboxMessageEvent(result.value)) {
                field.value = '';
                show(result.value.message);
            }

            field.focus();
        };

        list.scrollTop = list.scrollHeight;

        for (const quick of queryAll<HTMLButtonElement>('[data-thread-quick]', HTMLButtonElement, root)) {
            quick.addEventListener('click', () => {
                field.value = quick.dataset['threadQuick'] ?? '';
                field.focus();
            });
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            void send();
        });

        field.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                void send();
            }
        });

        subscribe<InboxMessageEvent>('inbox', 'inbox.message.created', isInboxMessageEvent, (payload) => {
            if (payload.conversation.id !== conversationId) {
                return;
            }

            show(payload.message);

            if (!payload.message.is_mine && readEndpoint !== null) {
                void post<unknown>(readEndpoint);
            }
        });
    },
});

export const inboxBadge = defineBehavior<HTMLElement>({
    name: 'inbox-badge',
    selector: '[data-inbox-badge]',
    mount(badge) {
        const paint = (payload: InboxCountsEvent): void => {
            const count = payload.counts.unread_messages_total;
            setText(badge, count > 99 ? '99+' : String(count));
            setHidden(badge, count === 0);
        };

        subscribe<InboxCountsEvent>('inbox', 'inbox.message.created', isInboxCountsEvent, paint);
        subscribe<InboxCountsEvent>('inbox', 'inbox.read.updated', isInboxCountsEvent, paint);
    },
});

export const inboxPane = defineBehavior<HTMLElement>({
    name: 'inbox-pane',
    selector: '[data-inbox-pane]',
    mount(pane) {
        const openers = queryAll<HTMLAnchorElement>('[data-thread-open]', HTMLAnchorElement, pane);

        for (const opener of openers) {
            opener.addEventListener('click', () => {
                toggleClass(pane, 'is-thread-open', true);
            });
        }

        const back = query<HTMLButtonElement>('[data-thread-back]', HTMLButtonElement, pane);

        back?.addEventListener('click', () => {
            toggleClass(pane, 'is-thread-open', false);
        });
    },
});
