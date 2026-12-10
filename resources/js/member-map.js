import { markerStyle } from './member-map-values';

const ns = 'http://www.w3.org/2000/svg';
const number = new Intl.NumberFormat('id-ID');
let mapSequence = 0;
function initMap(root) {
    if (root.dataset.mapReady) return;
    root.dataset.mapReady = 'true';
    const data = JSON.parse(root.querySelector('[data-member-map-data]').textContent);
    const regions = data.regions;
    const mapWidth = data.width ?? 700, mapHeight = data.height ?? 760;
    const svg = root.querySelector('[data-map-svg]');
    const defs = svg.querySelector('defs');
    const gradientPrefix = `member-density-${++mapSequence}`;
    const canvas = root.querySelector('[data-map-canvas]');
    const select = root.querySelector('[data-map-select]');
    const shapes = root.querySelector('[data-map-shapes]');
    const markers = root.querySelector('[data-map-markers]');
    const maximum = Math.max(0, ...regions.map(region => region.count));
    const sorted = [...regions].sort((a, b) => b.count - a.count || a.name.localeCompare(b.name, 'id'));
    let selected = sorted.find(region => region.count > 0) ?? null;
    let zoom = 1, center = { x: mapWidth / 2, y: mapHeight / 2 }, drag;
    const node = (tag, attrs) => {
        const element = document.createElementNS(ns, tag);
        for (const [key, value] of Object.entries(attrs)) element.setAttribute(key, value);
        return element;
    };
    select.append(new Option('Seluruh Indonesia', ''));
    regions.forEach(region => {
        select.append(new Option(`${region.name} · ${number.format(region.count)}`, region.code));
        const path = node('path', { d: region.path, 'data-map-region': region.code, class: 'sh-map-province', 'aria-label': `${region.name}: ${number.format(region.count)} anggota` });
        const title = node('title', {}); title.textContent = `${region.name}: ${number.format(region.count)} anggota`; path.append(title); shapes.append(path);
    });
    [...sorted].reverse().filter(region => region.count > 0).forEach(region => {
        const style = markerStyle(region.count, maximum);
        const gradientId = `${gradientPrefix}-${region.code.replace(/[^a-zA-Z0-9_-]/g, '-')}`;
        const gradient = node('radialGradient', { id: gradientId });
        gradient.append(node('stop', { offset: '0%', 'stop-color': style.color, 'stop-opacity': style.opacity }));
        gradient.append(node('stop', { offset: '65%', 'stop-color': style.color, 'stop-opacity': style.opacity * 0.8 }));
        gradient.append(node('stop', { offset: '100%', 'stop-color': style.color, 'stop-opacity': '0' }));
        defs.append(gradient);
        const group = node('g', { 'data-map-region': region.code, class: 'sh-map-marker', tabindex: '0', role: 'button', 'aria-label': `${region.name}: ${number.format(region.count)} anggota, tampilkan rincian`, 'aria-pressed': 'false' });
        group.append(node('circle', { cx: region.x, cy: region.y, r: style.radius * 1.25, class: 'sh-map-halo', fill: `url(#${gradientId})` }));
        group.append(node('circle', { cx: region.x, cy: region.y, r: style.radius, class: 'sh-map-density', fill: `url(#${gradientId})` }));
        group.append(node('circle', { cx: region.x, cy: region.y, r: style.radius * 0.84, class: 'sh-map-ring', fill: 'none', stroke: '#f5b5c6', 'stroke-width': '.8', 'vector-effect': 'non-scaling-stroke' }));
        group.append(node('circle', { cx: region.x, cy: region.y, r: 2, fill: '#ffe5ed', 'fill-opacity': '.85', 'pointer-events': 'none' }));
        markers.append(group);
    });
    function view() {
        const width = mapWidth / zoom, height = mapHeight / zoom;
        center.x = Math.max(width / 2, Math.min(mapWidth - width / 2, center.x));
        center.y = Math.max(height / 2, Math.min(mapHeight - height / 2, center.y));
        svg.setAttribute('viewBox', `${center.x - width / 2} ${center.y - height / 2} ${width} ${height}`);
        canvas.classList.toggle('is-zoomed', zoom > 1);
        root.querySelector('[data-map-zoom="out"]').disabled = zoom <= 1;
        root.querySelector('[data-map-zoom="in"]').disabled = zoom >= 4;
        root.querySelector('[data-map-instruction]').textContent = zoom > 1 ? 'Geser peta untuk menjelajahi wilayah. Sentuh lingkaran untuk rincian.' : 'Sentuh lingkaran atau pilih wilayah untuk melihat jumlah anggota.';
    }
    function renderBelts(belts, total) {
        const container=root.querySelector('[data-map-belts]');
        if (!container) return;
        container.replaceChildren();
        if (!belts?.length) {
            const empty=document.createElement('p');empty.className='sh-map-belts-empty';empty.textContent='Belum ada anggota terverifikasi di wilayah ini.';container.append(empty);return;
        }
        belts.forEach(belt=>{
            const row=document.createElement('div');row.className='sh-map-belt-row';
            const heading=document.createElement('div');heading.className='sh-map-belt-label';
            const swatch=document.createElement('i');swatch.setAttribute('aria-hidden','true');swatch.style.backgroundColor=belt.color;
            const label=document.createElement('span');label.textContent=belt.label;
            const count=document.createElement('strong');count.textContent=number.format(belt.count);
            heading.append(swatch,label,count);
            const track=document.createElement('div');track.className='sh-map-belt-track';track.setAttribute('aria-hidden','true');
            const fill=document.createElement('span');fill.style.width=`${total>0?Math.min(100,belt.count/total*100):0}%`;fill.style.backgroundColor=belt.color;track.append(fill);
            row.append(heading,track);container.append(row);
        });
    }
    function choose(code, pan = false) {
        selected = regions.find(region => region.code === code) ?? null;
        renderBelts(selected ? selected.belts : data.belts,selected?.count ?? data.mapped);
        select.value = selected?.code ?? '';
        root.querySelector('[data-map-name]').textContent = selected?.name ?? 'Indonesia';
        root.querySelector('[data-map-count]').textContent = number.format(selected?.count ?? data.mapped);
        root.querySelector('[data-map-share]').textContent = selected ? selected.count > 0 && data.mapped > 0
            ? `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(selected.count / data.mapped * 100)}% dari anggota terpetakan`
            : 'Belum ada anggota terverifikasi di wilayah ini.' : `${data.active_regions} provinsi dengan anggota terverifikasi`;
        root.querySelectorAll('[data-map-region]').forEach(item => {
            const active = item.dataset.mapRegion === selected?.code;
            item.classList.toggle('is-selected', active);
            if (item.getAttribute('role') === 'button') item.setAttribute('aria-pressed', String(active));
        });
        if (pan && selected && zoom > 1) { center = { x: selected.x, y: selected.y }; view(); }
    }
    const ranking = root.querySelector('[data-map-ranking]');
    sorted.filter(region => region.count > 0).slice(0, 4).forEach((region, index) => {
        const button = document.createElement('button'); button.type = 'button';
        const rank = document.createElement('span'); rank.textContent = String(index + 1).padStart(2, '0');
        const name = document.createElement('span'); name.textContent = region.name;
        const count = document.createElement('strong'); count.textContent = number.format(region.count);
        button.append(rank, name, count); button.addEventListener('click', () => choose(region.code, true)); ranking.append(button);
    });
    if (!ranking.children.length) { const empty = document.createElement('p'); empty.textContent = 'Data wilayah akan muncul setelah anggota terverifikasi.'; ranking.append(empty); }
    select.addEventListener('change', () => choose(select.value, true));
    svg.addEventListener('click', event => {
        if (drag?.moved) { drag = null; return; }
        const code = event.target.closest('[data-map-region]')?.dataset.mapRegion ?? drag?.region;
        if (code) choose(code);
        drag = null;
    });
    svg.addEventListener('keydown', event => {
        if (!['Enter', ' '].includes(event.key)) return;
        const region = event.target.closest('[data-map-region]');
        if (region) { event.preventDefault(); choose(region.dataset.mapRegion); }
    });
    root.querySelectorAll('[data-map-zoom]').forEach(button => button.addEventListener('click', () => {
        const action = button.dataset.mapZoom;
        zoom = action === 'reset' ? 1 : Math.max(1, Math.min(4, zoom * (action === 'in' ? 1.6 : 1 / 1.6)));
        if (action === 'in' && selected) center = { x: selected.x, y: selected.y };
        view();
    }));
    svg.addEventListener('pointerdown', event => {
        if (zoom <= 1 || event.button !== 0) return;
        drag = { x: event.clientX, y: event.clientY, center: { ...center }, moved: false, region: event.target.closest('[data-map-region]')?.dataset.mapRegion };
        svg.setPointerCapture(event.pointerId);
    });
    svg.addEventListener('pointermove', event => {
        if (!drag || !svg.hasPointerCapture(event.pointerId)) return;
        const scale = Math.min(svg.clientWidth / (mapWidth / zoom), svg.clientHeight / (mapHeight / zoom));
        const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
        drag.moved ||= Math.abs(dx) + Math.abs(dy) > 6;
        center = { x: drag.center.x - dx / scale, y: drag.center.y - dy / scale }; view();
    });
    svg.addEventListener('pointerup', event => { if (svg.hasPointerCapture(event.pointerId)) svg.releasePointerCapture(event.pointerId); });
    svg.addEventListener('pointercancel', () => { drag = null; });
    choose(selected?.code ?? ''); view();
}
function init() { document.querySelectorAll('[data-member-map]').forEach(initMap); }
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
