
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
 * Material helper module
 *
 * This file contains useful functions related to the Material widgets, allow to create widgets and
 * other plugins such as plots or rich editors
 */

/**
 * Screen presets
 *
 * This object defines the screens that the render can build, each preset contains the widths of
 * the columns, the fluid, hidden and surface options used by the skeleton (the zones are shown
 * as surfaces unless surface is false, used by the screens whose contents are already cards),
 * and the zones, that is, the element of the skeleton used by each category of contents:
 *
 * @main   => the only contents of the screens without list, as the dashboard
 * @list   => the list of the app
 * @detail => the register opened in the app (create, view and edit)
 * @extra  => the secondary contents of the register (pdf viewer, history, log, ...)
 *
 * The categories that use the same element than the list can not be shown at the same time
 * than the list, and the categories of the dialog array are shown using a modal.
 */
saltos.material.__screen_presets = {
    type1: {
        cols: [12],
        zones: {main: 'one', list: 'one', detail: 'one', extra: 'one'},
    },
    type1fluid: {
        cols: [12],
        fluid: true,
        zones: {main: 'one', list: 'one', detail: 'one', extra: 'one'},
    },
    type1cards: {
        cols: [12],
        fluid: true,
        surface: false,
        zones: {main: 'one', list: 'one', detail: 'one', extra: 'one'},
    },
    type1modal: {
        cols: [12],
        hidden: 'two',
        zones: {main: 'one', list: 'one', detail: 'two', extra: 'two'},
        dialog: ['detail', 'extra'],
    },
    type1full: {
        cols: [12],
        fluid: true,
        hidden: 'two',
        zones: {main: 'one', list: 'one', detail: 'two', extra: 'two'},
        dialog: ['detail', 'extra'],
    },
    type2: {
        cols: [6, 6],
        zones: {main: 'one', list: 'one', detail: 'two', extra: 'two'},
    },
    type2modal: {
        cols: [6, 6],
        hidden: 'three',
        zones: {main: 'one', list: 'one', detail: 'two', extra: 'three'},
        dialog: ['extra'],
    },
    type2emails: {
        cols: [5, 7],
        hidden: 'three',
        zones: {main: 'one', list: 'one', detail: 'two', extra: 'three'},
        dialog: ['extra'],
    },
    type3: {
        cols: [4, 4, 4],
        zones: {main: 'one', list: 'one', detail: 'two', extra: 'three'},
    },
};

/**
 * Common zones
 *
 * This object defines the element used by the categories of contents that are the same in all
 * the screens:
 *
 * @header  => the header of the screen, used by the navbar
 * @toolbar => the toolbar of the top of the screen
 *
 * The help and panel categories use the body of the open modal and offcanvas.
 */
saltos.material.__screen_zones = {
    header: 'header',
    toolbar: 'top',
};

/**
 * Screen constructor helper
 *
 * This function returns the skeleton of the screen used by the driver using the preset of the
 * type, the skeleton contains the header, top, bottom and footer areas and the columns of the
 * preset, a screen with one column uses a centered container (all the width if fluid) and
 * sticky header and footer, a screen with more columns uses all the width and each column has
 * its own vertical scroll.
 *
 * If the window is not wide enough for the screens with more than one column, the type1 screen
 * is used instead.
 *
 * The screen is added to the body of the document, returns false if a screen already exists.
 *
 * @type => the type of the screen, one of the presets
 */
saltos.material.screen = type => {
    if (document.getElementById('screen')) {
        return false;
    }
    document.body.append(saltos.material.__screen_build(type));
    return true;
};

/**
 * Screen build helper
 *
 * This function returns the skeleton of the screen using the preset of the type.
 *
 * @type => the type of the screen, one of the presets
 */
