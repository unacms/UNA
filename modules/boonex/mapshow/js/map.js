/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */
function bxMembersMap(root) {
    if (!root || root.dataset.ready || !window.L || !L.tileLayer.provider)
        return;

    const config = JSON.parse(root.dataset.map);
    const map = L.map(root.querySelector('.bx-location-map-leaflet-map'), {scrollWheelZoom: false})
        .setView([config.lat, config.lng], config.zoom);
    root.dataset.ready = '1';
    L.tileLayer.provider(config.provider).addTo(map);

    const markers = L.layerGroup().addTo(map);
    function render(areas) {
        markers.clearLayers();
        let total = 0;
        for (const area of areas) {
            const count = Number(area.members);
            total += count;
            L.marker([Number(area.lat), Number(area.lng)], {alt: String(count)})
                .bindTooltip(String(count), {permanent: true}).addTo(markers);
        }
        root.querySelector('.bx-mapshow-count').textContent = String(total);
    }

    function refresh() {
        if (!root.isConnected) {
            map.remove();
            return;
        }
        if (document.hidden) {
            schedule();
            return;
        }
        $.getJSON(config.url).done(render).always(schedule);
    }

    function schedule() {
        if (config.interval > 0)
            setTimeout(refresh, config.interval * 1000);
    }

    render(config.areas);
    schedule();
}
