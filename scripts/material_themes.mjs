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

/**
 * Material themes generator
 *
 * This script generates the color roles of the Material render for each theme, in light and
 * dark mode, using the tonal spot variant (the default of Material 3) with soft seeds whose
 * hues are at least 30 degrees away from each other (lavender, rose, mahogany, mustard and
 * seafoam), black and gray use the monochrome and neutral variants, and the blue theme uses
 * a fixed palette, the output is the contents of the code/web/css/material/themes.css file,
 * the colors follow the color system of the Material Design 3 guidelines of Google and are
 * computed with the material-color-utilities library (Apache-2.0), only used here and not
 * distributed:
 *
 * npm install @material/material-color-utilities@0.3.0
 * node scripts/material_themes.mjs > code/web/css/material/themes.css
 */

import {
    argbFromHex,
    hexFromArgb,
    Hct,
    SchemeTonalSpot,
    SchemeMonochrome,
    SchemeNeutral,
    MaterialDynamicColors,
    customColor,
} from '@material/material-color-utilities';

const seeds = {
    blue: '#0d6efd',
    black: '#212529',
    gray: '#6c757d',
    lavender: '#c0addf',
    mahogany: '#583529',
    mustard: '#ead171',
    rose: '#e9b7c6',
    seafoam: '#8ad1d4',
};

const schemes = {
    black: SchemeMonochrome,
    gray: SchemeNeutral,
};

// The blue theme uses a fixed palette instead of a generated one, the roles not defined here are
// generated from the seed
const fixed = {
    blue: {
        light: {
            primary: '#0b57d0',
            onPrimary: '#ffffff',
            primaryContainer: '#d3e3fd',
            onPrimaryContainer: '#041e49',
            secondary: '#00639b',
            onSecondary: '#ffffff',
            secondaryContainer: '#c2e7ff',
            onSecondaryContainer: '#001d35',
            tertiary: '#146c2e',
            onTertiary: '#ffffff',
            tertiaryContainer: '#c4eed0',
            onTertiaryContainer: '#072711',
            error: '#b3261e',
            onError: '#ffffff',
            errorContainer: '#f9dedc',
            onErrorContainer: '#410e0b',
            surface: '#ffffff',
            onSurface: '#1f1f1f',
            surfaceVariant: '#e1e3e1',
            onSurfaceVariant: '#444746',
            surfaceContainerLowest: '#ffffff',
            surfaceContainerLow: '#f8fafd',
            surfaceContainer: '#f0f4f9',
            surfaceContainerHigh: '#e9eef6',
            surfaceContainerHighest: '#dde3ea',
            surfaceDim: '#d3dbe5',
            surfaceBright: '#ffffff',
            inverseSurface: '#303030',
            inverseOnSurface: '#f2f2f2',
            inversePrimary: '#a8c7fa',
            outline: '#747775',
            outlineVariant: '#c4c7c5',
        },
        dark: {
            primary: '#a8c7fa',
            onPrimary: '#062e6f',
            primaryContainer: '#0842a0',
            onPrimaryContainer: '#d3e3fd',
            secondary: '#7fcfff',
            onSecondary: '#003355',
            secondaryContainer: '#004a77',
            onSecondaryContainer: '#c2e7ff',
            tertiary: '#6dd58c',
            onTertiary: '#0a3818',
            tertiaryContainer: '#0f5223',
            onTertiaryContainer: '#c4eed0',
            error: '#f2b8b5',
            onError: '#601410',
            errorContainer: '#8c1d18',
            onErrorContainer: '#f9dedc',
            surface: '#131314',
            onSurface: '#e3e3e3',
            surfaceVariant: '#444746',
            onSurfaceVariant: '#c4c7c5',
            surfaceContainerLowest: '#0e0e0e',
            surfaceContainerLow: '#1b1b1b',
            surfaceContainer: '#1e1f20',
            surfaceContainerHigh: '#282a2c',
            surfaceContainerHighest: '#333537',
            surfaceDim: '#131314',
            surfaceBright: '#37393b',
            inverseSurface: '#e3e3e3',
            inverseOnSurface: '#303030',
            inversePrimary: '#0b57d0',
            outline: '#8e918f',
            outlineVariant: '#444746',
        },
    },
};

