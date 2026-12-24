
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
 * @iframe      => id, src, srcdoc, height, label, color
 */

/**
 * Iframe constructor helper
 *
 * This function returns an iframe object, you can pass the follow arguments:
 *
 * @id     => the id used by the object
 * @src    => the value used as src parameter
 * @srcdoc => the value used as srcdoc parameter
 * @class  => internal use of the render, allow to add more classes to the default md-field
 * @height => the height used as style.minHeight parameter
 * @label  => this parameter is used as text for the label
 * @color  => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @invert => enable the invert feature in the widget contents
 *
 * Notes:
 *
 * This function allow to put contents in the srcdoc, as an extra feature, this content is
 * embedded with a doctype with html, head and body, includes the default saltos font and
 * to provide a security layer, this function creates an iframe with a sandbox and add to
 * the srcdoc a meta to configure the CSP that must apply to the contents
 *
 * To fix some issues with the iframe that adds some space between the bottom of the iframe
 * and the parent container, we must to add the d-block to convert it from inline to block
 */
saltos.material.__field.iframe = field => {
    saltos.core.check_params(field, ['src', 'srcdoc', 'id', 'class', 'invert',
                                     'height', 'color', 'shadow', 'rounded']);
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    let shadow = 'md-flat';
    if (field.shadow !== '') {
        shadow = field.shadow;
    }
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let border = 'md-outline';
    if (field.color === 'none') {
        border = 'border-0';
    }
    let obj = saltos.core.html(`
        <div class="md-field p-0 ${shadow} ${rounded} ${border}" style="line-height: 0">
            <iframe id="${field.id}" frameborder="0" class="${rounded} ${field.class} w-100"></iframe>
        </div>
    `);
    const element = obj.querySelector('iframe');
    element.saltos = {};
    if (field.src !== '') {
        element.src = field.src;
    }
    if (field.srcdoc !== '') {
        saltos.material.__iframe_sandbox(element, true);
        element.srcdoc = saltos.material.__iframe_srcdoc_helper(field.srcdoc);
    }
    if (field.height !== '') {
        element.style.minHeight = field.height;
    }
    // The documents of the same origin receive the theme and the color mode of the app, the
    // help pages use them to paint with the colors of the app
    const sync = () => {
        let doc = null;
        try {
            doc = element.contentDocument;
        } catch (error) {
            return;
        }
        if (doc && doc.documentElement) {
            ['mdTheme', 'mdMode'].forEach(key => {
                if (key in document.documentElement.dataset) {
                    doc.documentElement.dataset[key] = document.documentElement.dataset[key];
                }
            });
        }
    };
    const sync_observer = new MutationObserver(sync);
    sync_observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-md-theme', 'data-md-mode'],
    });
    saltos.core.on_destroy(element, () => {
        sync_observer.disconnect();
    });
    // When new load is detected
    element.addEventListener('load', event => {
        sync();
        // A document of other origin, as the error page of a blocked frame, is not accessible
        if (!element.contentDocument) {
            return;
        }
        // To prevent the infinite grow when the contents define a height relative to the iframe
        const body = element.contentWindow.document.body;
        if (body) {
            [body.parentNode, body].forEach(node => {
                node.style.setProperty('height', 'auto', 'important');
                node.style.setProperty('min-height', '0', 'important');
            });
        }
        // Program the resize that computes the height
        const resizeObserver = new ResizeObserver(entries => {
            requestAnimationFrame(() => {
                const doc = element.contentWindow &&
                            element.contentWindow.document &&
                            element.contentWindow.document.documentElement;
                if (doc) {
                    element.style.height = doc.offsetHeight + 'px';
                }
            });
        });
        resizeObserver.observe(element);
        // To open the links in a new window and prevent the same origin error
        element.contentWindow.document.querySelectorAll('a, area').forEach(link => {
            link.setAttribute('target', '_blank');
        });
        // To propagate the keydown event suck as escape key
        element.contentWindow.addEventListener('keydown', event => {
            window.dispatchEvent(new KeyboardEvent('keydown', {
                altKey: event.altKey,
                ctrlKey: event.ctrlKey,
                shiftKey: event.shiftKey,
                keyCode: event.keyCode,
            }));
        });
    });
    // Program the set_value in the input first
    element.saltos.set_value = value => {
        if (typeof value === 'object') {
            if ('src' in value) {
                saltos.material.__iframe_sandbox(element, false);
                element.src = value.src;
            } else if ('srcdoc' in value) {
                saltos.material.__iframe_sandbox(element, true);
                element.srcdoc = saltos.material.__iframe_srcdoc_helper(value.srcdoc);
            }
        } else {
            if (field.src !== '') {
                saltos.material.__iframe_sandbox(element, false);
                element.src = value;
            } else if (field.srcdoc !== '') {
                saltos.material.__iframe_sandbox(element, true);
                element.srcdoc = saltos.material.__iframe_srcdoc_helper(value);
            }
        }
    };
    // Fix for dark mode switch
    if (saltos.core.eval_bool(field.invert)) {
        saltos.core.check_params(field, ['label']);
        if (field.label === '') {
            field.label = '\u00a0';
        }
    }
    // Continue
    obj = saltos.material.__label_combine(field, obj);
    // Fix for dark mode feature
    if (saltos.core.eval_bool(field.invert)) {
        const button_id = field.id + '_dark';
        const button_value = saltos.material.__button_value_helper(field.id);
        if (button_value) {
            element.style.background = '#fff';
            element.style.filter = 'invert(.9) hue-rotate(180deg)';
        }
        const button = saltos.material.__field.switch({
            id: button_id,
            class: 'float-end md-switch-small',
            color: color,
            value: button_value,
            onchange: event => {
                const bool = button.querySelector('input').checked;
                if (bool) {
                    element.style.background = '#fff';
                    element.style.filter = 'invert(.9) hue-rotate(180deg)';
                } else {
                    element.style.background = '';
                    element.style.filter = '';
                }
                if (event.isTrusted) {
                    const button_key = saltos.material.__button_key_helper(field.id);
                    saltos.storage.setItem(button_key, bool);
                }
            },
        });
        button.querySelector('input').style.marginLeft = '0px';
        obj.prepend(button);
        const observer = new MutationObserver(() => {
            const button_value = saltos.material.__button_value_helper(field.id);
            button.querySelector('input').checked = button_value;
            button.querySelector('input').dispatchEvent(new Event('change'));
        });
        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-md-mode'],
        });
        saltos.core.on_destroy(element, () => {
            observer.disconnect();
        });
    }
    return obj;
};

