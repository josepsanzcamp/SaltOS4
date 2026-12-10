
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
 * Dashboard application
 *
 * This module implements the typical features associated with a dashboard,
 * allowing dynamic interaction with various elements and functionalities.
 */

/**
 * Initialization of dashboard
 *
 * This method sets up listeners, configures the catalog layout, and initializes
 * the dashboard widgets based on user-defined or default configurations.
 */
saltos.form.dashboard = data => {
    const _append = data['#attr'].append;
    const _widgets = data.value.widgets;
    const _configs = data.value.configs;

    const div = saltos.core.html(`<div class="grid-stack"></div>`);
    saltos.render.zone(_append).append(div);

    const extra = {};
    const key = 'app/dashboard/widgets/default';
    if (key in _configs) {
        try {
            const layout = JSON.parse(_configs[key]);
            for (const i in layout) {
                extra[layout[i].id] = layout[i];
            }
        } catch (error) {
            // nothing to do
        }
    }

    // Precompute the four possible layouts (one per breakpoint), all
    // derived from the same base x,y,w,h (default or saved config), so
    // the initial render and any later resize use the same source.
    const defaults = [];
    const options12 = {};
    const options8 = {};
    const options4 = {};
    const options1 = {};

    for (const i in _widgets) {
        const id = _widgets[i]['#attr'].id;
        const x = _widgets[i]['#attr'].x;
        const y = _widgets[i]['#attr'].y;
        const w = _widgets[i]['#attr'].w;
        const h = _widgets[i]['#attr'].h;

        let option = {
            id: id,
            'x': x,
            'y': y,
            'w': w,
            'h': h,
        };
        defaults.push({
            id: id,
            x: Number(x),
            y: Number(y),
            w: Number(w),
            h: Number(h),
        });
        if (id in extra) {
            option = extra[id];
        }

        const baseX = Number(option.x);
        const baseY = Number(option.y);
        const baseW = Number(option.w);
        const baseH = Number(option.h);

        options12[id] = {id: id, x: baseX, y: baseY, w: baseW, h: baseH};

        if ([0,1,2,3,4,5,6,7].includes(baseX)) {
            options8[id] = {id: id, x: baseX, y: baseY, w: baseW, h: baseH};
        } else if ([8,9,10,11].includes(baseX)) {
            options8[id] = {id: id, x: baseX - 8, y: baseY + 1000, w: baseW, h: baseH};
        } else {
            console.error('Internal error!!!');
        }

        if ([0,1,2,3].includes(baseX)) {
            options4[id] = {id: id, x: baseX, y: baseY, w: baseW, h: baseH};
        } else if ([4,5,6,7].includes(baseX)) {
            options4[id] = {id: id, x: baseX - 4, y: baseY + 1000, w: baseW, h: baseH};
        } else if ([8,9,10,11].includes(baseX)) {
            options4[id] = {id: id, x: baseX - 8, y: baseY + 2000, w: baseW, h: baseH};
        } else {
            console.error('Internal error!!!');
        }

        if ([0,1,2,3].includes(baseX)) {
            options1[id] = {id: id, x: 0, y: baseY * 4 + baseX, w: 1, h: baseH};
        } else if ([4,5,6,7].includes(baseX)) {
            options1[id] = {id: id, x: 0, y: 1000 + baseY * 4 + baseX, w: 1, h: baseH};
        } else if ([8,9,10,11].includes(baseX)) {
            options1[id] = {id: id, x: 0, y: 2000 + baseY * 4 + baseX, w: 1, h: baseH};
        } else {
            console.error('Internal error!!!');
        }
    }

    const optionsByColumn = {12: options12, 8: options8, 4: options4, 1: options1};

    const grid = GridStack.init({
        column: 12,
        margin: '6 8',
        cellHeight: 50,
        columnOpts: {
            breakpoints: [
                {w: 1200, c: 8},
                {w: 768,  c: 4},
                {w: 480,  c: 1}
            ]
        },
        staticGrid: true,
        alwaysShowResizeHandle: true,
    });
    div.grid = grid;
    // GridStack adds a global resize listener that is removed by the destroy
    saltos.core.on_destroy(div, () => {
        grid.destroy(false);
    });
    grid.batchUpdate();

    for (const i in _widgets) {
        const id = _widgets[i]['#attr'].id;
        const option = optionsByColumn[grid.getColumn()][id];

        const widget = grid.addWidget(option);

        const content = widget.querySelector('.grid-stack-item-content');
        content.append(...saltos.form.layout({[i]: _widgets[i]}, true));
        saltos.render.dashboard_cell(content, saltos.core.fix_key(i));
    }

    grid.batchUpdate(false);

    const resize = element => {
        element.querySelectorAll('*').forEach(item => {
            if (item.chart) {
                item.chart.resize();
            }
        });
    };

    // The layout is the default layout if all the widgets use their default position and size
    const is_default = layout => {
        const temp = {};
        for (const item of layout) {
            temp[item.id] = item;
        }
        return defaults.every(item => item.id in temp &&
            ['x', 'y', 'w', 'h'].every(key => Number(temp[item.id][key]) === item[key]));
    };

    // The switch of the default layout, created only when the edit mode is available, it is
    // disabled while checked because it can only be checked to restore the default layout
    let reset = null;
    const set_default = bool => {
        const input = reset.querySelector('input');
        input.checked = bool;
        input.disabled = bool;
    };

    const save = (event, element) => {
        if (grid.getColumn() != 12) {
            return;
        }

        resize(element);

        const layout = grid.save(false).map(i => ({
            id: i.id,
            'x': i.x,
            'y': i.y,
            'w': i.w || 1,
            'h': i.h || 1,
        }));
        if (reset) {
            set_default(is_default(layout));
        }
        saltos.app.ajax({
            url: 'app/dashboard/config',
            data: {
                'name': 'default',
                'val': JSON.stringify(layout),
            },
            success: response => {
                saltos.window.send('saltos.dashboard.update');
            },
        });
    };

    grid.on('dragstop', save);
    grid.on('resizestop', save);

    // The dashboard is static by default, the edit mode is only available with 12 columns
    if (grid.getColumn() !== 12) {
        saltos.render.navbar_extra(null);
        return;
    }

    const toolbar = saltos.core.html(`<div></div>`);

    // The default switch shows if the layout is the default layout, checking it restores the
    // default layout and it is unchecked and enabled when the layout changes
    reset = saltos.gettext.render.field('switch', {
        label: 'Default',
        onchange: event => {
            set_default(true);
            saltos.app.ajax({
                url: 'app/dashboard/config',
                data: {
                    'name': 'default',
                    'val': null,
                },
                success: response => {
                    grid.load(defaults, false);
                    resize(div);
                    saltos.window.send('saltos.dashboard.update');
                },
            });
        },
    });
    set_default(is_default(Object.values(options12)));
    saltos.render.set_visible(reset, false);
    toolbar.append(reset);

    const edit = saltos.gettext.render.field('switch', {
        label: 'Customize',
        onchange: event => {
            const bool = edit.querySelector('input').checked;
            grid.setStatic(!bool);
            saltos.render.set_visible(reset, bool);
        },
    });
    toolbar.append(edit);

    saltos.render.navbar_extra(toolbar);

};
