/**
 * x-roll="ekspresi" data-values='{"IDR":"Rp 1.250.000","USD":"$ 70"}'
 * Saat nilai ekspresi berganti, tiap angka bergeser ke atas satu per satu sampai angka barunya.
 */
const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const digit = (c) => c >= '0' && c <= '9';

/** Urutan karakter yang dilewati: 7 -> 2 menjadi 7 8 9 0 1 2. */
function path(from, to) {
    if (from === to) return [to];
    if (!digit(to)) return [from && !digit(from) ? from : ' ', to];
    const list = [from && digit(from) ? from : ' '];
    let n = digit(list[0]) ? Number(list[0]) : 0;
    if (list[0] === ' ') list.push('0');
    while (String(n) !== to) { n = (n + 1) % 10; list.push(String(n)); }
    return list;
}

function roll(el, from, to) {
    const style = getComputedStyle(el);
    const size = parseFloat(style.fontSize);
    const line = parseFloat(style.lineHeight) || size * 1.2;
    const cell = Math.max(line, size * 1.3); // ruang untuk ekor huruf seperti "p" pada Rp
    const box = document.createElement('span');
    box.className = 'asic-roll';
    box.setAttribute('aria-hidden', 'true');
    const moves = [...to].map((char, i) => {
        const steps = path(from[from.length - to.length + i], char);
        const slot = document.createElement('span');
        slot.className = 'asic-roll__slot';
        slot.style.cssText = `height:${cell}px;margin-block:${(line - cell) / 2}px`;
        const strip = document.createElement('span');
        steps.forEach((c) => { const i = document.createElement('i'); i.textContent = c; i.style.cssText = `height:${cell}px;line-height:${cell}px`; strip.append(i); });
        slot.append(strip);
        box.append(slot);
        return [strip, steps.length - 1, i];
    });
    const label = document.createElement('span');
    label.className = 'sr-only';
    label.textContent = to;
    el.replaceChildren(label, box);
    // Lebar slot mengikuti karakter akhirnya, supaya koma dan titik tidak meninggalkan celah.
    const widths = moves.map(([strip]) => strip.lastElementChild.getBoundingClientRect().width);
    moves.forEach(([strip], i) => { strip.parentElement.style.width = `${widths[i]}px`; });
    return moves.filter(([, n]) => n).map(([strip, n, i]) => strip.animate(
        [{ transform: 'none' }, { transform: `translateY(${-n * cell}px)` }],
        { duration: 420 + n * 30, delay: i * 40, easing: 'cubic-bezier(.25, .75, .2, 1)', fill: 'both' },
    ));
}

export function registerRoll(Alpine) {
    Alpine.directive('roll', (el, { expression }, { effect, evaluateLater }) => {
        const values = JSON.parse(el.dataset.values);
        const read = evaluateLater(expression);
        let shown = null;
        let running = 0;
        effect(() => read((key) => {
            const next = values[key];
            if (next === undefined || next === shown) return;
            const before = shown;
            shown = next;
            const run = ++running;
            // Tanpa animasi: tampilan awal, bagian yang sedang tersembunyi, atau pengguna meminta gerak dikurangi.
            if (before === null || still() || !el.offsetParent) { el.textContent = next; return; }
            Promise.allSettled(roll(el, before, next).map((a) => a.finished)).then(() => { if (run === running) el.textContent = next; });
        }));
    });
}
