/**
 * Group nearby pins at the current zoom. Each pin opens links even at identical coordinates.
 */
function bxInitContentMap(element) {
    if (!element || element._leaflet_id || !window.L)
        return;

    const points = JSON.parse(element.dataset.points);
    const map = L.map(element, {scrollWheelZoom: false});
    const tiles = L.tileLayer.provider(element.dataset.provider).addTo(map);
    const markers = L.layerGroup().addTo(map);
    // Use the site's button size for both the hit area and the clustering distance.
    const className = 'bx-content-map-pin bx-btn bx-btn-primary bx-btn-capsule bx-btn-icon';
    const sample = document.createElement('div');
    sample.className = className;
    element.appendChild(sample);
    const size = sample.offsetHeight;
    sample.remove();

    function drawMarkers() {
        markers.clearLayers();
        const groups = [];
        for (const point of points) {
            const position = map.project(point);
            let group = groups.find(item => item.position.distanceTo(position) < size);
            if (!group) {
                group = {position, points: []};
                groups.push(group);
            }
            group.points.push(point);
        }

        for (const group of groups) {
            const list = document.createElement('ul');
            for (const point of group.points) {
                const link = document.createElement('a');
                link.href = point.url;
                link.className = 'bx-def-padding-thd';
                link.textContent = point.title;
                list.appendChild(document.createElement('li')).appendChild(link);
            }

            const count = group.points.length;
            const marker = L.marker(group.points[0], {
                icon: L.divIcon({className, iconSize: [size, size], popupAnchor: [0, -size / 2], html: String(count)})
            }).addTo(markers);
            const pin = marker.getElement();
            pin.setAttribute('aria-label', group.points.map(point => point.title).join(', '));
            pin.addEventListener('keydown', event => {
                if (event.key === ' ') {
                    event.preventDefault();
                    event.stopPropagation();
                    marker.openPopup();
                }
            });
            marker.bindPopup(list);
            list.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    marker.closePopup();
                    pin.focus({preventScroll: true});
                }
            });
            marker.on('popupopen', () => list.querySelector('a').focus({preventScroll: true}));
        }
    }

    map.fitBounds(L.latLngBounds(points), {
        maxZoom: Number(element.dataset.zoom) || tiles.options.maxZoom,
        padding: [size, size]
    });
    map.on('zoomend', drawMarkers);
    drawMarkers();
}
