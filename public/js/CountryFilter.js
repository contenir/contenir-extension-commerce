/**
 * The search above a zone's country checklist: as staff type, only the countries whose names hold what
 * they typed stay in view (ignoring case and accents), and the count of ticked countries below the list
 * keeps up as boxes are ticked. Hidden countries stay ticked and still post.
 */
const plain = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

export default class CountryFilter {
    constructor() {
        this.elements = new Map();
    }

    mount(input) {
        if (this.elements.has(input)) {
            return;
        }

        const list = document.getElementById(input.getAttribute('aria-controls') || '');
        if (!list) {
            return;
        }

        const count = list.parentElement?.querySelector('[data-country-count]');
        const filter = () => {
            const wanted = plain(input.value);
            list.querySelectorAll('[data-country]').forEach((country) => {
                country.hidden = wanted !== '' && !plain(country.dataset.country || '').includes(wanted);
            });
        };
        const recount = () => {
            if (count) {
                const ticked = list.querySelectorAll('input[type="checkbox"]:checked').length;
                count.textContent = ticked + (ticked === 1 ? ' country' : ' countries');
            }
        };
        const keep = (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        };

        input.addEventListener('input', filter);
        input.addEventListener('keydown', keep);
        list.addEventListener('change', recount);
        this.elements.set(input, {
            cleanup: () => {
                input.removeEventListener('input', filter);
                input.removeEventListener('keydown', keep);
                list.removeEventListener('change', recount);
            },
        });
    }

    unmount(input) {
        const state = this.elements.get(input);
        if (!state) {
            return false;
        }

        state.cleanup();
        this.elements.delete(input);

        return true;
    }
}
