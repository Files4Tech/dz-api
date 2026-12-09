// Preview of the GeoJSON map of the wilayas (Tools page). The map is drawn in SVG,
// without a library: an equirectangular projection is enough for one country.
(() => {
    const SVG = 'http://www.w3.org/2000/svg';

    const draw = async (figure) => {
        const canvas = figure.querySelector('.tool-map-canvas');
        const label = figure.querySelector('.tool-map-label');
        const locale = figure.dataset.locale;
        const response = await fetch(figure.dataset.url);
        if (!response.ok) {
            return;
        }
        const map = await response.json();

        // Polygons as lists of rings, and rings as lists of [longitude, latitude].
        const polygonsOf = (geometry) => ('Polygon' === geometry.type ? [geometry.coordinates] : geometry.coordinates);

        let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
        for (const feature of map.features) {
            for (const polygon of polygonsOf(feature.geometry)) {
                for (const [x, y] of polygon[0]) {
                    minX = Math.min(minX, x);
                    maxX = Math.max(maxX, x);
                    minY = Math.min(minY, y);
                    maxY = Math.max(maxY, y);
                }
            }
        }

        // One degree of longitude is shorter than one degree of latitude, by cos(latitude).
        const ratio = Math.cos(((minY + maxY) / 2) * Math.PI / 180);
        const width = 1000;
        const scale = width / ((maxX - minX) * ratio);
        const height = Math.ceil((maxY - minY) * scale);
        const point = ([x, y]) => `${((x - minX) * ratio * scale).toFixed(1)},${((maxY - y) * scale).toFixed(1)}`;

        const svg = document.createElementNS(SVG, 'svg');
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);

        for (const feature of map.features) {
            const name = `${feature.properties.code} · ${feature.properties.name[locale] ?? feature.properties.name.fr}`;
            const path = document.createElementNS(SVG, 'path');
            path.setAttribute('d', polygonsOf(feature.geometry)
                .map((polygon) => polygon.map((ring) => `M${ring.map(point).join('L')}Z`).join(''))
                .join(''));
            path.setAttribute('tabindex', '0');
            path.setAttribute('aria-label', name);
            const title = document.createElementNS(SVG, 'title');
            title.textContent = name;
            path.append(title);

            const show = () => {
                label.textContent = name;
            };
            path.addEventListener('mouseenter', show);
            path.addEventListener('focus', show);
            svg.append(path);
        }

        canvas.replaceChildren(svg);
    };

    document.querySelectorAll('[data-wilaya-map]').forEach((figure) => {
        draw(figure).catch(() => {});
    });
})();