const customs = {
    success: '#198754',
    warning: '#e8a200',
    info: '#0b7fab',
};

const roles = [
    'primary', 'onPrimary', 'primaryContainer', 'onPrimaryContainer',
    'secondary', 'onSecondary', 'secondaryContainer', 'onSecondaryContainer',
    'tertiary', 'onTertiary', 'tertiaryContainer', 'onTertiaryContainer',
    'error', 'onError', 'errorContainer', 'onErrorContainer',
    'surface', 'onSurface', 'surfaceVariant', 'onSurfaceVariant',
    'surfaceContainerLowest', 'surfaceContainerLow', 'surfaceContainer',
    'surfaceContainerHigh', 'surfaceContainerHighest', 'surfaceDim', 'surfaceBright',
    'inverseSurface', 'inverseOnSurface', 'inversePrimary',
    'outline', 'outlineVariant', 'shadow', 'scrim',
];

const kebab = str => str.replace(/[A-Z]/g, char => '-' + char.toLowerCase());

const block = (selector, name, dark) => {
    const seed = argbFromHex(seeds[name]);
    const Scheme = schemes[name] || SchemeTonalSpot;
    const scheme = new Scheme(Hct.fromInt(seed), dark, 0);
    let css = `${selector} {\n`;
    const palette = name in fixed ? fixed[name][dark ? 'dark' : 'light'] : {};
    for (const role of roles) {
        const color = role in palette ? palette[role] : hexFromArgb(MaterialDynamicColors[role].getArgb(scheme));
        css += `    --md-sys-color-${kebab(role)}: ${color};\n`;
    }
    for (const key in customs) {
        const custom = customColor(seed, {
            name: key,
            value: argbFromHex(customs[key]),
            blend: true,
        });
        const group = dark ? custom.dark : custom.light;
        css += `    --md-sys-color-${key}: ${hexFromArgb(group.color)};\n`;
        css += `    --md-sys-color-on-${key}: ${hexFromArgb(group.onColor)};\n`;
        css += `    --md-sys-color-${key}-container: ${hexFromArgb(group.colorContainer)};\n`;
        css += `    --md-sys-color-on-${key}-container: ${hexFromArgb(group.onColorContainer)};\n`;
    }
    return css + '}\n';
};

// The header of the generated file
const header = [
    '/**',
    ' *  ____        _ _    ___  ____  _  _',
    ' * / ___|  __ _| | |_ / _ \\/ ___|| || |',
    ' * \\___ \\ / _` | | __| | | \\___ \\| || |_',
    ' *  ___) | (_| | | |_| |_| |___) |__   _|',
    ' * |____/ \\__,_|_|\\__|\\___/|____/   |_|',
    ' *',
    ' * SaltOS: Framework to develop Rich Internet Applications',
    ' * Copyright (c) 2007-2027 Josep Sanz Campderrós',
    ' * SPDX-License-Identifier: MIT',
    ' * Licensed under the MIT License.',
    ' * See the LICENSE file in the project root for full license information.',
    ' */',
].join('\n') + '\n\n';

// The default theme (blue) goes first to allow the other themes to override it
let output = header + '/* Generated by scripts/material_themes.mjs using material-color-utilities (Apache-2.0), ' +
    'do not edit */\n';
for (const name in seeds) {
    const light = name === 'blue' ? `:root,\n[data-md-theme="${name}"]` : `[data-md-theme="${name}"]`;
    const dark = name === 'blue' ?
        `[data-md-mode="dark"],\n[data-md-mode="dark"][data-md-theme="${name}"]` :
        `[data-md-mode="dark"][data-md-theme="${name}"]`;
    output += '\n' + block(light, name, false) + '\n' + block(dark, name, true);
}
process.stdout.write(output);
