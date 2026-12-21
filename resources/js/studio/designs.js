/** Desain siap pakai: isi yang sama (dari desain bawaan server), susunan dan warnanya berbeda. */
const clone = (v) => JSON.parse(JSON.stringify(v));

export function designs(original, names) {
    const make = (key, change, extra = {}) => {
        const layout = { ...clone(original), ...extra };
        layout.elements.forEach((e) => Object.assign(e, change[e.id] || {}, e.type === 'text' ? change.all || {} : {}, change[e.id] || {}));
        return { key, name: names[key], layout };
    };
    const shape = (id, x, y, w, h, color, kind = 'rect') => ({ id, type: 'shape', shape: kind, label: '', x, y, w, h, color, opacity: 1, visible: true });
    const behind = (design, shapes) => { design.layout.elements.unshift(...shapes); return design; };

    const classic = make('classic', {});

    const left = { x: 74, w: 200, align: 'left' };
    const modern = behind(make('modern', {
        all: { color: '#17261D' },
        logo: { x: 11, y: 16, w: 34, h: 30 }, conference: { ...left, y: 24, size: 12, color: '#0A4527' }, title: { ...left, y: 32, size: 44, spacing: 1, color: '#0A4527' },
        awarded: { ...left, y: 58, size: 14 }, name: { ...left, y: 66, size: 32, color: '#0A4527' }, role: { ...left, y: 83, size: 15 }, paper: { ...left, y: 92, size: 14 },
        event: { ...left, y: 110, size: 15 }, theme: { ...left, y: 118, size: 12 }, place: { ...left, y: 126, size: 13 },
        stamp: { x: 72, y: 143, w: 30, h: 30 }, signature: { x: 92, y: 145, w: 46, h: 24 }, signer: { ...left, y: 173, size: 13 }, 'signer-title': { ...left, y: 179, size: 12 },
        number: { x: 174, y: 192, w: 110, align: 'right', size: 10 },
    }, { frame: { style: 'none', color: '#0A4527', inset: 8 } }), [shape('band', 0, 0, 56, 210, '#0A4527'), shape('band-gold', 56, 0, 2.4, 210, '#E9B41A')]);

    const elegant = behind(make('elegant', {
        all: { color: '#3B2F14' },
        conference: { size: 12, font: 'times', bold: false, spacing: 0.4, color: '#7A5D00' }, title: { size: 42, font: 'times', bold: false, spacing: 3, color: '#3B2F14' },
        awarded: { font: 'times', italic: true, size: 14 }, name: { font: 'times', italic: true, bold: true, size: 34, color: '#7A5D00', y: 80 }, role: { font: 'times', y: 97 }, paper: { font: 'times' },
        event: { font: 'times', color: '#3B2F14' }, theme: { font: 'times' }, place: { font: 'times' }, signer: { font: 'times' }, 'signer-title': { font: 'times' }, number: { font: 'times', color: '#7A6A45' },
    }, { paper: '#FBF6E9', frame: { style: 'double', color: '#C79A2B', inset: 10 } }), []);

    const fresh = behind(make('fresh', {
        logo: { x: 16, y: 12, w: 30, h: 26 }, conference: { x: 52, y: 20, w: 200, align: 'left', size: 14, color: '#FFFFFF' }, title: { y: 58, size: 40, color: '#0A4527' }, awarded: { y: 78 }, name: { y: 86, size: 31, color: '#17261D' },
        role: { y: 101 }, paper: { y: 109 }, event: { y: 121 }, theme: { y: 129 }, place: { y: 137 }, stamp: { x: 110, y: 148, w: 28, h: 28 }, signature: { x: 125.5, y: 150, w: 46, h: 22 }, signer: { y: 173 }, 'signer-title': { y: 179 },
        number: { x: 93.5, y: 197, w: 110, align: 'center', color: '#FFFFFF' },
    }, { frame: { style: 'none', color: '#0A4527', inset: 8 } }), [shape('top', 0, 0, 297, 48, '#0A4527'), shape('top-gold', 0, 48, 297, 1.6, '#E9B41A'), shape('bottom', 0, 194, 297, 16, '#0A4527')]);

    const simple = behind(make('simple', {
        logo: { y: 18, w: 30, h: 26, x: 133.5 }, conference: { size: 12, bold: false, color: '#4A584F' }, title: { size: 34, spacing: 5, bold: false, y: 56 }, awarded: { size: 13 }, name: { size: 32 }, event: { bold: false },
    }, { frame: { style: 'none', color: '#0A4527', inset: 8 } }), [shape('rule', 118.5, 94.5, 60, 0.6, '#E9B41A')]);

    return [classic, modern, fresh, elegant, simple];
}