saltos.material.__screen_build = type => {
    if (!(type in saltos.material.__screen_presets)) {
        throw new Error(`Screen type ${type} not found`);
    }
    // The surface option of the preset is kept when the narrow windows use the type1 screen
    const surface = saltos.material.__screen_presets[type].surface;
    if (!saltos.material.__screen_multicol()) {
        type = 'type1';
    }
    const args = {type, ...saltos.material.__screen_presets[type], surface};
    saltos.core.check_params(args, ['fluid', 'hidden', 'surface']);
    const ids = ['one', 'two', 'three'];
    let obj;
    if (args.cols.length === 1) {
        let container = 'container-xl';
        if (saltos.core.eval_bool(args.fluid)) {
            container = 'container-fluid';
        }
        obj = saltos.core.html(`
            <div id="screen" data-type="${args.type}">
                <div id="header" class="sticky-top"></div>
                <div class="${container}">
                    <div class="row g-3">
                        <div id="top" class="col-12"></div>
                    </div>
                    <div class="row g-3">
                        <div id="one" class="col-12"></div>
                    </div>
                    <div class="row g-3">
                        <div id="bottom" class="col-12"></div>
                    </div>
                </div>
                <div id="footer" class="sticky-bottom"></div>
            </div>
        `);
    } else {
        obj = saltos.core.html(`
            <div id="screen" data-type="${args.type}">
                <div id="header"></div>
                <div class="container-fluid">
                    <div class="row g-3">
                        <div id="top" class="col-12"></div>
                    </div>
                    <div class="row g-3">
                    </div>
                    <div class="row g-3">
                        <div id="bottom" class="col-12"></div>
                    </div>
                </div>
                <div id="footer"></div>
            </div>
        `);
        const row = obj.querySelectorAll('.row')[1];
        for (const key in args.cols) {
            row.append(saltos.core.html(`
                <div id="${ids[key]}" class="col-xl-${args.cols[key]} overflow-auto-xl"></div>
            `));
        }
    }
    // The zones are surfaces unless the preset says the opposite
    if (args.surface !== false) {
        obj.dataset.surface = 'true';
    }
    if (args.hidden !== '') {
        const last = obj.querySelector(`#${ids[args.cols.length - 1]}`);
        last.after(saltos.core.html(`<div id="${args.hidden}" class="d-none"></div>`));
    }
    return obj;
};

/**
 * Zone
 *
 * This function returns the element used by a category of contents in the current screen, or
 * null if the screen does not contain the category.
 *
 * @category => the category of contents (main, list, detail, extra, header, toolbar, help or panel)
 */
saltos.material.zone = category => {
    if (category === 'help') {
        return saltos.material.modal('body');
    }
    if (category === 'panel') {
        return saltos.material.offcanvas('body');
    }
    let id = null;
    if (category in saltos.material.__screen_zones) {
        id = saltos.material.__screen_zones[category];
    } else {
        const screen = document.getElementById('screen');
        if (!screen || !(screen.dataset.type in saltos.material.__screen_presets)) {
            return null;
        }
        const zones = saltos.material.__screen_presets[screen.dataset.type].zones;
        if (!(category in zones)) {
            return null;
        }
        id = zones[category];
    }
    return document.getElementById(id);
};

/**
 * Zone title
 *
 * This function returns the element used to show the title of a category of contents, or null
 * if the category does not have a title in the current screen. The categories shown using a
 * dialog use the title of the modal, the categories that replace the list in its column use the
 * title of the top bar, and the categories shown in other columns, next to the list, do not
 * have a title.
 *
 * @category => the category of contents (detail, extra, help or panel)
 */
saltos.material.zone_title = category => {
    if (category === 'help') {
        return saltos.material.modal('title');
    }
    if (category === 'panel') {
        return saltos.material.offcanvas('title');
    }
    const screen = document.getElementById('screen');
    if (!screen || !(screen.dataset.type in saltos.material.__screen_presets)) {
        return null;
    }
    const preset = saltos.material.__screen_presets[screen.dataset.type];
    if ((preset.dialog || []).includes(category)) {
        return saltos.material.modal('title');
    }
    if (preset.zones[category] === preset.zones.list) {
        return document.querySelector('#navbar .md-topbar-title');
    }
    return null;
};

/**
 * Zone empty
 *
 * This function returns true if the zone of the category does not contain contents, the
 * placeholder of the zones is not considered as contents.
 *
 * @category => the category of contents
 */
saltos.material.zone_empty = category => {
    const obj = saltos.material.zone(category);
    if (!obj || obj.querySelector('.driver-placeholder')) {
        return true;
    }
    return !obj.textContent.trim().length;
};

/**
 * Zone show
 *
 * This function shows the contents of a category that are loaded in the zone of the category,
 * the categories shown using a dialog are moved to a modal, the other categories are already
 * visible in the screen.
 *
 * @category => the category of contents (detail or extra)
 * @args     => the texts used by the dialog, as the close text
 */