/**
 * Srcdoc helper
 *
 * This function adds the needed environment to the html to improve the
 * render of the html, this function is intended to be used inside the
 * iframw widget
 *
 * @html => the code that you need to process
 */
saltos.material.__iframe_srcdoc_helper = html => {
    const font = 'lib/atkinson/atkinson.min.css';
    return `<!doctype html><html><head><meta charset="utf-8">
    <style>body { margin: 0; padding: 9px 12px; }</style>
    <link href="${font}" rel="stylesheet" integrity="">
    <style>:root { font-family: 'Atkinson Hyperlegible Next', system-ui, sans-serif; }</style>
    <meta http-equiv="Content-Security-Policy" content="default-src 'self';
        style-src 'self' 'unsafe-inline' ${window.location.origin};
        font-src 'self' ${window.location.origin};
        img-src 'self' data: ${window.location.origin};">
    </head><body>${html}</body></html>`;
};

/**
 * Iframe sandbox
 *
 * This function enables or disables the sandbox of the iframe, the contents passed as srcdoc,
 * as the body of the emails, are painted without scripts, forms and navigation of the app,
 * the same origin is allowed to load the fonts and to compute the height of the contents, and
 * the popups are allowed to open the links in a new window
 *
 * @element => the iframe element
 * @enable  => true to enable the sandbox, false to disable it
 */
saltos.material.__iframe_sandbox = (element, enable) => {
    if (enable) {
        element.setAttribute('sandbox', 'allow-same-origin allow-popups allow-popups-to-escape-sandbox');
    } else {
        element.removeAttribute('sandbox');
    }
};
