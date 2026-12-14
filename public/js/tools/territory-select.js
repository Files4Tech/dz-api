/*
 * <territory-select>: the wilaya, the daira and the commune of an address, with a search. Without a library.
 *
 *   <script src="territory-select.js" defer></script>
 *   <form><territory-select lang="fr" src="/algeria-territory.json"></territory-select></form>
 *
 * The form sends the fields wilaya (code), daira (id) and commune (id).
 * Event: territory-change, with event.detail = {wilaya, daira, commune}, and the names in fr, en and ar.
 * The elements are in the page, not in a shadow DOM: the CSS of your site applies to them.
 */
(() => {
const LABELS = {
    fr: { search: 'Rechercher une commune', wilaya: 'Wilaya', daira: 'Daïra', commune: 'Commune', choose: 'Choisir' },
    en: { search: 'Search for a commune', wilaya: 'Wilaya', daira: 'Daira', commune: 'Commune', choose: 'Choose' },
    ar: { search: 'ابحث عن بلدية', wilaya: 'الولاية', daira: 'الدائرة', commune: 'البلدية', choose: 'اختر' },
};

// "béjaïa" finds "Béjaïa", and "الاغواط" finds "الأغواط".
const normalize = (text) => text.normalize('NFKD').replace(/\p{M}/gu, '').toLowerCase()
    .replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

// The communes whose name contains the text, the names that start with the text first.
const searchCommunes = (wilayas, text, limit = 8) => {
    const query = normalize(text);
    if (query.length < 2) {
        return [];
    }
    const found = [];
    wilayas.forEach((wilaya) => wilaya.dairas.forEach((daira) => daira.communes.forEach((commune) => {
        const positions = Object.values(commune.name).map((name) => normalize(name).indexOf(query)).filter((position) => position >= 0);
        if (positions.length > 0) {
            found.push({ wilaya, daira, commune, position: Math.min(...positions) });
        }
    })));

    return found.sort((a, b) => a.position - b.position).slice(0, limit);
};

class TerritorySelect extends HTMLElement {
    #wilayas = [];
    #lang = 'fr';
    #fields = {};

    async connectedCallback() {
        if (this.childElementCount > 0) {
            return; // The element moved in the page.
        }
        this.#lang = this.lang in LABELS ? this.lang : 'fr';
        this.dir = this.#lang === 'ar' ? 'rtl' : 'ltr';
        const labels = LABELS[this.#lang];

        this.#fields.search = Object.assign(document.createElement('input'), { type: 'search', autocomplete: 'off' });
        this.#addField(labels.search, this.#fields.search);
        this.#fields.results = document.createElement('ul');
        this.#fields.results.hidden = true;
        this.append(this.#fields.results);
        ['wilaya', 'daira', 'commune'].forEach((name) => {
            this.#fields[name] = Object.assign(document.createElement('select'), { name, disabled: true });
            this.#addField(labels[name], this.#fields[name]);
            this.#fill(name, []);
        });

        this.#fields.search.addEventListener('input', () => this.#showResults());
        this.#fields.wilaya.addEventListener('change', () => this.#select(this.#fields.wilaya.value));
        this.#fields.daira.addEventListener('change', () => this.#select(this.#fields.wilaya.value, this.#fields.daira.value));
        this.#fields.commune.addEventListener('change', () => this.#notify());

        const response = await fetch(this.getAttribute('src') ?? '/algeria-territory.json');
        if (!response.ok) {
            throw new Error(`territory-select: the server answered ${response.status}.`);
        }
        this.#wilayas = await response.json();
        this.#fill('wilaya', this.#wilayas.map(({ code, name }) => [code, `${code} - ${name[this.#lang]}`]));
    }

    get value() {
        const wilaya = this.#wilayas.find(({ code }) => code === this.#fields.wilaya.value) ?? null;
        const daira = wilaya?.dairas.find(({ id }) => String(id) === this.#fields.daira.value) ?? null;
        const commune = daira?.communes.find(({ id }) => String(id) === this.#fields.commune.value) ?? null;

        return {
            wilaya: wilaya && { code: wilaya.code, name: wilaya.name },
            daira: daira && { id: daira.id, name: daira.name },
            commune,
        };
    }

    #addField(text, field) {
        const label = document.createElement('label');
        const span = document.createElement('span');
        span.textContent = text;
        label.append(span, field);
        this.append(label);
    }

    #fill(name, options) {
        const select = this.#fields[name];
        select.replaceChildren(new Option(LABELS[this.#lang].choose, ''), ...options.map(([value, text]) => new Option(text, value)));
        select.disabled = options.length === 0;
    }

    #select(wilayaCode, dairaId = '', communeId = '') {
        const toOptions = (items) => (items ?? []).map(({ id, name }) => [id, name[this.#lang]]);
        const wilaya = this.#wilayas.find(({ code }) => code === wilayaCode);
        const daira = wilaya?.dairas.find(({ id }) => String(id) === String(dairaId));
        this.#fields.wilaya.value = wilayaCode;
        this.#fill('daira', toOptions(wilaya?.dairas));
        this.#fields.daira.value = dairaId;
        this.#fill('commune', toOptions(daira?.communes));
        this.#fields.commune.value = communeId;
        this.#notify();
    }

    #showResults() {
        const found = searchCommunes(this.#wilayas, this.#fields.search.value);
        this.#fields.results.replaceChildren(...found.map(({ wilaya, daira, commune }) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = `${commune.name[this.#lang]} (${wilaya.code} - ${wilaya.name[this.#lang]})`;
            button.addEventListener('click', () => {
                this.#select(wilaya.code, daira.id, commune.id);
                this.#fields.search.value = '';
                this.#showResults();
                this.#fields.commune.focus();
            });
            const item = document.createElement('li');
            item.append(button);

            return item;
        }));
        this.#fields.results.hidden = found.length === 0;
    }

    #notify() {
        this.dispatchEvent(new CustomEvent('territory-change', { bubbles: true, detail: this.value }));
    }
}

customElements.define('territory-select', TerritorySelect);
})();
