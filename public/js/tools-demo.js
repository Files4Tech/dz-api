// The examples of the Tools pages, and the map of the home page. The tools are in public/js/tools/.
const homeMap = document.querySelector('[data-home-map]');
homeMap?.addEventListener('wilaya-select', ({ detail }) => {
    window.location.assign(`${homeMap.dataset.homeMap}?wilaya=${detail.code}`);
});

const communesDemo = document.querySelector('[data-communes-demo]');
if (communesDemo) {
    const map = communesDemo.querySelector('algeria-communes-map');
    const selected = communesDemo.querySelector('[data-map-selected]');
    const search = communesDemo.querySelector('input');
    const results = communesDemo.querySelector('ul');
    const { lang } = document.documentElement;
    const normalize = (text) => text.normalize('NFKD').replace(/\p{M}/gu, '').toLowerCase()
        .replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

    const showResults = () => {
        const query = normalize(search.value);
        const found = query.length < 2 ? [] : map.communes
            .map((commune) => ({ commune, position: Math.min(...Object.values(commune.name).map((name) => normalize(name).indexOf(query)).filter((position) => position >= 0)) }))
            .filter(({ position }) => Number.isFinite(position))
            .sort((a, b) => a.position - b.position)
            .slice(0, 8);
        results.replaceChildren(...found.map(({ commune }) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = `${commune.name[lang]} (${commune.wilaya.code} - ${commune.wilaya.name[lang]})`;
            button.addEventListener('click', () => {
                search.value = '';
                showResults();
                map.showCommune(commune.id);
            });
            const item = document.createElement('li');
            item.append(button);

            return item;
        }));
        results.hidden = found.length === 0;
    };

    map.addEventListener('commune-select', ({ detail }) => {
        const place = document.createElement('small');
        place.textContent = `${detail.daira.name[lang]}, ${detail.wilaya.code} - ${detail.wilaya.name[lang]}`;
        selected.replaceChildren(detail.name[lang], place);
    });
    const enableSearch = () => { search.disabled = false; };
    map.addEventListener('communes-load', enableSearch);
    if (map.communes.length > 0) {
        enableSearch();
    }
    search.addEventListener('input', showResults);
    map.wilaya = new URLSearchParams(window.location.search).get('wilaya');
}

const mapDemo = document.querySelector('[data-map-demo]');
if (mapDemo) {
    const map = mapDemo.querySelector('algeria-map');
    const selected = mapDemo.querySelector('[data-map-selected]');
    const toggle = (button, onChange) => button.addEventListener('click', () => {
        const pressed = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
        onChange(pressed);
    });

    map.addEventListener('wilaya-select', ({ detail }) => { selected.textContent = `${detail.code} - ${detail.name}`; });
    toggle(mapDemo.querySelector('[data-map-north]'), (pressed) => map.setAttribute('view', pressed ? 'north' : 'full'));
    const valuesNote = mapDemo.querySelector('[data-map-values-note]');
    // Invented numbers.
    toggle(mapDemo.querySelector('[data-map-values]'), (pressed) => {
        map.values = pressed ? { 16: 120, 31: 95, 25: 80, 19: 70, '09': 60, 30: 45, 13: 40, '05': 35, 47: 25, 11: 15 } : {};
        valuesNote.textContent = pressed ? valuesNote.dataset.text : '';
    });
}

const formDemo = document.querySelector('[data-form-demo]');
if (formDemo) {
    const output = formDemo.querySelector('pre');
    formDemo.addEventListener('territory-change', ({ detail }) => {
        output.hidden = false;
        output.firstElementChild.textContent = JSON.stringify(detail, null, 2);
    });
}

const finderDemo = document.querySelector('[data-finder-demo]');
if (finderDemo) {
    const names = finderDemo.querySelector('textarea');
    // The first name of each wilaya is in French.
    const isPageLanguage = document.documentElement.lang === 'ar' ? (name) => /\p{Script=Arabic}/u.test(name) : () => true;
    const addCell = (row, text) => {
        const cell = row.insertCell();
        cell.dir = 'auto';
        cell.textContent = text;
    };
    const findAll = () => {
        const lines = names.value.split('\n').map((line) => line.trim()).filter(Boolean).slice(0, 500);
        finderDemo.querySelector('tbody').replaceChildren(...lines.map((line) => {
            const code = findWilaya(line);
            const row = document.createElement('tr');
            addCell(row, line);
            addCell(row, code ?? '');
            addCell(row, code ? WILAYA_NAMES[code].find(isPageLanguage) : finderDemo.dataset.unknown);

            return row;
        }));
    };
    names.addEventListener('input', findAll);
    findAll();
}
