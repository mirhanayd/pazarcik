import { defineBehavior, mountBehaviors } from '../core/behavior';
import { attribute, numericAttribute, onDocument, query } from '../core/dom';
import { get, post } from '../core/http';
import { isLiveResponse, isOrderEvent, type LiveResponse, type OrderEvent } from '../core/types';
import { subscribe } from '../realtime/echo';

const REFRESH_INTERVAL = 30_000;
const UPDATED_EVENT = 'live:updated';
const SOUND_PREFERENCE = 'order-sound';

function isEditing(region: HTMLElement): boolean {
    const active = document.activeElement;

    return (
        region.querySelector('details[open]') !== null ||
        (region.contains(active) &&
            (active instanceof HTMLInputElement || active instanceof HTMLSelectElement || active instanceof HTMLTextAreaElement))
    );
}

export const liveRegion = defineBehavior<HTMLElement>({
    name: 'live-region',
    selector: '[data-live-region]',
    mount(region) {
        const source = attribute(region, 'data-live-region');

        if (source === null) {
            return;
        }

        const endpoint = new URL(source, window.location.href);
        endpoint.searchParams.set('live', '1');

        let shown = '';
        let isFinished = false;

        const paint = (response: LiveResponse, isForced: boolean): void => {
            region.dispatchEvent(new CustomEvent<LiveResponse>(UPDATED_EVENT, { detail: response }));
            isFinished = response.done === true;

            if (response.html === shown || (!isForced && isEditing(region))) {
                return;
            }

            shown = response.html;
            region.innerHTML = response.html;
            mountBehaviors(region);
        };

        const refresh = async (isForced = false): Promise<void> => {
            if (isFinished) {
                return;
            }

            const result = await get<unknown>(endpoint.href);

            if (result.ok && isLiveResponse(result.value)) {
                paint(result.value, isForced);
            }
        };

        const submit = async (form: HTMLFormElement): Promise<void> => {
            const result = await post<unknown>(form.action, new FormData(form));

            if (!result.ok) {
                window.alert(result.error.message);
            }

            await refresh(true);
        };

        region.addEventListener('submit', (event) => {
            const form = event.target;

            if (form instanceof HTMLFormElement && form.hasAttribute('data-live-form')) {
                event.preventDefault();
                void submit(form);
            }
        });

        subscribe<OrderEvent>('orders', 'order.updated', isOrderEvent, () => {
            void refresh();
        });

        onDocument('visibilitychange', () => {
            if (!document.hidden) {
                void refresh();
            }
        });

        window.setInterval(() => {
            void refresh();
        }, REFRESH_INTERVAL);
    },
});

export const orderAlert = defineBehavior<HTMLElement>({
    name: 'order-alert',
    selector: '[data-order-alert]',
    mount(region) {
        const toggle = query<HTMLButtonElement>('[data-order-sound]', HTMLButtonElement);
        const title = document.title;
        let audio: AudioContext | null = null;

        const ring = (): void => {
            if (audio === null) {
                return;
            }

            for (const [index, pitch] of [880, 1175, 880].entries()) {
                const startsAt = audio.currentTime + index * 0.22;
                const tone = audio.createOscillator();
                const volume = audio.createGain();
                tone.frequency.value = pitch;
                volume.gain.setValueAtTime(0.35, startsAt);
                volume.gain.exponentialRampToValueAtTime(0.001, startsAt + 0.2);
                tone.connect(volume).connect(audio.destination);
                tone.start(startsAt);
                tone.stop(startsAt + 0.2);
            }
        };

        const paintTitle = (waiting: number): void => {
            document.title = waiting > 0 ? `(${String(waiting)}) ${title}` : title;
        };

        const setSound = (enabled: boolean): void => {
            void audio?.close();
            audio = enabled ? new AudioContext() : null;
            toggle?.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            window.localStorage.setItem(SOUND_PREFERENCE, enabled ? 'on' : 'off');
        };

        toggle?.addEventListener('click', () => {
            setSound(audio === null);
            ring();
        });

        if (window.localStorage.getItem(SOUND_PREFERENCE) === 'on') {
            setSound(true);
            document.addEventListener('pointerdown', () => void audio?.resume(), { once: true });
        }

        region.addEventListener(UPDATED_EVENT, (event) => {
            const waiting = event instanceof CustomEvent && isLiveResponse(event.detail) ? (event.detail.waiting ?? 0) : 0;
            paintTitle(waiting);

            if (waiting > 0) {
                ring();
            }
        });

        paintTitle(numericAttribute(region, 'data-order-alert') ?? 0);
    },
});
