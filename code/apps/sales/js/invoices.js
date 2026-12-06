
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
 * Invoices application
 *
 * This application provides core functionalities for managing invoices, including creating,
 * editing, viewing, and exporting invoices in PDF format.
 */

/**
 * Main object
 *
 * This object contains all SaltOS code related to invoice operations.
 */
saltos.invoices = {};

/**
 * Lines columns
 *
 * This object defines the position of each column in the lines matrix, the tax and the
 * withholding columns are always present in the matrix but are hidden when the mode
 * defined by the company is not by line, the product column is always hidden.
 */
saltos.invoices.cols = {
    description: 0,
    quantity: 1,
    price: 2,
    discount: 3,
    tax: 4,
    withholding: 5,
    total: 6,
    product: 7,
};

/**
 * Types
 *
 * This object defines the value used by each type in the taxes master, the modes defined
 * by the company for each type can be 0 (not used), 1 (one by document) or 2 (by line).
 */
saltos.invoices.types = {
    tax: 0,
    withholding: 1,
};

/**
 * Handle and recalculate invoice line totals and tax breakdowns after user edits.
 *
 * This function is triggered after the user modifies any cell in the "lines" matrix
 * (invoice lines). It performs the following operations:
 *
 * - Removes the product of the line when the user changes its description, because the
 *   description can be moved to other lines and the product must not follow it.
 * - Validates and normalizes quantity, price, and discount values:
 *     - Ensures quantity, price and discount are numeric.
 *     - Defaults discount to 0 if empty but qty and price are valid.
 * - Sets the tax and the withholding of the new lines:
 *     - Uses the value of the document select when the mode is one by document.
 *     - Uses the value of the default register when the mode is by line.
 *     - The lines that already have a total are never modified.
 * - Calculates the line total as: `qty × price × (1 - discount%)`, rounded to 2 decimals.
 * - Updates the lines grid to reflect computed values.
 * - Recomputes the taxes matrix:
 *     - Aggregates taxable bases per type (tax or withholding) and value.
 *     - Computes the amount for each group: `base × (value% / 100)`.
 * - Rounds all results to 2 decimals and updates the taxes grid.
 * - Computes the totals matrix:
 *     - `subtotal` = sum of all line totals
 *     - `tax` = sum of all tax amounts
 *     - `withholding` = sum of all withholding amounts
 *     - `total` = subtotal + tax - withholding
 *     - Results are rounded and shown in the totals grid.
 *
 * @instance => The spreadsheet instance that triggers the change
 * @cell     => The cell that has changed
 * @x        => The column of the cell
 * @y        => The row of the cell
 * @value    => The new value of the cell
 */
