/*
 * <algeria-communes-map>: the 1541 communes of Algeria (division of 2026) on a map with a zoom on each wilaya.
 * Without a library.
 *
 *   <script src="algeria-communes-map.js" defer></script>
 *   <algeria-communes-map lang="fr" src="/algeria-communes-map.json"></algeria-communes-map>
 *
 * Attributes: lang (fr, en or ar), src (address of the JSON file), wilaya (code of the wilaya to enlarge).
 * Property:   communes, the list of the communes, with their id, name, daira and wilaya.
 * Mouse:      a click enlarges a wilaya, then selects a commune. The enlarged map moves when it is dragged.
 * Method:     showCommune(id), which enlarges the wilaya of the commune and selects the commune.
 * Events:     communes-load, when the map is ready.
 *             commune-select, with event.detail = {id, name, daira: {id, name}, wilaya: {code, name}}.
 * Colors:     the CSS variables --map-color, --map-hover, --map-selected, --map-stroke and --map-border.
 *
 * Boundaries: (c) OpenStreetMap contributors and UNHCR / HDX, under the ODbL 1.0 license. Keep this notice.
 * https://www.openstreetmap.org/copyright https://opendatacommons.org/licenses/odbl/1-0/
 */
(() => {
const LABELS = {
    fr: { map: 'Carte des communes', back: "Toute l'Algérie", wilaya: 'Wilaya', daira: 'Daïra' },
    en: { map: 'Map of the communes', back: 'All of Algeria', wilaya: 'Wilaya', daira: 'Daira' },
    ar: { map: 'خريطة البلديات', back: 'كل الجزائر', wilaya: 'الولاية', daira: 'الدائرة' },
};
const SVG = 'http://www.w3.org/2000/svg';
const ZOOM_DURATION = 350;
// In pixels. A shorter move of the pointer is a click.
const DRAG_THRESHOLD = 5;

// A constructed stylesheet also works with a strict Content-Security-Policy.
const STYLES = new CSSStyleSheet();
STYLES.replaceSync(`
    :host { display: block; position: relative; aspect-ratio: 1; }
    :host([hidden]) { display: none; }
    svg { display: block; width: 100%; height: 100%; }
    path { stroke-linejoin: round; vector-effect: non-scaling-stroke; }
    .communes path { fill: var(--map-color, #b7dfc8); stroke: var(--map-stroke, #fff); stroke-width: .4; cursor: pointer; }
    .is-zoomed { cursor: grab; touch-action: pinch-zoom; user-select: none; }
    .is-zoomed .communes path { stroke-width: 1; cursor: inherit; }
    .is-dragging { cursor: grabbing; }
    .is-zoomed .communes g:not(.is-current) { opacity: .35; }
    .communes path:hover { fill: var(--map-hover, #12a05f); }
    .communes path.is-selected { fill: var(--map-selected, #006233); }
    .borders { fill: none; stroke: var(--map-border, #0b8a50); stroke-width: 1; pointer-events: none; }
    button {
        position: absolute;
        inset-block-start: 8px;
        inset-inline-start: 8px;
        padding: 8px 14px;
        border: 0;
        border-radius: 8px;
        background: #070d18;
        color: #fff;
        font: inherit;
        font-size: 14px;
        cursor: pointer;
    }
    .tip {
        position: absolute;
        z-index: 1;
        padding: 6px 12px;
        border-radius: 6px;
        background: #070d18;
        color: #fff;
        font-size: 14px;
        line-height: 1.4;
        white-space: nowrap;
        pointer-events: none;
    }
    .tip strong { display: block; }
    [hidden] { display: none; }
`);

// The first two numbers of an arc are a point, the next ones are the moves from one point to the next.
const toPoints = (arc) => {
    const points = [[arc[0], arc[1]]];
    for (let i = 2; i < arc.length; i += 2) {
        const [x, y] = points.at(-1);
        points.push([x + arc[i], y + arc[i + 1]]);
    }

    return points;
};

class AlgeriaCommunesMap extends HTMLElement {
    static observedAttributes = ['lang', 'wilaya'];

    #data = null;
    #communes = new Map();
    #paths = new Map();
    #groups = new Map();
    #boxes = new Map();
    #selected = null;
    #box = null;
    #animation = 0;
    #drag = null;
    #svg = document.createElementNS(SVG, 'svg');
    #back = document.createElement('button');
    #tip = document.createElement('div');

    constructor() {
        super();
        this.#svg.setAttribute('role', 'img');
        this.#back.type = 'button';
        this.#back.hidden = true;
        this.#tip.className = 'tip';
        this.#tip.hidden = true;

        const root = this.attachShadow({ mode: 'open' });
        root.adoptedStyleSheets = [STYLES];
        root.append(this.#svg, this.#back, this.#tip);

        this.#back.addEventListener('click', () => { this.wilaya = ''; });
        this.#svg.addEventListener('click', (event) => this.#onClick(event));
        this.#svg.addEventListener('pointerdown', (event) => this.#startDrag(event));
        this.#svg.addEventListener('pointermove', (event) => {
            if (!this.#moveDrag(event)) {
                this.#showTip(event);
            }
        });
        this.#svg.addEventListener('pointerup', () => this.#endDrag());
        this.#svg.addEventListener('pointercancel', () => this.#endDrag());
        this.#svg.addEventListener('pointerleave', () => { this.#tip.hidden = true; });
    }

    async connectedCallback() {
        this.#updateLabels();
        if (this.#data) {
            return; // The element moved in the page.
        }
        const response = await fetch(this.getAttribute('src') ?? '/algeria-communes-map.json');
        if (!response.ok) {
            throw new Error(`algeria-communes-map: the server answered ${response.status}.`);
        }
        this.#draw(await response.json());
        this.#zoom(false);
        this.dispatchEvent(new CustomEvent('communes-load', { bubbles: true }));
    }

    attributeChangedCallback(name) {
        if (name === 'lang') {
            this.#updateLabels();
        } else if (this.#data) {
            this.#zoom(true);
        }
    }

    get wilaya() {
        const code = this.getAttribute('wilaya');

        return code ? code.padStart(2, '0') : '';
    }

    set wilaya(code) {
        this.setAttribute('wilaya', code ?? '');
    }

    get communes() {
        return [...this.#communes.values()];
    }

    showCommune(id) {
        const commune = this.#communes.get(Number(id));
        if (!commune) {
            return;
        }
        this.#paths.get(this.#selected)?.classList.remove('is-selected');
        this.#paths.get(commune.id).classList.add('is-selected');
        this.#selected = commune.id;
        if (this.wilaya !== commune.wilaya.code) {
            this.wilaya = commune.wilaya.code;
        }
        this.dispatchEvent(new CustomEvent('commune-select', { bubbles: true, detail: commune }));
    }

    get #lang() {
        return this.lang in LABELS ? this.lang : 'fr';
    }

    #updateLabels() {
        this.#svg.setAttribute('aria-label', LABELS[this.#lang].map);
        this.#back.textContent = LABELS[this.#lang].back;
        this.#tip.dir = this.#lang === 'ar' ? 'rtl' : 'ltr';
    }

    #draw(data) {
        this.#data = data;
        const arcs = data.arcs.map(toPoints);
        const wilayasOfArcs = arcs.map(() => []);
        const layer = document.createElementNS(SVG, 'g');
        layer.setAttribute('class', 'communes');

        data.communes.forEach(({ id, name, daira: dairaId, arcs: rings }) => {
            const daira = data.dairas[dairaId];
            const code = daira.wilaya;
            this.#communes.set(id, { id, name, daira: { id: dairaId, name: daira.name }, wilaya: { code, name: data.wilayas[code] } });

            const path = document.createElementNS(SVG, 'path');
            path.dataset.id = id;
            path.setAttribute('d', rings.map((ring) => {
                const points = ring.flatMap((index) => {
                    // ~index is the same arc in the other direction.
                    const arc = index < 0 ? arcs[~index].toReversed() : arcs[index];
                    wilayasOfArcs[index < 0 ? ~index : index].push(code);

                    return arc.slice(1);
                });
                points.forEach(([x, y]) => this.#extendBox(code, x, y));

                return `M${points.join('L')}Z`;
            }).join(''));
            this.#paths.set(id, path);

            if (!this.#groups.has(code)) {
                this.#groups.set(code, document.createElementNS(SVG, 'g'));
                layer.append(this.#groups.get(code));
            }
            this.#groups.get(code).append(path);
        });

        // The borders of the wilayas: the arcs that do not have the same wilaya on both sides.
        const borders = document.createElementNS(SVG, 'path');
        borders.setAttribute('class', 'borders');
        borders.setAttribute('d', arcs.filter((arc, index) => new Set(wilayasOfArcs[index]).size > 1 || wilayasOfArcs[index].length === 1)
            .map((arc) => `M${arc.join('L')}`).join(''));
        this.#svg.append(layer, borders);
    }

    #extendBox(code, x, y) {
        const [left, top, right, bottom] = this.#boxes.get(code) ?? [x, y, x, y];
        this.#boxes.set(code, [Math.min(left, x), Math.min(top, y), Math.max(right, x), Math.max(bottom, y)]);
    }

    #zoom(animated) {
        const { wilaya } = this;
        const zoomed = this.#boxes.has(wilaya);
        const [left, top, right, bottom] = this.#boxes.get(wilaya) ?? [0, 0, ...this.#data.size];
        const margin = Math.max(right - left, bottom - top) * (zoomed ? 0.08 : 0.01);
        const target = [left - margin, top - margin, right - left + 2 * margin, bottom - top + 2 * margin];

        this.#svg.classList.toggle('is-zoomed', zoomed);
        this.#groups.forEach((group, code) => group.classList.toggle('is-current', code === wilaya));
        this.#back.hidden = !zoomed;
        this.#tip.hidden = true;

        cancelAnimationFrame(this.#animation);
        const from = this.#box;
        if (!animated || !from || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.#setBox(target);
            return;
        }
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min(1, Math.max(0, (now - start) / ZOOM_DURATION));
            const eased = 1 - (1 - progress) ** 3;
            this.#setBox(target.map((value, index) => from[index] + (value - from[index]) * eased));
            if (progress < 1) {
                this.#animation = requestAnimationFrame(step);
            }
        };
        this.#animation = requestAnimationFrame(step);
    }

    #setBox(box) {
        this.#box = box;
        this.#svg.setAttribute('viewBox', box.map(Math.round).join(' '));
    }

    #startDrag(event) {
        this.#drag = null;
        if (event.isPrimary && event.button === 0 && this.#boxes.has(this.wilaya)) {
            this.#drag = { x: event.clientX, y: event.clientY, box: null, active: true };
        }
    }

    #moveDrag(event) {
        const drag = this.#drag;
        if (!drag?.active) {
            return false;
        }
        if (event.buttons === 0) {
            this.#endDrag(); // The button was released outside of the map.
            return false;
        }
        const x = event.clientX - drag.x;
        const y = event.clientY - drag.y;
        if (!drag.box) {
            if (Math.hypot(x, y) < DRAG_THRESHOLD) {
                return false;
            }
            cancelAnimationFrame(this.#animation);
            drag.box = this.#box;
            // Only now: with a capture from the start, a click would not reach the commune.
            this.#svg.setPointerCapture(event.pointerId);
            this.#svg.classList.add('is-dragging');
            this.#tip.hidden = true;
        }

        const [left, top, width, height] = drag.box;
        const scale = Math.max(width / this.#svg.clientWidth, height / this.#svg.clientHeight);
        const [mapWidth, mapHeight] = this.#data.size;
        // The center of the view stays on the map.
        this.#setBox([
            Math.max(-width / 2, Math.min(left - x * scale, mapWidth - width / 2)),
            Math.max(-height / 2, Math.min(top - y * scale, mapHeight - height / 2)),
            width,
            height,
        ]);

        return true;
    }

    #endDrag() {
        if (this.#drag) {
            this.#drag.active = false;
        }
        this.#svg.classList.remove('is-dragging');
    }

    #onClick(event) {
        if (this.#drag?.box) {
            return; // The end of a move of the map.
        }
        const commune = this.#communes.get(Number(event.target.dataset.id));
        if (!commune) {
            return;
        }
        // The communes of the north are too small on the whole map: the first click enlarges the wilaya.
        if (commune.wilaya.code === this.wilaya) {
            this.showCommune(commune.id);
        } else {
            this.wilaya = commune.wilaya.code;
        }
    }

    #showTip(event) {
        const commune = this.#communes.get(Number(event.target.dataset.id));
        this.#tip.hidden = !commune;
        if (!commune) {
            return;
        }
        const labels = LABELS[this.#lang];
        const name = document.createElement('strong');
        name.textContent = commune.name[this.#lang];
        this.#tip.replaceChildren(
            name,
            `${labels.daira} : ${commune.daira.name[this.#lang]}`,
            document.createElement('br'),
            `${labels.wilaya} : ${commune.wilaya.code} - ${commune.wilaya.name[this.#lang]}`,
        );

        // The label stays inside the map.
        const box = this.getBoundingClientRect();
        const x = event.clientX - box.x - this.#tip.offsetWidth / 2;
        const y = event.clientY - box.y - this.#tip.offsetHeight - 14;
        this.#tip.style.left = `${Math.max(0, Math.min(x, box.width - this.#tip.offsetWidth))}px`;
        this.#tip.style.top = `${y < 0 ? event.clientY - box.y + 22 : y}px`;
    }
}

customElements.define('algeria-communes-map', AlgeriaCommunesMap);
})();
