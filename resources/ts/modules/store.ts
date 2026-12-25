import { defineBehavior, mountBehaviors } from '../core/behavior';
import { attribute, closestOf, numericAttribute, query, queryAll, setHidden, setText } from '../core/dom';
import { post } from '../core/http';
import { isCartResponse } from '../core/types';

const PLAIN_LETTERS: Readonly<Record<string, string>> = {
    ı: 'i',
    ş: 's',
    ğ: 'g',
    ç: 'c',
    ö: 'o',
    ü: 'u',
    â: 'a',
    î: 'i',
    û: 'u',
};

function plain(value: string): string {
    return value.toLocaleLowerCase('tr').replace(/[ışğçöüâîû]/g, (letter) => PLAIN_LETTERS[letter] ?? letter);
}

function paintCartBadge(count: number): void {
    const badge = query<HTMLElement>('[data-cart-badge]', HTMLElement);

    if (badge !== null) {
        setText(badge, count > 99 ? '99+' : String(count));
        setHidden(badge, count === 0);
    }
}

function buttonsOf(form: HTMLFormElement): HTMLButtonElement[] {
    return queryAll<HTMLButtonElement>('button', HTMLButtonElement, form);
}

export const cartRoot = defineBehavior<HTMLElement>({
    name: 'cart-root',
    selector: '[data-cart-root]',
    mount(root) {
        const panel = query<HTMLElement>('[data-cart]', HTMLElement, root);

        if (panel === null) {
            return;
        }

        const keepFocus = (action: string, position: number): void => {
            const form = queryAll<HTMLFormElement>('form', HTMLFormElement, panel).find((item) => item.action === action);

            if (form !== undefined) {
                buttonsOf(form)[position]?.focus();
            }
        };

        const send = async (form: HTMLFormElement, submitter: HTMLElement | null): Promise<void> => {
            const body = new FormData(form);
            const buttons = buttonsOf(form);
            const position = submitter instanceof HTMLButtonElement ? buttons.indexOf(submitter) : -1;
            const isInPanel = panel.contains(form);

            if (submitter instanceof HTMLButtonElement && submitter.name !== '') {
                body.set(submitter.name, submitter.value);
            }

            for (const button of buttons) {
                button.disabled = true;
            }

            const result = await post<unknown>(form.action, body);

            for (const button of buttons) {
                button.disabled = false;
            }

            if (!result.ok) {
                window.alert(result.error.message);

                return;
            }

            if (!isCartResponse(result.value)) {
                return;
            }

            panel.innerHTML = result.value.html;
            mountBehaviors(panel);
            paintCartBadge(result.value.count);

            if (isInPanel) {
                keepFocus(form.action, position);

                return;
            }

            form.reset();
            closestOf<HTMLDialogElement>(form, 'dialog', HTMLDialogElement)?.close();
        };

        root.addEventListener('submit', (event) => {
            const form = event.target;

            if (form instanceof HTMLFormElement && form.hasAttribute('data-cart-form')) {
                event.preventDefault();
                void send(form, event.submitter);
            }
        });
    },
});

export const productFilter = defineBehavior<HTMLInputElement>({
    name: 'product-filter',
    selector: '[data-product-filter]',
    mount(input) {
        const sections = queryAll<HTMLElement>('[data-product-section]', HTMLElement);

        const apply = (): void => {
            const words = plain(input.value).split(/\s+/).filter((word) => word !== '');

            for (const section of sections) {
                const products = queryAll<HTMLElement>('[data-product-name]', HTMLElement, section);
                let visible = 0;

                for (const product of products) {
                    const name = plain(attribute(product, 'data-product-name') ?? '');
                    const matches = words.every((word) => name.includes(word));
                    setHidden(product, !matches);
                    visible += matches ? 1 : 0;
                }

                setHidden(section, visible === 0);
            }
        };

        input.addEventListener('input', apply);
        apply();
    },
});

export const optionEditor = defineBehavior<HTMLElement>({
    name: 'option-editor',
    selector: '[data-option-editor]',
    mount(editor) {
        const groups = query<HTMLElement>('[data-option-groups]', HTMLElement, editor);
        const groupTemplate = query<HTMLTemplateElement>('[data-option-group-template]', HTMLTemplateElement, editor);
        const choiceTemplate = query<HTMLTemplateElement>('[data-option-choice-template]', HTMLTemplateElement, editor);
        const adder = query<HTMLButtonElement>('[data-option-group-add]', HTMLButtonElement, editor);
        const limit = numericAttribute(editor, 'data-option-limit') ?? 1;

        if (groups === null || groupTemplate === null || choiceTemplate === null || adder === null) {
            return;
        }

        let next = 1000;

        const insert = (target: HTMLElement, template: HTMLTemplateElement, group: string): void => {
            next += 1;
            target.insertAdjacentHTML(
                'beforeend',
                template.innerHTML.replaceAll('__GROUP__', group).replaceAll('__CHOICE__', String(next)),
            );
            target.lastElementChild?.querySelector<HTMLInputElement>('input:not([type="hidden"])')?.focus();
        };

        const sync = (): void => {
            adder.disabled = queryAll<HTMLElement>('[data-option-group]', HTMLElement, groups).length >= limit;
        };

        const groupKey = (group: HTMLElement): string =>
            /^options\[([^\]]+)\]/.exec(query<HTMLInputElement>('input', HTMLInputElement, group)?.name ?? '')?.[1] ?? '';

        adder.addEventListener('click', () => {
            insert(groups, groupTemplate, String(next + 1));
            sync();
        });

        groups.addEventListener('click', (event) => {
            const target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            const group = closestOf<HTMLElement>(target, '[data-option-group]', HTMLElement);

            if (group === null) {
                return;
            }

            if (target.closest('[data-option-group-remove]') !== null) {
                group.remove();
                sync();
            } else if (target.closest('[data-option-choice-remove]') !== null) {
                target.closest('[data-option-choice]')?.remove();
            } else if (target.closest('[data-option-choice-add]') !== null) {
                const choices = query<HTMLElement>('[data-option-choices]', HTMLElement, group);

                if (choices !== null) {
                    insert(choices, choiceTemplate, groupKey(group));
                }
            }
        });

        sync();
    },
});