saltos.invoices.onchange = (instance, cell, x, y, value) => {
    const cols = saltos.invoices.cols;
    const types = saltos.invoices.types;
    const modes = saltos.invoices.get_modes();
    const alltaxes = document.getElementById('alltaxes').saltos.data;

    // Prepare the defaults used by the new lines
    const defaults = {};
    for (const type in types) {
        defaults[type] = null;
        if (modes[type] === 1) {
            const obj = document.getElementById(`${type}_document`);
            if (obj && saltos.core.is_number(obj.value)) {
                defaults[type] = parseFloat(obj.value);
            }
        }
        if (modes[type] === 2) {
            const temp = alltaxes.find(row => row.type === types[type] && row.default);
            if (temp) {
                defaults[type] = temp.value;
            }
        }
    }

    // Check, validate and compute the lines matrix
    const lines = document.getElementById('lines').saltos.data;
    if (parseInt(x, 10) === cols.description && y in lines) {
        lines[y][cols.product] = null;
    }
    for (const i in lines) {
        const line = lines[i];
        // Prepare quantity
        if (!saltos.core.is_number(line[cols.quantity])) {
            line[cols.total] = null;
            continue;
        }
        line[cols.quantity] = parseFloat(line[cols.quantity]);
        // Prepare price
        if (!saltos.core.is_number(line[cols.price])) {
            line[cols.total] = null;
            continue;
        }
        line[cols.price] = parseFloat(line[cols.price]);
        // Prepare discount
        if (!saltos.core.is_number(line[cols.discount])) {
            line[cols.discount] = 0;
        }
        line[cols.discount] = parseFloat(line[cols.discount]);
        // Prepare tax and withholding (for next step when compute the taxes matrix)
        const isnew = !saltos.core.is_number(line[cols.total]);
        for (const type in types) {
            const col = cols[type];
            if (isnew && !saltos.core.is_number(line[col])) {
                line[col] = defaults[type];
            }
            if (!saltos.core.is_number(line[col])) {
                line[col] = null;
                continue;
            }
            line[col] = parseFloat(line[col]);
        }
        // Computes the total for this line
        line[cols.total] = line[cols.quantity] * line[cols.price] * (1 - line[cols.discount] / 100);
        // Round using two decimals
        line[cols.total] = Math.round(line[cols.total] * 100) / 100;
    }
    // Update the entire matrix
    document.getElementById('lines').saltos.set_value(lines);

    // Compute the taxes matrix
    const taxes = {};
    const labels = {
        tax: T('Tax'),
        withholding: T('Withholding'),
    };
    let found = false;
    let subtotal = 0;
    // Create the taxes structure by type and value and compute all bases
    for (const i in lines) {
        const line = lines[i];
        const base = line[cols.total];
        if (!saltos.core.is_number(base)) {
            continue;
        }
        found = true;
        subtotal += base;
        for (const type in types) {
            const val = line[cols[type]];
            if (!saltos.core.is_number(val)) {
                continue;
            }
            const key = `${type}:${val}`;
            if (!(key in taxes)) {
                const temp = alltaxes.find(row => row.type === types[type] && row.value === val);
                taxes[key] = {
                    type: type,
                    value: val,
                    name: temp ? temp.name : `${val}%`,
                    base: 0,
                    total: 0,
                };
            }
            taxes[key].base += base;
        }
    }
    // Apply each value to each base and round using two decimals
    for (const i in taxes) {
        taxes[i].total = Math.round(taxes[i].base * taxes[i].value) / 100;
        taxes[i].base = Math.round(taxes[i].base * 100) / 100;
    }
    // Sort by type and value and update the entire matrix
    const rows = Object.values(taxes).sort((a, b) => {
        if (a.type !== b.type) {
            return a.type === 'tax' ? -1 : 1;
        }
        return a.value - b.value;
    }).map(row => [labels[row.type], row.name, row.base, row.total]);
    // The taxes box is hidden when the taxes and the withholdings are not used
    document.getElementById('taxes').saltos.set_value(rows.length ? rows : [[null, null, null, null]]);

    // Compute the totals matrix
    const totals = {
        subtotal: subtotal,
        tax: 0,
        withholding: 0,
        total: 0,
    };
    for (const i in taxes) {
        totals[taxes[i].type] += taxes[i].total;
    }
    totals.total = totals.subtotal + totals.tax - totals.withholding;
    // Round using two decimals
    for (const i in totals) {
        totals[i] = Math.round(totals[i] * 100) / 100;
    }
    // Update the entire matrix
    let row = [null, null, null, null];
    if (found) {
        row = [totals.subtotal, totals.tax, totals.withholding, totals.total];
    }
    document.getElementById('totals').saltos.set_value([row]);
};

/**
 * Apply the tax or the withholding of the document to all lines
 *
 * This function is triggered when the user changes the select used by the one by document
 * mode, it copies the selected value to all computed lines and recalculates the taxes
 * and the totals, this allow to use the same structure of data for all modes.
 *
 * @type => The type of the select that has changed, can be tax or withholding
 */
saltos.invoices.onselect = type => {
    const cols = saltos.invoices.cols;
    const value = document.getElementById(`${type}_document`).value;
    const lines = document.getElementById('lines').saltos.data;
    for (const i in lines) {
        const line = lines[i];
        if (!saltos.core.is_number(line[cols.total])) {
            continue;
        }
        line[cols[type]] = saltos.core.is_number(value) ? parseFloat(value) : null;
    }
    document.getElementById('lines').saltos.set_value(lines);
    saltos.invoices.onchange();
};

/**
 * Get modes
 *
 * This function returns the modes of the company used by the document, the tax and the
 * withholding modes can be 0 (not used), 1 (one by document) or 2 (by line), the modes
 * are read from the selected company, and the modes sent with the data of the document
 * are used when the company is not found in the active companies.
 */
saltos.invoices.get_modes = () => {
    const id = parseInt(document.getElementById('company_id').value, 10);
    const company = document.getElementById('allcompanies').saltos.data.find(row => row.id === id);
    const modes = {};
    for (const type in saltos.invoices.types) {
        if (company) {
            modes[type] = company[`${type}_mode`];
        } else {
            modes[type] = parseInt(document.getElementById(`${type}_mode`).value, 10) || 0;
        }
    }
    return modes;
};

/**
 * Apply modes
 *
 * This function shows or hides the parts of the form that depend on the modes of the company,
 * the layout contains all parts and this function adapts it to the modes of the document:
 *
 * - The select of each type is shown when the mode is one by document.
 * - The column of each type in the lines is shown when the mode is by line.
 * - The taxes box and the subtotal are shown when some type is used, otherwise the spacer is
 *   shown instead of the taxes box.
 * - The column of each type in the totals is shown when the type is used.
 */
