/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2027 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

'use strict';

/**
 * Material themes module
 *
 * This file contains the color modes and the themes of the Material render, the colors of each
 * theme are the color roles defined in css/material/themes.css, selected by the data-md-theme
 * and data-md-mode attributes of the html element
 */

/**
 * Window match media
 *
 * This function returns an object intended to monitorize the color mode of the system
 */
saltos.material.window_match_media = window.matchMedia('(prefers-color-scheme: dark)');

/**
 * Set data mode
 *
 * Set the color mode for the render and its widgets.
 */
saltos.material.set_data_mode = e => {
    document.documentElement.dataset.mdMode = e.matches ? 'dark' : '';
    saltos.material.__theme_color();
};

/**
 * Theme color helper
 *
 * This function sets the theme-color meta of the page to the background of the top bar of the
 * current theme and mode, so the browsers and the installed app paint their bars with the same
 * color, the meta of the page and the manifest contain the color of the default theme
 */
saltos.material.__theme_color = () => {
    const meta = document.querySelector('meta[name="theme-color"]');
    if (!meta) {
        return;
    }
    const style = getComputedStyle(document.documentElement);
    const color = style.getPropertyValue('--md-sys-color-surface-container-low').trim();
    if (color !== '') {
        meta.setAttribute('content', color);
    }
};

/**
 * Check color mode
 *
 * This function checks the color mode
 *
 * @mode => Can be auto, light or dark
 */
saltos.material.check_mode = mode => {
    const modes = ['auto', 'light', 'dark'];
    return modes.includes(mode);
};

/**
 * Set color mode
 *
 * This function sets the color mode
 *
 * @mode => Can be auto, light or dark
 */
saltos.material.set_mode = mode => {
    if (!saltos.material.check_mode(mode)) {
        throw new Error(`Color mode ${mode} not found`);
    }
    saltos.material.window_match_media.removeEventListener(
        'change', saltos.material.set_data_mode);
    switch (mode) {
        case 'auto':
            saltos.material.set_data_mode(saltos.material.window_match_media);
            saltos.material.window_match_media.addEventListener(
                'change', saltos.material.set_data_mode);
            break;
        case 'light':
            saltos.material.set_data_mode({matches: false});
            break;
        case 'dark':
            saltos.material.set_data_mode({matches: true});
            break;
    }
    saltos.storage.setItem('saltos.render.mode', mode);
};

/**
 * Get color mode
 *
 * Retrieve the color mode stored in the localStorage
 */
saltos.material.get_mode = () => {
    return saltos.storage.getItem('saltos.render.mode');
};

/**
 * Themes
 *
 * This array contains the themes of the render, the names are stored in the profile of the
 * users, the default theme is blue
 */
saltos.material.themes = [
    'black', 'blue', 'gray', 'lavender',
    'mahogany', 'mustard', 'rose', 'seafoam',
];

/**
 * Check theme
 *
 * This function checks the theme and returns its name, or a void string if not found
 *
 * @theme => Can be default or one of the themes
 */
saltos.material.check_theme = theme => {
    if (saltos.material.themes.includes(theme)) {
        return theme;
    }
    return '';
};

/**
 * Get themes
 *
 * This function returns the themes offered to the user, as an array of objects with the label
 * and the value of each theme
 */
saltos.material.get_themes = () => {
    return saltos.material.themes.map(item => ({
        label: item.charAt(0).toUpperCase() + item.slice(1),
        value: item,
    }));
};

/**
 * Set theme
 *
 * This function sets the theme, the void or unknown themes use the default theme of the render
 *
 * @theme => Can be default or one of the themes
 */
saltos.material.set_theme = theme => {
    if (saltos.material.check_theme(theme) === '') {
        theme = 'blue';
    }
    document.documentElement.dataset.mdTheme = theme;
    saltos.material.__theme_color();
    saltos.storage.setItem('saltos.render.theme', theme);
};

/**
 * Get theme
 *
 * Retrieve the theme stored in the localStorage
 */
saltos.material.get_theme = () => {
    return saltos.storage.getItem('saltos.render.theme');
};
