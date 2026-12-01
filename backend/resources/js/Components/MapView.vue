<script setup>
// OpenStreetMap via Leaflet (dark tiles). Emits "pick" when clicking the map in picker mode.
import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
import L from 'leaflet';
const props = defineProps({ markers: { type: Array, default: () => [] }, picker: Boolean, center: Array, zoom: { type: Number, default: 11 }, circles: { type: Array, default: () => [] } });
const emit = defineEmits(['pick', 'open']);
const el = ref(null);
let map, layer, pickMarker;
const icon = (color = '#ffb547', label = '') => L.divIcon({ className: '', iconSize: [30, 30], iconAnchor: [15, 30],
    html: `<div style="position:relative;width:30px;height:30px"><div style="position:absolute;inset:0;background:${color};border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 0 18px ${color};border:2px solid #07070c"></div><span style="position:absolute;inset:0;display:grid;place-items:center;font:700 11px Vazirmatn;color:#07070c">${label}</span></div>` });
const draw = () => {
    layer.clearLayers();
    props.circles.forEach((c) => L.circle([c.lat, c.lng], { radius: c.radius, color: c.color || '#ffb547', weight: 1, fillOpacity: 0.08 }).addTo(layer));
    props.markers.filter((m) => m.lat && m.lng).forEach((m) => {
        const mk = L.marker([m.lat, m.lng], { icon: icon(m.color, m.label || '') }).addTo(layer);
        if (m.popup) mk.bindPopup(m.popup);
        mk.on('click', () => emit('open', m));
    });
};
onMounted(() => {
    const first = props.markers.find((m) => m.lat);
    map = L.map(el.value, { zoomControl: true, attributionControl: true }).setView(props.center || (first ? [first.lat, first.lng] : [35.6997, 51.338]), props.zoom);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { maxZoom: 19, attribution: '© OpenStreetMap © CARTO' }).addTo(map);
    layer = L.layerGroup().addTo(map);
    draw();
    const pts = props.markers.filter((m) => m.lat).map((m) => [m.lat, m.lng]);
    if (pts.length > 1) map.fitBounds(pts, { padding: [40, 40] });
    if (props.picker) map.on('click', (e) => {
        pickMarker ? pickMarker.setLatLng(e.latlng) : (pickMarker = L.marker(e.latlng, { icon: icon('#3fd5ff') }).addTo(map));
        emit('pick', { lat: +e.latlng.lat.toFixed(7), lng: +e.latlng.lng.toFixed(7) });
    });
});
watch(() => [props.markers, props.circles], draw, { deep: true });
onBeforeUnmount(() => map?.remove());
defineExpose({ flyTo: (lat, lng) => map?.flyTo([lat, lng], 15) });
</script>
<template><div ref="el" class="h-full min-h-64 w-full"></div></template>
