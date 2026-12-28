/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2026 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

'use strict';

/**
 * Diagrams helper
 *
 * This file contains the functions used by the diagrams test: the measure of a screen inside
 * the browser, the structure of the screen without coordinates and the minimalist svg used by
 * the documentation, the measure only uses generic html (labels, fields, buttons, tables and
 * lists) and the data-icon attribute of the icons, to keep the diagrams independent of the
 * render used to measure the screen
 *
 * The diagram contains two layers: the visible screen drawn faded in the back, and the zone
 * explained by the documentation (or the open dialog) drawn in the front at its position and
 * with all its contents, including the contents hidden by the scroll
 */

/**
 * Measure code
 *
 * This string contains the code executed inside the browser, it is a string instead of a
 * function because istanbul injects code in the functions and the injected code fails in the
 * browser, the code receives the category of the contents (list or detail) and returns the
 * boxes of the visible screen and the boxes of the zone used by the category, or of the open
 * dialog if it exists, all the coordinates are relative to the window
 */
const measure = `(category => {
    const dialogs = [...document.querySelectorAll('dialog[open]')];
    const dialog = dialogs.length ? dialogs[dialogs.length - 1] : null;
    const focus = dialog || saltos.render.zone(category) || saltos.render.zone('main');
    focus.scrollTop = 0;
    const pua = new RegExp('[' + String.fromCharCode(0xe000) + '-' + String.fromCharCode(0xf8ff) + ']', 'g');
    const text = el => (el.innerText || el.textContent || '').replace(pua, '').replace(/\\s+/g, ' ').trim();
    const rect = el => {
        const r = el.getBoundingClientRect();
        return {
            x: Math.round(r.left),
            y: Math.round(r.top),
            w: Math.round(r.width),
            h: Math.round(r.height),
        };
    };
    // This function returns the boxes of the elements of the root, the screen mode only uses the
    // visible part of the window and skips the elements of the focus
    const collect = (root, screen) => {
        const out = [];
        const cuts = [];
        const box = el => {
            if (!root.contains(el) || !el.checkVisibility({visibilityProperty: true})) {
                return null;
            }
            if (screen && focus.contains(el)) {
                return null;
            }
            const r = rect(el);
            if (r.w < 2 || r.h < 2) {
                return null;
            }
            if (screen && (r.y >= window.innerHeight || r.y + r.h <= 0 || r.x >= window.innerWidth)) {
                return null;
            }
            return r;
        };
        const add = (type, el, extra = {}) => {
            const r = box(el);
            if (r) {
                out.push({el, type, ...r, ...extra});
            }
            return r;
        };
        const done = new Set();
        const inside = el => [...done].some(d => d.contains(el));
        // The tables and the lists of the focus keep the rows visible in the window, the other
        // rows are removed, as the data that is only visible using the scroll
        const limit = items => {
            const index = items.findIndex(item => item.y + item.h > window.innerHeight);
            const count = Math.max(1, index < 0 ? items.length : index);
            if (!screen && items.length > count) {
                const last = items[count - 1];
                const end = items[items.length - 1];
                cuts.push({at: last.y + last.h, size: end.y + end.h - last.y - last.h});
                return items.slice(0, count);
            }
            return items;
        };
        if (screen) {
            root.querySelectorAll('header, nav').forEach(el => {
                if (!focus.contains(el) && !el.contains(focus)) {
                    add('bar', el);
                }
            });
            root.querySelectorAll('#one, #two, #three').forEach(el => add('zone', el));
        }
        root.querySelectorAll('table').forEach(el => {
            const heads = [...el.querySelectorAll('thead th, thead td')].map(th => {
                const r = box(th);
                return r ? {...r, text: text(th)} : null;
            }).filter(item => item);
            const items = limit([...el.querySelectorAll('tbody tr')].map(tr => box(tr)).filter(item => item));
            const sheet = el.closest('.jss_container, .jexcel_container, .jss, .jexcel') !== null;
            // Keep every column in the structure, but draw only the viewport of the spreadsheet.
            const r = box(el);
            if (r && sheet) {
                for (let item = el.parentElement; item && item !== root; item = item.parentElement) {
                    if (item.scrollWidth > item.clientWidth &&
                        getComputedStyle(item).overflowX !== 'visible') {
                        const right = rect(item).x + item.clientLeft + item.clientWidth;
                        r.w = Math.min(r.w, right - r.x);
                    }
                }
            }
            if (r && r.w > 0) {
                out.push({el, type: sheet ? 'sheet' : 'table', ...r, heads, rows: items});
            }
            done.add(el);
        });
        // The trees use the element of the library as container and the texts of the nodes as
        // rows, the indentation of the rows is the position of the texts
        root.querySelectorAll('.jstree').forEach(el => {
            if (!inside(el)) {
                const items = [...el.querySelectorAll('.jstree-node-text')]
                    .map(item => box(item)).filter(item => item);
                add('tree', el, {rows: items});
                done.add(el);
            }
        });
        // The editors use the visible part of the box that contains them, as the pages of the
        // pdf viewer, that use their own scroll
        const visible = el => {
            let r = box(el);
            for (let item = el.parentElement; r && item && item !== root; item = item.parentElement) {
                const style = getComputedStyle(item);
                if (['auto', 'scroll'].includes(style.overflowY) && item.scrollHeight > item.clientHeight) {
                    const p = rect(item);
                    const y1 = Math.max(r.y, p.y);
                    const y2 = Math.min(r.y + r.h, p.y + p.h);
                    r = {...r, y: y1, h: Math.max(0, y2 - y1)};
                }
            }
            return r;
        };
        root.querySelectorAll('.md-list').forEach(el => {
            const r = visible(el);
            if (r && r.h > 0) {
                // Rows hidden inside a widget do not displace the widgets below it.
                const rows = [...el.children].map(item => box(item)).filter(item =>
                    item && item.y >= r.y && item.y + item.h <= r.y + r.h + 1);
                out.push({el, type: 'list', ...r, rows: limit(rows)});
            }
            done.add(el);
        });
        // The pages of the pdf viewer use the container of the viewer as editor
        const editors = new Set();
        root.querySelectorAll('.jodit, .cm-editor, .CodeMirror, .jss_container, .jexcel_container, ' +
            'iframe, canvas, .pdfViewer')
            .forEach(el => {
                const viewer = el.closest('.pdfViewer');
                editors.add(viewer ? viewer.parentElement : el);
            });
        // This function returns if the editor contains text, used to draw lines that simulate it
        const content = el => {
            if (el.querySelector('.pdfViewer')) {
                return true;
            }
            if (el.tagName === 'IFRAME') {
                try {
                    return el.contentDocument.body.innerText.trim() !== '';
                } catch (error) {
                    return true;
                }
            }
            if (el.CodeMirror) {
                return el.CodeMirror.getValue().trim() !== '';
            }
            const wysiwyg = el.querySelector('.jodit-wysiwyg');
            return wysiwyg !== null && wysiwyg.innerText.trim() !== '';
        };
        editors.forEach(el => {
            if (!inside(el)) {
                if (![...done].some(d => el.contains(d))) {
                    const full = box(el);
                    let r = visible(el);
                    // The editors of the focus that exceed the window are cut at its bottom, as
                    // the long messages
                    if (r && !screen && r.y < window.innerHeight - 100 && r.y + r.h > window.innerHeight) {
                        r = {...r, h: window.innerHeight - r.y};
                    }
                    if (r && r.h > 1) {
                        const toolbar = el.classList.contains('jodit');
                        out.push({el, type: 'editor', ...r, toolbar, content: content(el)});
                        // The hidden part of the editor is removed from the diagram
                        if (!screen && full.y + full.h > r.y + r.h) {
                            cuts.push({at: r.y + r.h, size: full.y + full.h - r.y - r.h});
                        }
                    }
                }
                done.add(el);
            }
        });
        root.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach(el => {
            if (!inside(el) && text(el)) {
                add('title', el, {text: text(el)});
            }
        });
        root.querySelectorAll('label').forEach(el => {
            if (!inside(el) && text(el)) {
                add('label', el, {text: text(el)});
            }
        });
        root.querySelectorAll('input, select, textarea').forEach(el => {
            if (inside(el) || el.type === 'hidden' || !el.checkVisibility({visibilityProperty: true})) {
                return;
            }
            if (['checkbox', 'radio'].includes(el.type)) {
                add('check', el);
                return;
            }
            // The textareas of the focus that exceed the window are cut at its bottom, as the
            // editors, and their contents are drawn as lines
            if (el.tagName === 'TEXTAREA') {
                let r = visible(el);
                if (r && !screen && r.y < window.innerHeight - 100 && r.y + r.h > window.innerHeight) {
                    cuts.push({at: window.innerHeight, size: r.y + r.h - window.innerHeight});
                    r = {...r, h: window.innerHeight - r.y};
                }
                if (r && r.h > 1) {
                    const lines = el.value.trim() !== '';
                    out.push({el, type: 'field', ...r, lines, hint: lines ? '' : el.placeholder || ''});
                }
                return;
            }
            // The fields of the third party libraries hide the native element, the visible box
            // is the wrapper of the library or the nearest visible ancestor
            let item = el.closest('.ts-wrapper') || el;
            for (let i = 0; i < 3 && item && !box(item); i++) {
                item = item.parentElement;
            }
            if (item && box(item)) {
                const select = el.tagName === 'SELECT' || item.classList.contains('ts-wrapper');
                add('field', item, {select, hint: el.placeholder || ''});
            }
        });
        root.querySelectorAll('button').forEach(el => {
            if (!inside(el)) {
                const icon = el.querySelector('[data-icon]');
                const nav = screen && el.closest('header, nav') !== null;
                add('button', el, {text: text(el), icon: icon ? icon.dataset.icon : '', nav});
            }
        });
        // The boxes are sorted using the order of the document, used by the structure
        out.sort((a, b) => a.el.compareDocumentPosition(b.el) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1);
        out.forEach(item => {
            delete item.el;
        });
        return {boxes: out, cuts};
    };
    const area = rect(focus);
    const front = collect(focus, false);
    // The height includes the contents of the zones and the dialogs that use their own scroll
    const bottom = Math.max(0, ...front.boxes.map(item => item.y + item.h));
    area.h = Math.max(area.h, focus.scrollHeight, bottom - area.y + 16);
    return {
        screen: {
            width: window.innerWidth,
            height: window.innerHeight,
            boxes: collect(document.body, true).boxes,
        },
        focus: {...area, dialog: dialog !== null, ...front},
    };
})`;

