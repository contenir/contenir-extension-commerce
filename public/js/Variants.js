/**
 * The Variants field: its control, a textarea marked data-commerce-variants, is hidden and drawn as an
 * editable table with a row for each variant, in order: a drag handle, the site's own columns, the label,
 * the shipping class, the price including GST and the stock (blank when it isn't counted; 0 shows the
 * variant as sold), and a remove button. Add variant puts an empty row at the end. The table carries
 * the dashboard's table--editable and data-table-reorder, so its EditableTable and TableReorder move
 * through it and reorder it where the host enhances markup added after the page loads; without them the
 * rows still add, remove and save. Each edit writes the rows back into the textarea as JSON, which the
 * add-on reads when the record is saved; a form saved with no edit to the table posts nothing, which
 * leaves the variants as they are. Each saved row also posts the stock it was loaded with, so a sale
 * made meanwhile isn't undone unless the stock itself was changed. The table starts from the
 * data-control the host writes, or from the textarea's own value when the form comes back with a
 * problem, so nothing typed is lost; without data-control there is nothing to start from, so no table is
 * drawn. A variant on an order can't be removed: its remove button says why.
 */
const GRIP = 'M9 5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M9 12m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M9 19m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M15 5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M15 12m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M15 19m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0';
const TRASH = 'M4 7l16 0M10 11l0 6M14 11l0 6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3';

function element(tag, attributes = {}, children = []) {
    const node = document.createElement(tag);
    Object.entries(attributes).forEach(([name, value]) => {
        if (value !== null && value !== undefined && value !== false) {
            node.setAttribute(name, value === true ? '' : String(value));
        }
    });
    node.append(...children);

    return node;
}

function icon(path) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('aria-hidden', 'true');
    const line = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    line.setAttribute('d', path);
    svg.append(line);

    return svg;
}

function parse(text, fallback) {
    try {
        const parsed = JSON.parse(text);

        return parsed === null || typeof parsed !== 'object' ? fallback : parsed;
    } catch {
        return fallback;
    }
}

function select(options, value, label, column) {
    const control = element('select', { class: 'select table__control', 'aria-label': label, 'data-column': column });
    control.append(element('option', { value: '' }, ['']));
    options.forEach((option) => {
        control.append(element('option', { value: option.value, selected: option.value === value }, [option.text]));
    });
    if (value !== '' && !options.some((option) => option.value === value)) {
        control.append(element('option', { value, selected: true }, [value]));
    }

    return control;
}

function input(value, label, column, attributes = {}) {
    return element('input', {
        type: 'text',
        class: 'input table__control',
        value,
        'aria-label': label,
        'data-column': column,
        ...attributes,
    });
}

export default class Variants {
    constructor() {
        this.elements = new Map();
    }

    mount(control) {
        if (this.elements.has(control)) {
            return;
        }

        const data = parse(control.dataset.control || '{}', {});
        if (data.problem || !Array.isArray(data.variants)) {
            const note = element('p', { class: 'text--muted' }, [data.problem || 'The variants can’t be edited here.']);
            control.hidden = true;
            control.after(note);
            this.elements.set(control, {
                cleanup: () => {
                    note.remove();
                    control.hidden = false;
                },
            });

            return;
        }

        const columns = Array.isArray(data.columns) ? data.columns : [];
        const classes = Array.isArray(data.classes) ? data.classes : [];
        const stored = data.variants;
        const orders = new Map(stored.map((variant) => [variant.id, variant.orders || 0]));
        const posted = control.value.trim() === '' ? null : parse(control.value, null);
        const rows = Array.isArray(posted) ? posted : stored;

        const body = element('tbody', { class: 'table__body' });
        const head = element('tr', { class: 'table__row' }, [
            element('th', { class: 'table__head table__handle' }, [element('span', { class: 'sr-only' }, ['Order'])]),
            ...columns.map((column) => element('th', { class: 'table__head' }, [column.label])),
            element('th', { class: 'table__head' }, ['Label']),
            element('th', { class: 'table__head' }, ['Shipping class']),
            element('th', { class: 'table__head', style: 'text-align:right' }, ['Price (incl. GST)']),
            element('th', { class: 'table__head' }, ['Stock']),
            element('th', { class: 'table__head table__actions' }, [element('span', { class: 'sr-only' }, ['Remove'])]),
        ]);
        const table = element('table', { class: 'table table--editable table--compact', 'data-table-reorder': true }, [
            element('thead', { class: 'table__header' }, [head]),
            body,
        ]);
        const add = element('button', { type: 'button', class: 'btn btn--outline btn--sm' }, [
            icon('M12 5l0 14M5 12l14 0'),
            element('span', {}, ['Add variant']),
        ]);
        const wrapper = element('div', { class: 'stack stack--md', 'data-commerce-variants-table': true }, [
            element('div', { class: 'table__wrapper table__wrapper--borderless' }, [table]),
            element('div', { class: 'actionbar' }, [
                add,
                element('span', { class: 'text--muted' }, [
                    'Leave Stock blank when it isn’t counted. Set it to 0 to show the variant as sold.',
                ]),
            ]),
        ]);

        const write = () => {
            control.value = JSON.stringify([...body.rows].map((row) => this.read(row)));
        };
        const addRow = (variant) => {
            const row = this.row(variant, columns, classes, orders.get(variant.id) || 0);
            body.append(row);

            return row;
        };

        rows.forEach((variant) => addRow(variant));
        const onAdd = () => {
            const row = addRow({ id: null, label: '', shippingClass: '', price: '', stock: '', columns: {} });
            row.querySelector('.table__control')?.focus();
            write();
        };
        const onClick = (event) => {
            const remove = event.target.closest('[data-variant-remove]');
            if (remove && !remove.disabled) {
                remove.closest('tr')?.remove();
                write();
            }
        };
        const onChange = (event) => {
            const stock = event.target.closest('[data-column="stock"]');
            if (stock) {
                stock.closest('td')?.querySelector('[data-variant-sold]')?.toggleAttribute('hidden', stock.value.trim() !== '0');
            }
            write();
        };

        add.addEventListener('click', onAdd);
        body.addEventListener('click', onClick);
        table.addEventListener('input', onChange);
        table.addEventListener('change', onChange);
        table.addEventListener('table:reorder', write);
        control.hidden = true;
        control.after(wrapper);
        wrapper.dispatchEvent(new CustomEvent('contenir:enhance', { bubbles: true }));

        this.elements.set(control, {
            cleanup: () => {
                add.removeEventListener('click', onAdd);
                body.removeEventListener('click', onClick);
                table.removeEventListener('input', onChange);
                table.removeEventListener('change', onChange);
                table.removeEventListener('table:reorder', write);
                wrapper.remove();
                control.hidden = false;
            },
        });
    }