saltos.invoices.apply_modes = () => {
    const cols = saltos.invoices.cols;
    const modes = saltos.invoices.get_modes();
    const lines = document.getElementById('lines');
    for (const type in saltos.invoices.types) {
        const select = document.getElementById(`${type}_document`);
        saltos.render.set_visible(saltos.render.get_wrapper(select), modes[type] === 1);
        lines.saltos.set_col_visible(cols[type], modes[type] === 2);
    }
    const used = modes.tax !== 0 || modes.withholding !== 0;
    const taxes = document.getElementById('taxes');
    saltos.render.set_visible(saltos.render.get_wrapper(taxes), used);
    const spacer = document.getElementById('taxes_spacer');
    saltos.render.set_visible(saltos.render.get_wrapper(spacer), !used);
    // The columns of the totals are subtotal, tax, withholding and total
    const totals = document.getElementById('totals');
    totals.saltos.set_col_visible(0, used);
    totals.saltos.set_col_visible(1, modes.tax !== 0);
    totals.saltos.set_col_visible(2, modes.withholding !== 0);
};

/**
 * Company selected
 *
 * This function is executed when the user selects the company of a new document, it adapts
 * the form to the modes of the company and the lines to the new modes: the values of the
 * types not used are removed, the values of the types used by document are replaced by the
 * value of the select, and the values of the types used by line are kept.
 */
saltos.invoices.oncompany = () => {
    saltos.invoices.apply_modes();
    const cols = saltos.invoices.cols;
    const modes = saltos.invoices.get_modes();
    const lines = document.getElementById('lines').saltos.data;
    for (const type in saltos.invoices.types) {
        if (modes[type] === 0) {
            for (const i in lines) {
                lines[i][cols[type]] = null;
            }
        }
    }
    document.getElementById('lines').saltos.set_value(lines);
    for (const type in saltos.invoices.types) {
        if (modes[type] === 1) {
            saltos.invoices.onselect(type);
        }
    }
    saltos.invoices.onchange();
};

/**
 * Lock company
 *
 * This function disables the select of the company when the document is edited, because the
 * company of a stored document can not be changed.
 */
saltos.invoices.lock = () => {
    document.getElementById('company_id').saltos.set_disabled(true);
};

/**
 * Product selected
 *
 * This function is executed when the user selects a product in the search field, it fills the
 * first empty line of the lines matrix with the data of the selected product (as returned by
 * the products search), and clears the search field to allow to select the next product:
 *
 * - The product, the description (name and code of the product), the quantity (one) and
 *   the price.
 * - The tax and the withholding of the product, only when the mode is by line, otherwise the
 *   defaults are used as in the lines written by the user.
 * - Finally, the taxes and the totals are recalculated.
 *
 * @id => the id of the search field
 */
saltos.invoices.onproduct = id => {
    const obj = document.getElementById(id);
    const option = obj.saltos.get_option();
    if (!option) {
        return;
    }
    obj.saltos.set_value('');
    const cols = saltos.invoices.cols;
    const types = saltos.invoices.types;
    const modes = saltos.invoices.get_modes();
    const alltaxes = document.getElementById('alltaxes').saltos.data;
    const lines = document.getElementById('lines').saltos.data;
    const line = lines.find(line => line.join('') === '');
    if (!line) {
        return;
    }
    line[cols.product] = parseInt(option.value, 10);
    line[cols.description] = option.label;
    line[cols.quantity] = 1;
    line[cols.price] = option.price;
    for (const type in types) {
        if (modes[type] !== 2) {
            continue;
        }
        const id = String(option[`${type}_id`]);
        const temp = alltaxes.find(row => row.type === types[type] && String(row.id) === id);
        if (temp) {
            line[cols[type]] = temp.value;
        }
    }
    document.getElementById('lines').saltos.set_value(lines);
    saltos.invoices.onchange();
};

/**
 * Actions
 *
 * These actions are the ones used by the layouts of this app
 */
saltos.actions.register('invoices.onchange', (arg, id, ...args) => saltos.invoices.onchange(...args));
saltos.actions.register('invoices.onselect', arg => saltos.invoices.onselect(arg));
saltos.actions.register('invoices.onproduct', (arg, id) => saltos.invoices.onproduct(id));
saltos.actions.register('invoices.modes', () => saltos.invoices.apply_modes());
saltos.actions.register('invoices.oncompany', () => saltos.invoices.oncompany());
saltos.actions.register('invoices.lock', () => saltos.invoices.lock());
