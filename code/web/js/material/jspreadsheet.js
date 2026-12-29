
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
 *
 * @jspreadsheet => id, label, required, disabled, height, scroll, color, shadow, rounded,
 *                  data, numcols, numrows, autoWidth, fitWidth, rowHeaders, rowHeaderWidth,
 *                  columns, rows, cells, minSpareRows, minSpareCols, onload, onchange, onselection
 */

/**
 * Jspreadsheet constructor helper
 *
 * This function returns a spreadsheet object using the jspreadsheet library, the value of the
 * widget is stored in a hidden input that uses the original id, you can pass the follow
 * arguments:
 *
 * @id             => the id used by the object
 * @label          => this parameter is used as text for the label
 * @required       => this parameter raise the required flag
 * @disabled       => this parameter raise the disabled flag
 * @readonly       => this parameter raise the readonly flag
 * @height         => the height of the widget, 100% as default
 * @scroll         => the widget uses its own scroll, true as default, use false to allow that
 *                    the dropdowns of the cells are shown outside of the widget
 * @color          => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @data           => 2D array with the data of the spreadsheet
 * @numcols        => number of cols used when data is void, the columns or 26 as default
 * @numrows        => number of rows used when data is void, the rows or 20 as default
 * @autoWidth      => computes the width of each col using its contents
 * @fitWidth       => adjusts the width of the cols to use all the width of the widget
 * @rowHeaders     => shows the headers of the rows, true as default
 * @rowHeaderWidth => the width of the headers of the rows, 50 as default
 * @columns        => the columns specification passed to the library
 * @rows           => the rows specification passed to the library
 * @cells          => array of cells, each cell contains the col and the row, and can contain
 *                    readOnly to protect the cell, color to paint the cell using a subtle color,
 *                    strong to use the intense version of the color and wrap to break the long
 *                    words, the className attribute is not allowed
 * @minSpareRows   => number of void rows added at the end of the data
 * @minSpareCols   => number of void cols added at the end of the data
 * @onload         => the function executed when the spreadsheet is loaded
 * @onchange       => the function executed when some cell is changed
 * @onselection    => the function executed when some cells are selected
 *
 * Notes:
 *
 * The set_col_visible function of the input allows to show or hide a column using its position,
 * the hidden columns are not used by the fitWidth feature to compute the widths of the columns.
 */