/**
 * Cut helper
 *
 * This function removes the space of the rows removed from the tables and the lists of the
 * focus and of the hidden parts of the editors, the boxes placed after a cut are moved up and the
 * boxes that contain a cut are reduced
 *
 * @data => the object returned by the measure code
 */
const cut = data => {
    const focus = data.focus;
    const cuts = [...focus.cuts].sort((a, b) => b.at - a.at);
    for (const item of cuts) {
        for (const b of focus.boxes) {
            if (b.y >= item.at) {
                b.y -= item.size;
                for (const th of b.heads || []) {
                    th.y -= item.size;
                }
                for (const r of b.rows || []) {
                    r.y -= item.size;
                }
            } else if (b.y + b.h > item.at) {
                b.h = Math.max(item.at - b.y, b.h - item.size);
            }
        }
        focus.h -= item.size;
    }
    delete focus.cuts;
    return data;
};

/**
 * Structure
 *
 * This function returns the structure of the focus without coordinates and without data, it
 * contains the type and the texts of each element in the order of the document, this is the
 * part that must change only when the screen changes, and not when the styles change
 *
 * @data => the object returned by the measure code
 */
const structure = data => {
    return data.focus.boxes.map(b => {
        const item = {type: b.type};
        for (const key of ['text', 'icon', 'hint']) {
            if (b[key]) {
                item[key] = b[key];
            }
        }
        if (b.select) {
            item.select = true;
        }
        if (b.heads) {
            item.heads = b.heads.map(th => th.text);
        }
        return item;
    });
};

