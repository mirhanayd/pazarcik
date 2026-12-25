import { defineBehavior } from '../core/behavior';
import { on, queryAll } from '../core/dom';

const STEPS: Readonly<Record<string, (index: number, last: number) => number>> = {
    ArrowLeft: (index) => index - 1,
    ArrowRight: (index) => index + 1,
    Home: () => 0,
    End: (_index, last) => last,
};

export const chartColumns = defineBehavior<HTMLElement>({
    name: 'chart-columns',
    selector: '[data-chart-columns]',
    mount(group) {
        const columns = queryAll<HTMLElement>('[tabindex]', HTMLElement, group);

        on(group, 'focusin', (event) => {
            for (const column of columns) {
                column.tabIndex = column === event.target ? 0 : -1;
            }
        });

        on(group, 'keydown', (event) => {
            const step = STEPS[event.key];
            const index = columns.findIndex((column) => column === document.activeElement);

            if (step === undefined || index === -1) {
                return;
            }

            event.preventDefault();
            columns[step(index, columns.length - 1)]?.focus();
        });
    },
});
