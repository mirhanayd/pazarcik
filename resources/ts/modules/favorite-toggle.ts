import { defineBehavior } from '../core/behavior';
import { attribute, toggleClass } from '../core/dom';
import { post } from '../core/http';
import { isFavoriteToggleResponse } from '../core/types';

export const favoriteToggle = defineBehavior<HTMLButtonElement>({
    name: 'favorite-toggle',
    selector: '[data-favorite-toggle]',
    mount(button) {
        const endpoint = attribute(button, 'data-favorite-toggle');
        const redirect = attribute(button, 'data-favorite-redirect');

        if (endpoint === null) {
            return;
        }

        button.addEventListener('click', () => {
            if (redirect !== null) {
                window.location.assign(redirect);

                return;
            }

            button.disabled = true;

            void post<unknown>(endpoint).then((result) => {
                button.disabled = false;

                if (!result.ok || !isFavoriteToggleResponse(result.value)) {
                    return;
                }

                toggleClass(button, 'is-active', result.value.favorited);
                button.setAttribute('aria-pressed', result.value.favorited ? 'true' : 'false');
            });
        });
    },
});