/**
 * Svg
 *
 * This function converts the boxes to a minimalist svg, the screen is drawn faded in the back
 * and the focus is drawn in the front, each element is drawn as a box with its texts and the
 * rows of the tables and the lists use grey stripes instead of the real data, the texts use
 * attributes instead of classes and absolute coordinates, to allow the documentation to read
 * them and write the texts using the fonts of the pdf documents
 *
 * @data => the object returned by the measure code
 */
const svg = data => {
    const esc = str => String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const {screen, focus} = data;
    const width = screen.width;
    const height = Math.max(screen.height, focus.y + focus.h + 16);
    // The faded colors mix the colors with the white
    const fade = color => {
        const value = parseInt(color.slice(1), 16);
        const mix = shift => Math.round(((value >> shift) & 255) * 0.4 + 255 * 0.6);
        return '#' + [16, 8, 0].map(shift => mix(shift).toString(16).padStart(2, '0')).join('');
    };
    const styles = faded => {
        const fill = color => `fill="${faded ? fade(color) : color}"`;
        return {
            title: `font-size="22" ${fill('#222222')}`,
            label: `font-size="14" ${fill('#555555')} stroke="#fafafa" stroke-width="6" ` +
                'stroke-linejoin="round" paint-order="stroke"',
            hint: `font-size="14" ${fill('#aaaaaa')}`,
            btext: `font-size="14" ${fill('#333333')} text-anchor="middle"`,
            itext: size => `font-size="${size}" ${fill('#666666')} text-anchor="middle"`,
            ntext: `font-size="14" ${fill('#555555')}`,
            head: `font-size="14" ${fill('#444444')} font-weight="bold"`,
            shead: `font-size="13" ${fill('#444444')} font-weight="bold" text-anchor="middle"`,
        };
    };
    const txt = (x, y, str, style) => `<text x="${x}" y="${y}" ${style}>${esc(str)}</text>`;
    // This function draws the boxes, the shapes and the texts are returned separately to draw
    // the texts of each layer over its shapes
    const draw = (boxes, faded) => {
        const st = styles(faded);
        const back = [];
        const front = [];
        // The editors and the textareas with contents use grey lines that simulate the texts,
        // from the top to the bottom, with a short line at the end of each paragraph
        const lines = (x, top, w, bottom) => {
            for (let i = 0, ly = top; ly + 8 <= bottom - 16; i++, ly += 22) {
                const last = i % 6 === 5;
                const lw = Math.round((w - 48) * (last ? 0.35 : 0.75 + ((i * 7) % 5) * 0.05));
                back.push(`<rect x="${x + 24}" y="${ly}" width="${lw}" height="8" rx="4" ` +
                    'class="stripe"/>');
                if (last) {
                    ly += 14;
                }
            }
        };
        for (const b of boxes) {
            const {x, y, w, h} = b;
            switch (b.type) {
                case 'bar':
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" class="bar"/>`);
                    break;
                case 'zone':
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="12" class="zone"/>`);
                    break;
                case 'title':
                    front.push(txt(x, y + Math.round(h * 0.72), b.text, st.title));
                    break;
                case 'label':
                    front.push(txt(x, y + Math.round(h * 0.75), b.text, st.label));
                    break;
                case 'field':
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" ` +
                        `rx="${Math.min(h / 2, 6)}" class="field"/>`);
                    if (b.lines) {
                        lines(x, y + 24, w, y + h);
                        break;
                    }
                    if (b.select) {
                        const cx = x + w - 20;
                        const cy = y + Math.round(h / 2);
                        back.push(`<path d="M${cx - 5} ${cy - 2.5} L${cx} ${cy + 2.5} ` +
                            `L${cx + 5} ${cy - 2.5}" class="chevron"/>`);
                    }
                    if (b.hint) {
                        front.push(txt(x + 16, y + Math.round(h / 2) + 5, b.hint, st.hint));
                    }
                    break;
                case 'check':
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" ` +
                        `rx="${Math.min(w, h) / 2}" class="field"/>`);
                    break;
                case 'editor': {
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="4" class="field"/>`);
                    let top = y + 24;
                    if (b.toolbar) {
                        back.push(`<line x1="${x}" y1="${y + 36}" x2="${x + w}" y2="${y + 36}" ` +
                            'class="grid"/>');
                        top = y + 60;
                    }
                    if (b.content) {
                        lines(x, top, w, y + h);
                    }
                    break;
                }
                case 'button': {
                    const cx = x + Math.round(w / 2);
                    const cy = y + Math.round(h / 2);
                    if (b.nav) {
                        // The buttons of the bars and the menus only show their texts
                        if (b.text) {
                            front.push(txt(x + 12, cy + 5, b.text, st.ntext));
                        } else {
                            back.push(`<circle cx="${cx}" cy="${cy}" r="9" class="dot"/>`);
                        }
                        break;
                    }
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${h / 2}" ` +
                        'class="button"/>');
                    if (b.text) {
                        front.push(txt(cx, cy + 5, b.text, st.btext));
                    } else if (b.icon) {
                        const size = Math.min(11, Math.floor(w * 1.7 / b.icon.length));
                        front.push(txt(cx, cy + 4, b.icon, st.itext(size)));
                    }
                    break;
                }
                case 'table':
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="8" class="table"/>`);
                    for (const th of b.heads) {
                        front.push(txt(th.x + 12, th.y + Math.round(th.h / 2) + 5, th.text, st.head));
                    }
                    if (b.heads.length) {
                        const hy = b.heads[0].y + b.heads[0].h;
                        back.push(`<line x1="${x}" y1="${hy}" x2="${x + w}" y2="${hy}" class="grid"/>`);
                    }
                    for (const [j, r] of b.rows.entries()) {
                        const cols = b.heads.filter(th => th.text !== '');
                        for (const [i, th] of cols.entries()) {
                            const sw = Math.max(16, Math.min(th.w - 24, 40 + ((i * 37 + j * 23) % 50)));
                            back.push(`<rect x="${th.x + 12}" y="${r.y + Math.round(r.h / 2) - 4}" ` +
                                `width="${sw}" height="8" rx="4" class="stripe"/>`);
                        }
                        back.push(`<line x1="${x}" y1="${r.y + r.h}" x2="${x + w}" y2="${r.y + r.h}" ` +
                            'class="grid"/>');
                    }
                    break;
                case 'sheet': {
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" class="table"/>`);
                    const hh = b.heads.length ? b.heads[0].h : 0;
                    if (hh) {
                        back.push(`<rect x="${x}" y="${y}" width="${w}" height="${hh}" class="sheethead"/>`);
                    }
                    for (const th of b.heads) {
                        if (th.x >= x + w) {
                            continue;
                        }
                        back.push(`<line x1="${th.x}" y1="${y}" x2="${th.x}" y2="${y + h}" class="grid2"/>`);
                        if (th.text && th.x + th.w <= x + w) {
                            front.push(txt(th.x + Math.round(th.w / 2), th.y + Math.round(th.h / 2) + 5,
                                th.text, st.shead));
                        }
                    }
                    for (const r of b.rows) {
                        back.push(`<line x1="${x}" y1="${r.y + r.h}" x2="${x + w}" y2="${r.y + r.h}" ` +
                            'class="grid2"/>');
                    }
                    break;
                }
                case 'tree':
                    for (const [j, r] of b.rows.entries()) {
                        const sw = Math.min(r.w - 30, 90 + (j * 37) % 80);
                        back.push(`<rect x="${r.x}" y="${r.y + Math.round(r.h / 2) - 7}" width="16" ` +
                            'height="14" rx="3" class="stripe2"/>');
                        back.push(`<rect x="${r.x + 24}" y="${r.y + Math.round(r.h / 2) - 4}" ` +
                            `width="${sw}" height="8" rx="4" class="stripe"/>`);
                    }
                    break;
                case 'list':
                    back.push(`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="8" class="table"/>`);
                    for (const [j, r] of b.rows.entries()) {
                        const sw1 = Math.round(r.w * (0.35 + (j % 3) * 0.08));
                        const sw2 = Math.round(r.w * (0.55 + (j % 4) * 0.07));
                        back.push(`<rect x="${r.x + 16}" y="${r.y + Math.round(r.h * 0.3) - 5}" ` +
                            `width="${sw1}" height="10" rx="5" class="stripe2"/>`);
                        back.push(`<rect x="${r.x + 16}" y="${r.y + Math.round(r.h * 0.62) - 4}" ` +
                            `width="${sw2}" height="8" rx="4" class="stripe"/>`);
                        back.push(`<line x1="${r.x}" y1="${r.y + r.h}" x2="${r.x + r.w}" y2="${r.y + r.h}" ` +
                            'class="grid"/>');
                    }
                    break;
            }
        }
        return {back, front};
    };
    // The boxes of the screen that are behind the focus are not drawn, because the documentation
    // writes the texts over all the shapes
    const behind = b => b.x < focus.x + focus.w && b.x + b.w > focus.x && b.y < focus.y + focus.h &&
        b.y + b.h > focus.y;
    const layer1 = draw(screen.boxes.filter(b => !behind(b) || ['bar', 'zone'].includes(b.type)), true);
    // The texts of the screen outside the window are removed, because the documentation does not
    // clip the texts
    layer1.front = layer1.front.filter(line =>
        parseInt(line.match(/ y="(-?[0-9]+)"/)[1], 10) < screen.height);
    const layer2 = draw(focus.boxes, false);
    const backdrop = focus.dialog ?
        `<rect x="0" y="0" width="${width}" height="${screen.height}" class="backdrop"/>` : '';
    return [
        '<svg xmlns="http://www.w3.org/2000/svg" ' +
            `viewBox="0 0 ${width} ${height}" width="${width}" height="${height}">`,
        '<style>',
        'text { font-family: "Atkinson Hyperlegible Next", "Atkinson Hyperlegible", sans-serif; }',
        '.screen { fill: #ffffff; stroke: #d0d0d0; stroke-width: 1.5; }',
        '.bar { fill: #f2f2f2; }',
        '.zone { fill: #fafafa; stroke: #d0d0d0; stroke-width: 1.5; }',
        '.focus { fill: #fafafa; stroke: #9a9a9a; stroke-width: 2; }',
        '.backdrop { fill: #000000; fill-opacity: 0.12; }',
        '.chevron { fill: none; stroke: #777; stroke-width: 1.6; }',
        '.field { fill: #fff; stroke: #9a9a9a; stroke-width: 1.2; }',
        '.button { fill: #e8e8e8; stroke: #9a9a9a; stroke-width: 1.2; }',
        '.table { fill: #fff; stroke: #c8c8c8; stroke-width: 1.2; }',
        '.sheethead { fill: #f0f0f0; }',
        '.grid { stroke: #e0e0e0; stroke-width: 1; }',
        '.grid2 { stroke: #d6d6d6; stroke-width: 1; }',
        '.stripe { fill: #e6e6e6; }',
        '.stripe2 { fill: #cfcfcf; }',
        '.dot { fill: #d6d6d6; }',
        '</style>',
        `<clipPath id="window"><rect x="0" y="0" width="${width}" height="${screen.height}"/></clipPath>`,
        `<rect x="0.75" y="0.75" width="${width - 1.5}" height="${screen.height - 1.5}" class="screen"/>`,
        '<g clip-path="url(#window)" opacity="0.5">',
        ...layer1.back,
        '</g>',
        ...layer1.front,
        backdrop,
        `<rect x="${focus.x}" y="${focus.y}" width="${focus.w}" height="${focus.h}" rx="12" class="focus"/>`,
        ...layer2.back,
        ...layer2.front,
        '</svg>',
        '',
    ].filter(line => line !== '').join('\n') + '\n';
};

module.exports = {measure, cut, structure, svg};