saltos.material.zone_show = (category, args = {}) => {
    const screen = document.getElementById('screen');
    if (!screen || !(screen.dataset.type in saltos.material.__screen_presets)) {
        return;
    }
    const dialog = saltos.material.__screen_presets[screen.dataset.type].dialog || [];
    if (!dialog.includes(category)) {
        return;
    }
    if (saltos.material.zone_empty(category)) {
        return;
    }
    const obj = saltos.material.zone(category);
    if (!saltos.material.modal('isopen')) {
        saltos.material.modal({
            close: args.close,
            body: obj.children,
            modal_size: 'xl',
        });
    } else {
        saltos.core.destroy(saltos.material.modal('body'));
        saltos.material.modal('body').replaceChildren(...obj.children);
    }
};

/**
 * Zone close
 *
 * This function closes the contents of a category, the categories shown using a dialog close
 * the modal, the other categories show a placeholder in their zone.
 *
 * @category => the category of contents (detail or extra)
 */
saltos.material.zone_close = category => {
    const screen = document.getElementById('screen');
    if (!screen || !(screen.dataset.type in saltos.material.__screen_presets)) {
        return;
    }
    const dialog = saltos.material.__screen_presets[screen.dataset.type].dialog || [];
    if (dialog.includes(category)) {
        saltos.material.modal('close');
        return;
    }
    const obj = saltos.material.zone(category);
    if (!obj) {
        return;
    }
    saltos.material.__screen_placeholder({
        id: obj.id,
    });
};

/**
 * Zone inline
 *
 * This function returns true if the category of contents can be shown at the same time than the
 * list in the current screen, otherwise, the contents must be opened in a new window.
 *
 * @category => the category of contents (detail or extra)
 */
saltos.material.zone_inline = category => {
    const screen = document.getElementById('screen');
    if (!screen || !(screen.dataset.type in saltos.material.__screen_presets)) {
        return false;
    }
    const zones = saltos.material.__screen_presets[screen.dataset.type].zones;
    return category in zones && zones[category] !== zones.list;
};

/**
 * Screen multicol helper
 *
 * This function returns true if the size of the window allows to use the screens with more
 * than one column, otherwise the driver must use the screens with one column.
 */
saltos.material.__screen_multicol = () => {
    return window.innerWidth >= 1200;
};

/**
 * Screen clear
 *
 * This function removes the current screen and the extra contents of the navbar, returns false
 * if the screen does not exist.
 */
saltos.material.screen_clear = () => {
    saltos.material.navbar_extra(null);
    const obj = document.getElementById('screen');
    if (!obj) {
        return false;
    }
    saltos.core.destroy(obj);
    obj.remove();
    return true;
};

/**
 * Screen update
 *
 * This function updates the screen after loading contents: the height of the columns with
 * vertical scroll, the vertical padding of the columns depending on the contents of the top
 * and bottom areas, and the resizable columns.
 *
 * @key => the key used to store the sizes of the resizable columns, generally the app
 */
saltos.material.screen_update = key => {
    const screen = document.getElementById('screen');
    if (!screen) {
        return;
    }
    saltos.material.__screen_resizable(key);
    if (document.getElementById('saltos-driver-styles')) {
        document.getElementById('saltos-driver-styles').remove();
    }
    screen.append(saltos.material.__screen_styles());
    const has_bottom = document.getElementById('bottom').hasChildNodes();
    const cols = [...document.querySelectorAll('#one, #two, #three')];
    saltos.material.__screen_padding(cols, has_bottom);
};

/**
 * Screen cols helper
 *
 * This function gets or sets the widths of the columns of a screen with more than one column,
 * without sizes returns an array with the current widths (0 if unknown), with sizes applies them.
 *
 * @elements => an array with the elements of the columns
 * @sizes    => an array with the widths of the columns in a 12 grid
 */
saltos.material.__screen_cols = (elements, sizes) => {
    if (sizes === undefined) {
        return elements.map(item => {
            for (let i = 1; i <= 12; i++) {
                if (item.classList.contains(`col-xl-${i}`)) {
                    return i;
                }
            }
            return 0;
        });
    }
    elements.forEach((item, key) => {
        for (let i = 1; i <= 12; i++) {
            item.classList.remove(`col-xl-${i}`);
        }
        item.classList.add(`col-xl-${sizes[key]}`);
    });
};

