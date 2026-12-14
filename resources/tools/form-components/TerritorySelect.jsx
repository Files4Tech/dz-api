// The wilaya, the daira and the commune of an address, with a search. React 18 or later.
//
//   <TerritorySelect lang="fr" src="/algeria-territory.json" onChange={(territory) => console.log(territory)} />
//
// The form sends the fields wilaya (code), daira (id) and commune (id).
// onChange receives {wilaya, daira, commune}, with the names in fr, en and ar.
import { useEffect, useMemo, useState } from 'react';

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

const EMPTY = { wilaya: '', daira: '', commune: '' };

export default function TerritorySelect({ lang = 'fr', src = '/algeria-territory.json', onChange }) {
    const [wilayas, setWilayas] = useState([]);
    const [selected, setSelected] = useState(EMPTY);
    const [search, setSearch] = useState('');
    const labels = LABELS[lang] ?? LABELS.fr;

    useEffect(() => {
        const controller = new AbortController();
        fetch(src, { signal: controller.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(new Error(`The server answered ${response.status}.`))))
            .then(setWilayas)
            .catch((error) => {
                if (error.name !== 'AbortError') {
                    console.error('TerritorySelect:', error);
                }
            });

        return () => controller.abort();
    }, [src]);

    const results = useMemo(() => searchCommunes(wilayas, search), [wilayas, search]);
    const dairas = wilayas.find(({ code }) => code === selected.wilaya)?.dairas ?? [];
    const communes = dairas.find(({ id }) => String(id) === selected.daira)?.communes ?? [];

    const select = (next) => {
        const value = { ...EMPTY, ...next };
        setSelected(value);
        const wilaya = wilayas.find(({ code }) => code === value.wilaya);
        const daira = wilaya?.dairas.find(({ id }) => String(id) === value.daira);
        const commune = daira?.communes.find(({ id }) => String(id) === value.commune);
        onChange?.({
            wilaya: wilaya ? { code: wilaya.code, name: wilaya.name } : null,
            daira: daira ? { id: daira.id, name: daira.name } : null,
            commune: commune ?? null,
        });
    };

    return (
        <div className="territory-select" dir={lang === 'ar' ? 'rtl' : 'ltr'}>
            <label>
                <span>{labels.search}</span>
                <input type="search" autoComplete="off" value={search} onChange={(event) => setSearch(event.target.value)} />
            </label>
            {results.length > 0 && (
                <ul>
                    {results.map(({ wilaya, daira, commune }) => (
                        <li key={commune.id}>
                            <button
                                type="button"
                                onClick={() => {
                                    select({ wilaya: wilaya.code, daira: String(daira.id), commune: String(commune.id) });
                                    setSearch('');
                                }}
                            >
                                {commune.name[lang]} ({wilaya.code} - {wilaya.name[lang]})
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <label>
                <span>{labels.wilaya}</span>
                <select name="wilaya" value={selected.wilaya} disabled={wilayas.length === 0} onChange={(event) => select({ wilaya: event.target.value })}>
                    <option value="">{labels.choose}</option>
                    {wilayas.map(({ code, name }) => <option key={code} value={code}>{`${code} - ${name[lang]}`}</option>)}
                </select>
            </label>
            <label>
                <span>{labels.daira}</span>
                <select name="daira" value={selected.daira} disabled={dairas.length === 0} onChange={(event) => select({ wilaya: selected.wilaya, daira: event.target.value })}>
                    <option value="">{labels.choose}</option>
                    {dairas.map(({ id, name }) => <option key={id} value={id}>{name[lang]}</option>)}
                </select>
            </label>
            <label>
                <span>{labels.commune}</span>
                <select name="commune" value={selected.commune} disabled={communes.length === 0} onChange={(event) => select({ ...selected, commune: event.target.value })}>
                    <option value="">{labels.choose}</option>
                    {communes.map(({ id, name }) => <option key={id} value={id}>{name[lang]}</option>)}
                </select>
            </label>
        </div>
    );
}