    row(variant, columns, classes, orders) {
        const own = variant.columns || {};
        const stock = String(variant.stock ?? '');
        const remove = element('button', {
            type: 'button',
            class: 'btn btn--ghost btn--icon',
            'data-variant-remove': true,
            'aria-label': orders > 0 ? 'Can’t remove: it is on an order' : 'Remove',
            title: orders > 0
                ? `On ${orders === 1 ? 'an order' : `${orders} orders`}, so it can’t be removed. Set its stock to 0 to stop selling it instead.`
                : null,
            disabled: orders > 0,
        }, [icon(TRASH)]);

        const was = variant.id ? String(variant.stockWas ?? variant.stock ?? '') : null;

        return element('tr', {
            class: `table__row${variant.id ? '' : ' table__row--new'}`,
            'data-variant-id': variant.id || '',
            'data-stock-was': was,
        }, [
            element('td', { class: 'table__cell table__handle' }, [
                element('button', { type: 'button', class: 'btn btn--ghost btn--icon', 'aria-label': 'Drag to reorder' }, [icon(GRIP)]),
            ]),
            ...columns.map((column) => element('td', { class: 'table__cell' }, [
                Array.isArray(column.options)
                    ? select(column.options, String(own[column.name] ?? ''), column.label, `columns.${column.name}`)
                    : input(String(own[column.name] ?? ''), column.label, `columns.${column.name}`),
            ])),
            element('td', { class: 'table__cell' }, [
                input(variant.label || '', 'Label', 'label', { class: 'input table__control table__control--wide' }),
            ]),
            element('td', { class: 'table__cell' }, [
                select(classes, String(variant.shippingClass ?? ''), 'Shipping class', 'shippingClass'),
            ]),
            element('td', { class: 'table__cell', style: 'text-align:right' }, [
                input(String(variant.price ?? ''), 'Price including GST', 'price', {
                    class: 'input table__control table__control--number',
                    inputmode: 'decimal',
                }),
            ]),
            element('td', { class: 'table__cell' }, [
                input(stock, 'Stock', 'stock', {
                    class: 'input table__control table__control--number',
                    inputmode: 'numeric',
                    placeholder: 'Not counted',
                }),
                element('span', { class: 'badge', 'data-variant-sold': true, hidden: stock.trim() !== '0' }, ['Sold']),
            ]),
            element('td', { class: 'table__cell table__actions' }, [remove]),
        ]);
    }

    read(row) {
        const variant = { id: Number(row.dataset.variantId) || null, columns: {} };
        if (row.dataset.stockWas !== undefined) {
            variant.stockWas = row.dataset.stockWas;
        }
        row.querySelectorAll('[data-column]').forEach((control) => {
            const name = control.dataset.column;
            if (name.startsWith('columns.')) {
                variant.columns[name.slice(8)] = control.value;
            } else {
                variant[name] = control.value;
            }
        });

        return variant;
    }

    unmount(control) {
        const state = this.elements.get(control);
        if (!state) {
            return false;
        }

        state.cleanup();
        this.elements.delete(control);

        return true;
    }
}