/**
 * Screen padding helper
 *
 * This function sets the bottom padding of the columns of the screen depending on the
 * existence of contents in the bottom area, the columns never use top padding because the
 * contents of the screens start just below the top bar.
 *
 * @elements => an array with the elements of the columns
 * @bottom   => true if the bottom area has contents
 */
saltos.material.__screen_padding = (elements, bottom) => {
    const new_class = bottom ? '' : 'pb-3';
    // Remove and apply the old and new paddings
    elements.forEach(item => {
        ['py-3', 'pt-3', 'pb-3'].forEach(item2 => {
            item.classList.remove(item2);
        });
        if (new_class !== '') {
            item.classList.add(new_class);
        }
    });
};

/**
 * Screen styles helper
 *
 * This function returns the style object that contains the tricks to do that the screen with
 * verticals scrolls runs as expected, the height used by the header, top, bottom and footer
 * areas is computed using the current elements.
 */
saltos.material.__screen_styles = () => {
    const height = document.getElementById('header').offsetHeight +
        document.getElementById('top').offsetHeight +
        document.getElementById('bottom').offsetHeight +
        document.getElementById('footer').offsetHeight;
    return saltos.core.html(`
        <style id="saltos-driver-styles">
            @media (min-width: 1200px) {
                .overflow-auto-xl {
                    height: calc(100vh - ${height}px - 0.5px);
                    overflow: auto;
                }
            }
        </style>
    `);
};

/**
 * Screen placeholder helper
 *
 * This function sets a placeholder object in the element identified by the arg, it is shown as
 * the empty state of Material, a small scene where the logo jumps over some cards of a list, with
 * a neutral message that is valid for all the apps, the styles are in the screen.css file
 *
 * @id => the id of the element where do you want to put the placeholder
 */
saltos.material.__screen_placeholder = arg => {
    saltos.core.check_params(arg, ['id']);
    const card = '<div class="md-empty-card"><span></span><span></span><span></span><span></span></div>';
    const obj = saltos.core.html(`
        <div class="md-empty h-100 driver-placeholder">
            <div class="md-empty-scene" aria-hidden="true">
                <div class="md-empty-halo"></div>
                ${card}${card}${card}
                <div class="md-empty-logo"></div>
                <svg class="md-empty-trail" viewBox="0 0 80 40">
                    <path d="M8 34 C 30 30, 50 18, 70 6"></path>
                    <path d="M2 22 C 20 18, 36 10, 50 2" stroke-dasharray="2 8"></path>
                </svg>
                <span class="md-empty-dot"></span>
                <span class="md-empty-dot"></span>
                <span class="md-empty-dot"></span>
            </div>
            <div class="md-empty-title"></div>
            <div class="md-empty-text"></div>
        </div>
    `);
    obj.querySelector('.md-empty-title').append(T('Nothing selected yet'));
    obj.querySelector('.md-empty-text').append(
        T('Choose an item from the list to see it here. Double click opens it directly.'));
    saltos.core.destroy(document.getElementById(arg.id));
    document.getElementById(arg.id).replaceChildren(obj);
};

/**
 * Initializes the column resizing feature for screen layouts with two or three columns.
 *
 * - Skips initialization if the resizable styles are already added to the DOM.
 * - Only applies to layouts of type `type2` or `type3` (multi-column).
 * - Injects a `<style>` element that defines the appearance and behavior of the resizable handles.
 * - Delegates the actual resizing logic to internal helper functions:
 *   - `saltos.material.__screen_resizable_2cols()` for two-column layouts
 *   - `saltos.material.__screen_resizable_3cols()` for three-column layouts
 *
 * Notes:
 * - The resizable handle is 16px wide and visually centered on the column edge.
 * - On hover, the handle shows a dashed border and background highlight.
 *
 * @key => the key used to store the sizes of the columns, the app as default
 */
