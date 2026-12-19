import { select } from 'd3-selection';
import { hierarchy, tree } from 'd3-hierarchy';
import { zoom, zoomIdentity } from 'd3-zoom';

// Cây gia phả: dựng SVG từ /tree/data (chiều hậu duệ), tải thêm nhánh khi bấm "+".
// Kích thước thẻ: đầy đủ (tên, danh hiệu, năm, vợ/chồng) hoặc gọn (chữ dọc cho đời đông người).
let extraH = 0; // chiều cao thêm khi có nhiều vợ/chồng
const FULL = { w: 196, h: 100, gx: 24, gy: 64 };
const COMPACT = { w: 66, h: 112, gx: 10, gy: 48 };

export function initTree(root) {
    const svg = select(root.querySelector('[data-tree-svg]'));
    const stage = root.querySelector('[data-tree-stage]');
    const loading = root.querySelector('[data-tree-loading]');
    const panel = root.querySelector('[data-tree-panel]');
    const searchInput = root.querySelector('[data-tree-search]');
    const results = root.querySelector('[data-tree-results]');
    // Nền thẻ: tấm bảng trắng ngà, đổ bóng nhẹ (như bảng vàng trên phả đồ giấy).
    const defs = svg.append('defs');
    const grad = defs.append('linearGradient').attr('id', 'plaque').attr('x1', 0).attr('y1', 0).attr('x2', 0).attr('y2', 1);
    grad.append('stop').attr('offset', '0%').attr('stop-color', '#fffdf6');
    grad.append('stop').attr('offset', '100%').attr('stop-color', '#f1e8d2');
    const g = svg.append('g');
    const bandLayer = g.append('g');
    const linkLayer = g.append('g');
    const nodeLayer = g.append('g');
    const home = root.dataset.root;

    let data = null;
    let selected = null;
    let hasFitted = false;
    let compact = false;
    const dim = () => (compact ? COMPACT : { ...FULL, h: FULL.h + extraH });

    const zoomer = zoom().scaleExtent([0.15, 2]).on('zoom', (e) => g.attr('transform', e.transform));
    svg.call(zoomer).on('dblclick.zoom', null);

    async function fetchTree(rootId, depth) {
        const res = await fetch(`${root.dataset.dataUrl}?root=${encodeURIComponent(rootId)}&depth=${depth}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('load');
        return (await res.json()).root;
    }

    async function load(rootId) {
        loading.hidden = false;
        try {
            data = await fetchTree(rootId, 3);
            selected = null;
            hidePanel();
            hasFitted = false;
            render();
        } catch {
            loading.textContent = 'Không tải được cây. Hãy thử lại.';
            return;
        }
        loading.hidden = true;
    }

    function cardPath(w, h) {
        // Bài vị: đỉnh vòm nhẹ, chân bo tròn.
        const r = 14;
        return `M0,${r}Q0,0 ${r},0H${w - r}Q${w},0 ${w},${r}V${h - 8}Q${w},${h} ${w - 8},${h}H8Q0,${h} 0,${h - 8}Z`;
    }

    function linkPath(d) {
        const { h, gy } = dim();
        const x1 = d.source.x, y1 = d.source.y + h;
        const x2 = d.target.x, y2 = d.target.y;
        const my = y2 - gy / 2;
        if (Math.abs(x1 - x2) < 1) return `M${x1},${y1}V${y2}`;
        const r = Math.min(12, Math.abs(x2 - x1) / 2);
        const s = x2 > x1 ? 1 : -1;
        return `M${x1},${y1}V${my - r}Q${x1},${my} ${x1 + s * r},${my}H${x2 - s * r}Q${x2},${my} ${x2},${my + r}V${y2}`;
    }

    function renderBands(h) {
        // Dải ngang theo đời; số La Mã bên phải nối bằng đường chấm (như phả đồ giấy).
        const { w, h: ch } = dim();
        const rows = new Map();
        h.descendants().forEach((d) => {
            const r = rows.get(d.depth) || { y: d.y, gen: d.data.generation, min: d.x, max: d.x };
            r.min = Math.min(r.min, d.x);
            r.max = Math.max(r.max, d.x);
            r.gen = r.gen || d.data.generation;
            rows.set(d.depth, r);
        });
        const list = [...rows.entries()].map(([depth, r]) => ({ depth, ...r }));
        const minX = Math.min(...list.map((r) => r.min)) - w / 2 - 40;
        const maxX = Math.max(...list.map((r) => r.max)) + w / 2 + 110;

        const bands = bandLayer.selectAll('g.nh-band').data(list, (r) => r.depth);
        bands.exit().remove();
        const be = bands.enter().append('g').attr('class', 'nh-band');
        be.append('rect');
        be.append('line').attr('class', 'leader');
        be.append('text').attr('class', 'band-label');
        const all = be.merge(bands);
        all.select('rect').attr('x', minX).attr('width', maxX - minX).attr('y', (r) => r.y - 18).attr('height', ch + 36)
            .attr('class', (r) => (r.depth % 2 ? 'odd' : 'even'));
        all.select('line').attr('x1', (r) => r.max + w / 2 + 10).attr('x2', maxX - 58).attr('y1', (r) => r.y + ch / 2).attr('y2', (r) => r.y + ch / 2);
        all.select('text').attr('x', maxX - 14).attr('y', (r) => r.y + ch / 2 + 7)
            .text((r) => toRoman(r.gen || r.depth + 1));
    }

    function walk(n) {
        return [n, ...(n.children || []).flatMap(walk)];
    }

    function toRoman(n) {
        const map = [[90, 'XC'], [50, 'L'], [40, 'XL'], [10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']];
        let out = '';
        for (const [v, s] of map) while (n >= v) { out += s; n -= v; }
        return out;
    }

    function render() {
        extraH = compact ? 0 : Math.max(0, ...walk(data).map((n) => Math.min(n.spouses.length, 3) - 1)) * 15;
        const { w, h: ch, gx, gy } = dim();
        const hier = hierarchy(data, (d) => (d.collapsed ? null : d.children));
        tree().nodeSize([w + gx, ch + gy])(hier);
        renderBands(hier);

        const links = linkLayer.selectAll('path').data(hier.links(), (d) => d.target.data.id + d.source.data.id);
        links.exit().remove();
        links.enter().append('path').merge(links)
            .attr('class', (d) => 'nh-link' + (d.target.data.relation && d.target.data.relation !== 'biological' ? ' nonbio' : ''))
            .attr('d', linkPath);

        const nodes = nodeLayer.selectAll('g.nh-node').data(hier.descendants(), (d) => d.data.id + ':' + d.depth);
        nodes.exit().remove();
        const enter = nodes.enter().append('g').attr('class', 'nh-node');
        enter.append('title');
        enter.append('path').attr('class', 'box');
        enter.append('path').attr('class', 'inner').attr('transform', 'translate(5,5)');
        enter.append('circle').attr('class', 'seal').attr('cx', 15).attr('cy', 15).attr('r', 5);
        enter.append('text').attr('class', 'ttl').attr('x', w / 2).attr('y', 24);
        enter.append('text').attr('class', 'name').attr('x', w / 2);
        enter.append('line').attr('class', 'rule');
        enter.append('text').attr('class', 'sub years').attr('x', w / 2);
        enter.append('text').attr('class', 'sub spouse').attr('x', w / 2);
        const toggle = enter.append('g').attr('class', 'toggle').attr('transform', `translate(${w / 2},${ch + 2})`);
        toggle.append('circle').attr('r', 11);
        toggle.append('text').attr('y', 5);

        const all = enter.merge(nodes)
            .attr('transform', (d) => `translate(${d.x - w / 2},${d.y})`)
            .attr('class', (d) => `nh-node ${d.data.gender || 'unknown'}${d.data.deceased ? ' deceased' : ''}${selected === d.data ? ' selected' : ''}${compact ? ' compact' : ''}`)
            .style('cursor', 'pointer')
            .on('click', (e, d) => {
                if (e.target.closest('.toggle')) return;
                selectNode(d.data);
            });

        all.select('.box').attr('d', cardPath(w, ch));
        all.select('.inner').attr('d', cardPath(w - 10, ch - 10));
        all.select('.toggle').attr('transform', `translate(${w / 2},${ch + 2})`);

        all.select('title').text((d) => `${d.data.title ? d.data.title + ' – ' : ''}${d.data.name}${d.data.deceased ? ' (đã mất)' : ''}`);

        if (compact) {
            // Chữ dọc: mỗi từ của tên một dòng, như hàng đời đông người trên phả đồ giấy.
            all.select('.ttl').text('');
            all.select('.rule').attr('x1', w / 2 - 10).attr('x2', w / 2 + 10).attr('y1', 22).attr('y2', 22);
            all.select('.years').text('').selectAll('*').remove();
            all.select('.spouse').text('');
            all.select('.name').text('').attr('y', 40).each(function (d) {
                const words = d.data.name.trim().split(/\s+/);
                const shown = words.length > 6 ? [...words.slice(0, 5), '…'] : words;
                const el = select(this);
                el.selectAll('tspan').remove();
                shown.forEach((word, i) => el.append('tspan').attr('x', w / 2).attr('dy', i ? 15 : 0).text(word));
            });
        } else {
            const hasTitle = (d) => !!d.data.title;
            const off = (d) => (hasTitle(d) ? 0 : -9);
            all.select('.ttl').text((d) => clip(d.data.title || '', 26));
            all.select('.name').selectAll('tspan').remove();
            all.select('.name').attr('y', (d) => 46 + off(d)).text((d) => clip(d.data.name, 20));
            all.select('.rule').attr('x1', w / 2 - 28).attr('x2', w / 2 + 28).attr('y1', (d) => 56 + off(d)).attr('y2', (d) => 56 + off(d));
            all.select('.years').attr('y', (d) => 73 + off(d)).text((d) => (d.data.deceased ? '† ' + (d.data.years || '—') : (d.data.years ? 's. ' + d.data.years : '—')));
            all.select('.spouse').text('').each(function (d) {
                const s = d.data.spouses.slice(0, 3);
                const el = select(this);
                el.selectAll('tspan').remove();
                s.forEach((p, i) => el.append('tspan').attr('x', w / 2).attr('y', 90 + off(d) + i * 15)
                    .text(`⚭ ${p.deceased ? '† ' : ''}${clip(p.name, p.years ? 13 : 22)}${p.years ? ` (${p.deceased ? '' : 's. '}${p.years})` : ''}`));
                if (d.data.spouses.length > 3) el.append('tspan').attr('x', w / 2).attr('y', 90 + off(d) + 45).text(`+${d.data.spouses.length - 3} người nữa`);
            });
        }

        all.select('.toggle')
            .style('display', (d) => (d.data.children.length || d.data.has_more ? null : 'none'))
            .on('click', async (e, d) => {
                e.stopPropagation();
                await toggleNode(d.data);
            })
            .select('text').text((d) => (d.data.collapsed || (d.data.has_more && !d.data.children.length) ? '+' : '–'));

        if (!hasFitted) {
            hasFitted = true;
            fit();
        }
    }

    async function toggleNode(d) {
        if (d.has_more && !d.children.length) {
            loading.hidden = false;
            try {
                const sub = await fetchTree(d.id, 2);
                d.children = sub.children;
                d.spouses = sub.spouses;
                d.has_more = sub.has_more;
                d.collapsed = false;
            } catch { /* giữ nguyên */ }
            loading.hidden = true;
        } else {
            d.collapsed = !d.collapsed;
        }
        render();
    }

    function fit() {
        const box = g.node().getBBox();
        const w = stage.clientWidth, h = stage.clientHeight;
        if (!box.width || !w) return;
        // Màn nhỏ: không thu nhỏ quá mức (chữ phải đọc được); khi cây rộng hơn khung thì căn giữa ở thủy tổ/gốc.
        const minK = w < 600 ? 0.62 : 0.3;
        const fitK = Math.min(1, (w - 24) / box.width, (h - 24) / box.height);
        const k = Math.max(minK, fitK);
        const cx = fitK >= minK ? box.x + box.width / 2 : 0;
        const t = zoomIdentity.translate(w / 2 - cx * k, 12 - box.y * k).scale(k);
        svg.transition().duration(250).call(zoomer.transform, t);
    }

    function selectNode(d) {
        selected = d;
        render();
        const base = root.dataset.memberUrl;
        const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const spouses = d.spouses.map((s) => `<li><a href="${base}/${s.id}">${esc(s.name)}</a>${s.years ? ` <small class="text-secondary">(${esc(s.years)})</small>` : ''}${s.ended ? ` <small class="text-secondary">· ${esc(s.ended)}</small>` : ''}</li>`).join('');
        panel.innerHTML = `
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>${d.title ? `<div class="small" style="color:var(--nh-burgundy)">${esc(d.title)}</div>` : ''}<strong>${esc(d.name)}</strong><div class="small text-secondary">${d.deceased ? '† ' : ''}${esc(d.years || '—')}${d.generation ? ` · Đời ${d.generation}` : ''}${d.in_law ? ' · Con dâu/rể' : ''}</div></div>
                <button type="button" class="btn-close" aria-label="Đóng" data-close></button>
            </div>
            ${spouses ? `<div class="small mt-2">Vợ/chồng:</div><ul class="small mb-2 ps-3">${spouses}</ul>` : ''}
            <div class="d-flex gap-2 flex-wrap mt-2">
                <a class="btn btn-sm btn-primary" href="${base}/${d.id}">Mở hồ sơ</a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-reroot>Xem cây từ người này</button>
            </div>`;
        panel.hidden = false;
        panel.querySelector('[data-close]').onclick = () => { selected = null; hidePanel(); render(); };
        panel.querySelector('[data-reroot]').onclick = () => load(d.id);
    }

    function hidePanel() { panel.hidden = true; }

    function clip(text, n) { return text.length > n ? text.slice(0, n - 1) + '…' : text; }

    root.querySelectorAll('[data-tree-zoom]').forEach((btn) => btn.addEventListener('click', () => {
        const a = btn.dataset.treeZoom;
        if (a === 'fit') fit();
        else svg.transition().duration(150).call(zoomer.scaleBy, a === 'in' ? 1.4 : 1 / 1.4);
    }));
    // In: nạp tối đa 8 đời rồi in; khi in, SVG hiển thị trọn khung (viewBox) thay vì theo vị trí kéo/thu phóng.
    let savedTransform = null;
    window.addEventListener('beforeprint', () => {
        if (!data) return;
        const box = g.node().getBBox();
        savedTransform = g.attr('transform');
        g.attr('transform', null);
        svg.attr('viewBox', `${box.x - 16} ${box.y - 16} ${box.width + 32} ${box.height + 32}`);
    });
    window.addEventListener('afterprint', () => {
        svg.attr('viewBox', null);
        if (savedTransform !== null) g.attr('transform', savedTransform);
        savedTransform = null;
    });
    root.querySelector('[data-tree-print]').addEventListener('click', async () => {
        loading.hidden = false;
        try {
            data = await fetchTree(data.id, 8);
            selected = null;
            hidePanel();
            hasFitted = false;
            render();
        } catch { /* in phần đang có */ }
        loading.hidden = true;
        requestAnimationFrame(() => setTimeout(() => window.print(), 150));
    });
    const compactBtn = root.querySelector('[data-tree-compact]');
    compactBtn.addEventListener('click', () => {
        compact = !compact;
        compactBtn.setAttribute('aria-pressed', compact ? 'true' : 'false');
        compactBtn.classList.toggle('active', compact);
        nodeLayer.selectAll('*').remove();
        hasFitted = false;
        if (data) render();
    });
    const maskLiving = root.querySelector('[data-tree-mask-living]');
    window.addEventListener('beforeprint', () => root.classList.toggle('mask-living', !!maskLiving?.checked));
    window.addEventListener('afterprint', () => root.classList.remove('mask-living'));
    root.querySelector('[data-tree-home]').addEventListener('click', () => load(home));

    // Tìm kiếm không dấu → xem cây từ người đó.
    let timer;
    root.querySelector('[data-tree-search-go]')?.addEventListener('click', () => {
        searchInput.focus();
        searchInput.dispatchEvent(new Event('input'));
    });
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        const q = searchInput.value.trim();
        if (q.length < 2) { results.hidden = true; return; }
        timer = setTimeout(async () => {
            const res = await fetch(`${root.dataset.searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            const list = res.ok ? await res.json() : [];
            results.replaceChildren();
            if (!list.length) {
                const empty = document.createElement('div');
                empty.className = 'list-group-item text-secondary';
                empty.textContent = 'Không thấy ai.';
                results.append(empty);
            }
            list.forEach((p) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'list-group-item list-group-item-action py-3';
                b.textContent = p.name;
                const sub = document.createElement('small');
                sub.className = 'text-secondary d-block';
                sub.textContent = [p.gender, p.generation ? `Đời ${p.generation}` : null, p.birth !== '—' ? p.birth : null].filter(Boolean).join(' · ');
                b.append(sub);
                b.addEventListener('click', () => { results.hidden = true; searchInput.value = ''; load(p.uuid); });
                results.append(b);
            });
            results.hidden = false;
        }, 250);
    });
    document.addEventListener('click', (e) => { if (!root.querySelector('.nh-tree__bar').contains(e.target)) results.hidden = true; });

    window.addEventListener('resize', () => { if (data) fit(); });
    load(home);
}