saltos.material.__field.jspreadsheet = field => {
    saltos.core.check_params(field, ['id', 'class', 'data', 'required', 'disabled', 'readonly', 'columns',
                                     'rows', 'color', 'height', 'shadow', 'rounded', 'numcols', 'numrows',
                                     'autoWidth', 'fitWidth', 'rowHeaders', 'rowHeaderWidth', 'cells',
                                     'minSpareRows', 'minSpareCols', 'onload', 'onchange', 'onselection',
                                     'scroll']);
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    let border = ['md-outline'];
    if (field.color === 'none') {
        border = ['border-0'];
    }
    let height = '100%';
    if (field.height !== '') {
        height = field.height;
    }
    let shadow = 'md-flat';
    if (field.shadow !== '') {
        shadow = field.shadow;
    }
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let obj = saltos.core.html(`
        <div>
            <div></div>
        </div>
    `);
    obj.prepend(saltos.material.__field.hidden(saltos.core.copy_object(field)));
    // data parameters
    const input = obj.querySelector('input');
    let numcols = 26;
    if (field.numcols !== '') {
        numcols = parseInt(field.numcols, 10);
    }
    let numrows = 20;
    if (field.numrows !== '') {
        numrows = parseInt(field.numrows, 10);
    }
    // The void sheet uses the size of the columns and rows when they are defined, otherwise
    // the data received later is padded to the default size
    if (field.numcols === '' && Array.isArray(field.columns) && field.columns.length) {
        numcols = field.columns.length;
    }
    const fixed_rows = field.numrows === '' && Array.isArray(field.rows) && field.rows.length > 0;
    if (fixed_rows) {
        numrows = field.rows.length;
    }
    // An empty data is painted as the void sheet, jspreadsheet fails with an empty matrix, and
    // the sheets with defined rows keep all their rows when the data has less rows, as an
    // autosaved data without its last void row
    const _data_helper = data => {
        if (data === '' || (Array.isArray(data) && !data.length)) {
            return [...Array(numrows)].map(e => Array(numcols));
        }
        const copy = saltos.core.copy_object(data);
        if (fixed_rows && Array.isArray(copy)) {
            while (copy.length < numrows) {
                copy.push(Array(numcols));
            }
        }
        return copy;
    };
    input.saltos.data = _data_helper(field.data);
    // jspreadsheet parameters
    let minSpareRows = 0;
    if (field.minSpareRows !== '') {
        minSpareRows = field.minSpareRows;
    }
    let minSpareCols = 0;
    if (field.minSpareCols !== '') {
        minSpareCols = field.minSpareCols;
    }
    let autoWidth = false;
    if (field.autoWidth !== '') {
        autoWidth = saltos.core.eval_bool(field.autoWidth);
    }
    let fitWidth = false;
    if (field.fitWidth !== '') {
        fitWidth = saltos.core.eval_bool(field.fitWidth);
    }
    let rowHeaders = true;
    if (field.rowHeaders !== '') {
        rowHeaders = saltos.core.eval_bool(field.rowHeaders);
    }
    let rowHeaderWidth = 50;
    if (field.rowHeaderWidth !== '') {
        rowHeaderWidth = field.rowHeaderWidth;
    }
    const element = obj.querySelector('div');
    // Add the placeholder
    const placeholder = saltos.material.__field.placeholder({
        color: color,
    });
    obj.append(placeholder);

    // Define auto_width helper
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const style = window.getComputedStyle(document.body);
    ctx.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
    input.saltos.ctx = ctx;

    // The columns hidden by the set_col_visible feature, the library only hides the cells that
    // exists when the column is hidden, and this helper must be used when new cells are created
    const hidden_cols = new Set();
    const _hidden_cols_helper = () => {
        if (hidden_cols.size) {
            input.saltos.jspreadsheet[0].hideColumn([...hidden_cols]);
        }
    };

    const _autoWidth_helper = index => {
        if (saltos.core.is_number(index)) {
            let maxwidth = 50;
            for (let j = 0; j < input.saltos.data.length; j++) {
                const text = String(input.saltos.data[j][index]);
                const width = input.saltos.ctx.measureText(text).width + 10;
                maxwidth = Math.max(maxwidth, width);
            }
            input.saltos.jspreadsheet[0].setWidth(index, maxwidth);
            return;
        }
        let total = 0;
        if ('0' in input.saltos.data) {
            total = input.saltos.data[0].length;
        }
        for (let i = 0; i < total; i++) {
            let maxwidth = 50;
            for (let j = 0; j < input.saltos.data.length; j++) {
                const text = String(input.saltos.data[j][i]);
                const width = input.saltos.ctx.measureText(text).width + 10;
                maxwidth = Math.max(maxwidth, width);
            }
            input.saltos.jspreadsheet[0].setWidth(i, maxwidth);
        }
    };

    const _fitWidth_helper = () => {
        const content = input.saltos.jspreadsheet[0].content;
        let width = content.parentElement.offsetWidth - 3;
        if (rowHeaders) {
            width -= content.querySelector('table col').width;
        }

        let total = 0;
        if ('0' in input.saltos.data) {
            total = input.saltos.data[0].length;
        }

        const columns = input.saltos.jspreadsheet[0].getConfig().columns;
        for (let i = 0; i < total; i++) {
            if (!('originalWidth' in columns[i])) {
                columns[i].originalWidth = columns[i].width;
                continue;
            }
        }

        const hiddens = [];
        const widths1 = [];
        for (let i = 0; i < total; i++) {
            if (columns[i].type === 'hidden' || hidden_cols.has(i)) {
                hiddens.push(i);
                continue;
            }
            if (columns[i].originalWidth && !String(columns[i].originalWidth).endsWith('%')) {
                widths1.push(parseFloat(columns[i].originalWidth, 10));
            }
        }

        const sum = (array) => array.reduce((acc, val) => acc + val, 0);

        const width2 = width - sum(widths1);
        const widths2 = [];
        for (let i = 0; i < total; i++) {
            if (hiddens.includes(i)) {
                continue;
            }
            if (columns[i].originalWidth && String(columns[i].originalWidth).endsWith('%')) {
                widths2.push(width2 * parseFloat(columns[i].originalWidth, 10) * 0.01);
            }
        }

        const width3 = (width - sum(widths1) - sum(widths2)) /
            (total - hiddens.length - widths1.length - widths2.length);

        for (let i = 0; i < total; i++) {
            if (hiddens.includes(i)) {
                continue;
            }
            if (columns[i].originalWidth && !String(columns[i].originalWidth).endsWith('%')) {
                continue;
            }
            if (columns[i].originalWidth && String(columns[i].originalWidth).endsWith('%')) {
                input.saltos.jspreadsheet[0].setWidth(i, widths2.shift());
                continue;
            }
            input.saltos.jspreadsheet[0].setWidth(i, width3);
        }
    };

    // Apply the cells, each cell contains the col and the row, and can contain readOnly to
    // protect the cell, color to paint the cell using a subtle color, strong to use the
    // intense version of the color and wrap to break the long words
    const _cells_helper = cells => {
        for (const i in cells) {
            const cell = cells[i];
            const coord = input.saltos.jspreadsheet[0].getCellFromCoords(cell.col, cell.row);
            delete cell.col;
            delete cell.row;
            if ('className' in cell) {
                throw new Error('ClassName is not allowed in a cell, ' +
                    'use the color, strong and wrap attributes');
            }
            if ('readOnly' in cell) {
                input.saltos.jspreadsheet[0].setReadOnly(coord, true);
                coord.classList.remove('jss_dropdown');
            }
            if ('color' in cell) {
                saltos.material.__check_color(cell.color);
                if (saltos.core.eval_bool(cell.strong)) {
                    coord.classList.add(`bg-${cell.color}`, `text-on-${cell.color}`);
                } else {
                    coord.classList.add(`bg-${cell.color}-container`, `text-on-${cell.color}-container`);
                }
            }
            if (saltos.core.eval_bool(cell.wrap)) {
                coord.classList.add('text-break');
            }
        }
    };

    // Continue
    saltos.core.require([
        'lib/jspreadsheet/jspreadsheet.min.css',
        'lib/jspreadsheet/jspreadsheet.themes.min.css',
        'lib/jspreadsheet/jspreadsheet.min.js',
        'lib/jsuites/jsuites.min.css',
        'lib/jsuites/jsuites.min.js',
    ], () => {
        placeholder.remove();
        element.parentElement.classList.add('md-field', 'p-0', 'md-spreadsheet-box');
        element.parentElement.classList.add(shadow, rounded, ...border);
        element.parentElement.style.height = height;
        if (field.scroll === '' || saltos.core.eval_bool(field.scroll)) {
            element.parentElement.style.overflow = 'auto';
        }
        const _jspreadsheet = jspreadsheet(element, {
            tabs: false,
            toolbar: false,
            parseFormulas: false,
            worksheets: [{
                data: input.saltos.data,
                minSpareRows: minSpareRows,
                minSpareCols: minSpareCols,
                //tableHeight: height,
                tableOverflow: false,
                columnResize: false,
                columnSorting: false,
                allowComments: false,
                defaultColAlign: 'left',
                //allowDeleteColumn: false,
                rowResize: false,
                allowDeleteRow: false,
                allowManualInsertColumn: false,
                columns: (() => {
                    return field.columns;
                })(),
                rows: (() => {
                    return field.rows;
                })(),
            }],
            contextMenu: () => {
                return false;
            },
            onload: instance => {
                const content = input.saltos.jspreadsheet[0].content;
                content.querySelectorAll('table thead td').forEach(item => {
                    if ('textAlign' in item.style) {
                        item.style.textAlign = 'center';
                    }
                });
                if (!rowHeaders) {
                    content.querySelector('table col').width = 0;
                } else if (rowHeaderWidth) {
                    content.querySelector('table col').width = rowHeaderWidth;
                }
                if (autoWidth) {
                    _autoWidth_helper();
                }
                if (fitWidth) {
                    _fitWidth_helper();
                }
                if (field.cells) {
                    _cells_helper(field.cells);
                }
                if (typeof field.onload === 'function') {
                    field.onload(instance);
                }
            },
            onchange: (instance, cell, x, y, value) => {
                if (autoWidth) {
                    _autoWidth_helper(x);
                }
                if (typeof field.onchange === 'function') {
                    field.onchange(instance, cell, x, y, value);
                }
            },
            oninsertrow: instance => {
                _hidden_cols_helper();
            },
            onselection: function(instance, x1, y1, x2, y2) {
                if (typeof field.onselection === 'function') {
                    field.onselection(instance, x1, y1, x2, y2);
                }
            }
        });
        input.saltos.jspreadsheet = _jspreadsheet;
        saltos.core.on_destroy(input, () => {
            const spreadsheet = element.spreadsheet;
            if (!spreadsheet) {
                return;
            }
            if (jspreadsheet.current && jspreadsheet.current.parent === spreadsheet) {
                jspreadsheet.current = null;
            }
            // jsuites adds a window listener that retains the context menu, this cuts the
            // references from the menu to the spreadsheet
            spreadsheet.contextMenu.contextmenu.options = {};
            spreadsheet.contextMenu.remove();
            jspreadsheet.destroy(element);
        });
        if (fitWidth) {
            const resizeObserver = new ResizeObserver(() => {
                if (input.saltos.jspreadsheet && input.saltos.jspreadsheet[0]) {
                    window.requestAnimationFrame(() => {
                        _fitWidth_helper();
                    });
                }
            });
            resizeObserver.observe(element.parentElement);
            input._resizeObserver = resizeObserver;
        }
        // Apply the last values received while the instance was not ready
        const value = {};
        if ('pending_data' in input.saltos) {
            value.data = input.saltos.pending_data;
            delete input.saltos.pending_data;
        }
        if ('pending_cells' in input.saltos) {
            value.cells = input.saltos.pending_cells;
            delete input.saltos.pending_cells;
        }
        if (Object.keys(value).length) {
            input.saltos.set_value(value);
        }
        if ('pending_disabled' in input.saltos) {
            const bool = input.saltos.pending_disabled;
            delete input.saltos.pending_disabled;
            input.saltos.set_disabled(bool);
        }
        if ('pending_readonly' in input.saltos) {
            const bool = input.saltos.pending_readonly;
            delete input.saltos.pending_readonly;
            input.saltos.set_readonly(bool);
        }
        if ('pending_cols' in input.saltos) {
            const cols = input.saltos.pending_cols;
            delete input.saltos.pending_cols;
            for (const col in cols) {
                input.saltos.set_col_visible(parseInt(col, 10), cols[col]);
            }
        }
    });

    // Program the check_required feature
    input.saltos.check_required = () => ({
        value: input.saltos.data.join().replaceAll(',', ''),
        color: input.parentElement,
        focus: input,
    });
    // Program the disabled and readonly features, in both cases the cells are readonly and the
    // disabled spreadsheet is also dimmed
    let disabled = false;
    let readonly = false;
    const apply_state = () => {
        const rows = input.saltos.data.length;
        const cols = input.saltos.data[0] ? input.saltos.data[0].length : 0;
        for (let y = 0; y < rows; y++) {
            for (let x = 0; x < cols; x++) {
                const coord = input.saltos.jspreadsheet[0].getCellFromCoords(x, y);
                input.saltos.jspreadsheet[0].setReadOnly(coord, disabled || readonly);
            }
        }
        input.parentElement.classList.toggle('md-disabled', disabled);
        input.parentElement.classList.toggle('md-readonly', readonly && !disabled);
    };
    input.saltos.set_disabled = bool => {
        // Only the last value is stored until the instance is ready
        if (!('jspreadsheet' in input.saltos)) {
            input.saltos.pending_disabled = bool;
            return;
        }
        disabled = bool;
        apply_state();
    };
    input.saltos.set_readonly = bool => {
        // Only the last value is stored until the instance is ready
        if (!('jspreadsheet' in input.saltos)) {
            input.saltos.pending_readonly = bool;
            return;
        }
        readonly = bool;
        apply_state();
    };
    if (saltos.core.eval_bool(field.disabled)) {
        input.saltos.set_disabled(true);
    }
    if (saltos.core.eval_bool(field.readonly)) {
        input.saltos.set_readonly(true);
    }

    // Program the old_value and get_data features
    input.saltos.old_value = field.data;
    // The jspreadsheet changes in place the void cells to '', and for this reason, the
    // null and undefined cells are normalized to '' in a copy of both matrices
    const _void_helper = data => {
        if (!Array.isArray(data)) {
            return data;
        }
        return data.map(row => {
            if (!Array.isArray(row)) {
                return row;
            }
            return Array.from(row, item => [null, undefined].includes(item) ? '' : item);
        });
    };
    input.saltos.get_data = () => {
        const val = _void_helper(input.saltos.data);
        const old = _void_helper(input.saltos.old_value);
        // The last void row is the spare row of the free sheets, the sheets with defined rows
        // keep it because it is the row of the last header
        if (!fixed_rows && val.length > 0 && val.at(-1).every(item => item === '')) {
            val.pop();
        }
        return [val, old];
    };
    // Program the set_col_visible feature, that shows or hides the column using its position
    input.saltos.set_col_visible = (col, bool) => {
        // Only the last value of each column is stored until the instance is ready
        if (!('jspreadsheet' in input.saltos)) {
            if (!('pending_cols' in input.saltos)) {
                input.saltos.pending_cols = {};
            }
            input.saltos.pending_cols[col] = bool;
            return;
        }
        if (bool) {
            hidden_cols.delete(col);
            input.saltos.jspreadsheet[0].showColumn(col);
        } else {
            hidden_cols.add(col);
            input.saltos.jspreadsheet[0].hideColumn(col);
        }
        if (fitWidth) {
            _fitWidth_helper();
        }
    };
    // Program the set_value in the input first
    input.saltos.set_value = value => {
        // Only the last data and cells are stored until the instance is ready
        if (!('jspreadsheet' in input.saltos)) {
            if (Array.isArray(value)) {
                input.saltos.pending_data = value;
            } else {
                if ('data' in value) {
                    input.saltos.pending_data = value.data;
                }
                if ('cells' in value) {
                    input.saltos.pending_cells = value.cells;
                }
            }
            return;
        }
        if (Array.isArray(value)) {
            input.saltos.data = _data_helper(value);
            input.saltos.jspreadsheet[0].setData(input.saltos.data);
            _hidden_cols_helper();
        } else {
            if ('data' in value) {
                input.saltos.data = _data_helper(value.data);
                input.saltos.jspreadsheet[0].setData(input.saltos.data);
                _hidden_cols_helper();
            }
            if ('cells' in value) {
                _cells_helper(value.cells);
            }
        }
        if (autoWidth) {
            _autoWidth_helper();
        }
    };

    // Some fixes
    obj.append(saltos.core.html(`
        <style>
            .jss_content {
                padding-right: 0;
                padding-bottom: 0;
            }
        </style>
    `));
    obj = saltos.material.__label_combine(field, obj);
    return obj;
};