saltos.material.__screen_resizable = key => {
    if (document.getElementById('saltos-driver-resizable')) {
        return;
    }
    const type = document.getElementById('screen').dataset.type;
    if (type.includes('type1')) {
        return;
    }
    document.getElementById('screen').append(saltos.core.html(`
        <style id="saltos-driver-resizable">
            .saltos-resizable {
                position: absolute;
                top: 0;
                bottom: 0;
                padding: 0;
                width: 16px; /* Área más grande para facilitar el clic */
                margin-left: -8px; /* Centrar el handle sobre el borde */
            }

            .saltos-noselect {
                user-select: none !important;
            }
        </style>
    `));
    if (saltos.core.get_browser() === 'chrome') {
        // The follow fix tries to hide the scrollbar
        // but allowing to scroll at the same time
        document.getElementById('screen').append(saltos.core.html(`
            <style>
                ::-webkit-scrollbar {
                    display: none;
                }
            </style>
        `));
    }
    if (type.includes('type2')) {
        saltos.material.__screen_resizable_2cols(key);
    }
    if (type.includes('type3')) {
        saltos.material.__screen_resizable_3cols(key);
    }
};

/**
 * Enables dynamic resizing of two-column layouts (type2).
 *
 * - Targets elements with IDs `one` and `two`, assumed to be columns inside a shared parent row.
 * - Loads previous column sizes from `saltos.storage`, if available, or infers them from the classes.
 * - Applies the column widths using the __screen_cols function.
 * - Injects a draggable handle between the two columns using the `interact` library.
 *
 * Behavior:
 * - When dragging the handle:
 *   - Calculates new column sizes based on pointer position (1–11 for col1, rest for col2).
 *   - Enforces a minimum size of 1 column for each.
 *   - Updates classes dynamically and saves the result per app hash.
 * - Respects window resizes and updates the handle position accordingly.
 *
 * Storage key format: `saltos.driver.resizable/{key}`, where `{key}` is the key passed by the driver.
 *
 * @key => the key used to store the sizes of the columns
 */
saltos.material.__screen_resizable_2cols = key => {
    const row = document.getElementById('one').parentElement;
    const one = document.getElementById('one');
    const two = document.getElementById('two');

    const save_handle_cols = values => {
        saltos.storage.setItem(`saltos.driver.resizable/${key}`, JSON.stringify(values));
    };

    const load_handle_cols = () => {
        const data = saltos.storage.getItem(`saltos.driver.resizable/${key}`);
        try {
            const parsed = JSON.parse(data);
            if (Array.isArray(parsed) && parsed.length === 2) {
                return parsed;
            }
        } catch (error) {
            // Nothing to do
        }
        const cols = saltos.material.__screen_cols([one, two]);
        if (cols.includes(0)) {
            throw new Error('Unknown cols first case');
        }
        return cols;
    };

    const temp = load_handle_cols();
    let col1 = temp[0];
    let col2 = temp[1];

    const apply_handle_cols = () => {
        saltos.material.__screen_cols([one, two], [col1, col2]);
    };

    apply_handle_cols();

    const create_handle = id => {
        const handle = document.createElement('div');
        handle.classList.add('saltos-resizable');
        handle.id = id;
        row.appendChild(handle);
        return handle;
    };

    const handle = create_handle('handle');

    const updateHandlePosition = () => {
        handle.style.left = `${one.offsetLeft + one.offsetWidth}px`;
    };

    window.addEventListener('resize', updateHandlePosition);
    saltos.core.on_destroy(handle, () => {
        window.removeEventListener('resize', updateHandlePosition);
        interact(handle).unset();
    });
    updateHandlePosition();

    interact(handle).draggable({
        cursorChecker: () => 'ew-resize',
        listeners: {
            start() {
                document.body.classList.add('saltos-noselect');
            },
            move(event) {
                const rowRect = row.getBoundingClientRect();
                const rowWidth = row.offsetWidth;

                let pointerX = event.client.x - rowRect.left;
                pointerX = Math.max(0, Math.min(rowWidth, pointerX));
                handle.style.left = `${pointerX}px`;

                let newCol = Math.round((pointerX / rowWidth) * 12);
                newCol = Math.max(1, Math.min(11, newCol));

                col1 = newCol;
                col2 = 12 - col1;
                col2 = Math.max(1, col2);
                apply_handle_cols();
            },
            end() {
                document.body.classList.remove('saltos-noselect');
                updateHandlePosition();
                save_handle_cols([col1, col2]);
            }
        }
    });
};

