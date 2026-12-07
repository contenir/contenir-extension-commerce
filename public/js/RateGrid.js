/**
 * Add class on the Classes and rates screen: the button's data-rate-grid-add names the <template> of an
 * empty row, and its aria-controls the grid's body; each click adds a copy at the end and puts the cursor
 * in its name. A new row's fields post as lists, so any number of them save together with the grid.
 */
export default class RateGrid {
    constructor() {
        this.elements = new Map();
    }

    mount(button) {
        if (this.elements.has(button)) {
            return;
        }

        const add = () => {
            const template = document.getElementById(button.dataset.rateGridAdd || '');
            const body = document.getElementById(button.getAttribute('aria-controls') || '');
            const row = template?.content.querySelector('tr')?.cloneNode(true);
            if (!body || !row) {
                return;
            }

            body.append(row);
            row.querySelector('.table__control')?.focus();
        };

        button.addEventListener('click', add);
        this.elements.set(button, { cleanup: () => button.removeEventListener('click', add) });
    }

    unmount(button) {
        const state = this.elements.get(button);
        if (!state) {
            return false;
        }

        state.cleanup();
        this.elements.delete(button);

        return true;
    }
}