/**
 * Enables dynamic resizing of three-column layouts (type3).
 *
 * - Targets elements with IDs `one`, `two`, and `three`, assumed to be columns inside a shared parent row.
 * - Loads saved column sizes from `saltos.storage` or infers them from the classes (__screen_cols).
 * - Applies calculated column widths via __screen_cols.
 *
 * Behavior:
 * - Creates two draggable handles (`handle1` between columns 1 and 2, and `handle2` between columns 2 and 3).
 * - When dragging:
 *   - `handle1`: adjusts the size of column 1 (`col1`), recalculates `col2` keeping `col3` fixed.
 *   - `handle2`: adjusts the size of column 2 (`col2`), recalculates `col3` keeping `col1` fixed.
 * - Enforces constraints to ensure each column has at least 1 unit (out of 12 total).
 * - Updates handle positions on window resize and after drag end.
 * - Saves current sizes per app hash to persistent storage.
 *
 * Storage key format: `saltos.driver.resizable/{key}`, where `{key}` is the key passed by the driver.
 *
 * @key => the key used to store the sizes of the columns
 */
saltos.material.__screen_resizable_3cols = key => {
    const row = document.getElementById('one').parentElement;
    const one = document.getElementById('one');
    const two = document.getElementById('two');
    const three = document.getElementById('three');

    const save_handle_cols = values => {
        saltos.storage.setItem(`saltos.driver.resizable/${key}`, JSON.stringify(values));
    };

    const load_handle_cols = () => {
        const data = saltos.storage.getItem(`saltos.driver.resizable/${key}`);
        try {
            const parsed = JSON.parse(data);
            if (Array.isArray(parsed) && parsed.length === 3) {
                return parsed;
            }
        } catch (error) {
            // Nothing to do
        }
        const cols = saltos.material.__screen_cols([one, two, three]);
        if (cols.includes(0)) {
            throw new Error('Unknown cols first case');
        }
        return cols;
    };

    const temp = load_handle_cols();
    let col1 = temp[0];
    let col2 = temp[1];
    let col3 = temp[2];

    const apply_handle_cols = () => {
        saltos.material.__screen_cols([one, two, three], [col1, col2, col3]);
    };

    apply_handle_cols();

    const create_handle = id => {
        const handle = document.createElement('div');
        handle.classList.add('saltos-resizable');
        handle.id = id;
        row.appendChild(handle);
        return handle;
    };

    const handle1 = create_handle('handle1');
    const handle2 = create_handle('handle2');

    const update_handle_positions = () => {
        handle1.style.left = `${one.offsetLeft + one.offsetWidth}px`;
        handle2.style.left = `${two.offsetLeft + two.offsetWidth}px`;
    };

    window.addEventListener('resize', update_handle_positions);
    saltos.core.on_destroy(handle1, () => {
        window.removeEventListener('resize', update_handle_positions);
        interact(handle1).unset();
        interact(handle2).unset();
    });
    update_handle_positions();

    interact(handle1).draggable({
        cursorChecker: () => 'ew-resize',
        listeners: {
            start() {
                document.body.classList.add('saltos-noselect');
            },
            move(event) {
                const rowRect = row.getBoundingClientRect();
                const rowWidth = row.offsetWidth;

                let pointerX = event.client.x - rowRect.left;
                pointerX = Math.max(0, Math.min(rowWidth, pointerX));
                handle1.style.left = `${pointerX}px`;

                let newCol = Math.round((pointerX / rowWidth) * 12);
                newCol = Math.max(1, Math.min(11 - col3, newCol));

                col1 = newCol;
                col2 = 12 - col1 - col3;
                col2 = Math.max(1, col2);
                apply_handle_cols();
            },
            end() {
                document.body.classList.remove('saltos-noselect');
                update_handle_positions();
                save_handle_cols([col1, col2, col3]);
            }
        }
    });

    interact(handle2).draggable({
        cursorChecker: () => 'ew-resize',
        listeners: {
            start() {
                document.body.classList.add('saltos-noselect');
            },
            move(event) {
                const rowRect = row.getBoundingClientRect();
                const rowWidth = row.offsetWidth;

                let pointerX = event.client.x - rowRect.left;
                pointerX = Math.max(0, Math.min(rowWidth, pointerX));
                handle2.style.left = `${pointerX}px`;

                let newCol = Math.round((pointerX / rowWidth) * 12);
                newCol = Math.max(col1, Math.min(11, newCol));

                col2 = newCol - col1;
                col2 = Math.max(1, col2);
                col3 = 12 - col1 - col2;
                apply_handle_cols();
            },
            end() {
                document.body.classList.remove('saltos-noselect');
                update_handle_positions();
                save_handle_cols([col1, col2, col3]);
            }
        }
    });
};
