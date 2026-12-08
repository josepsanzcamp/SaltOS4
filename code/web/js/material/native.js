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
 * Material native module
 *
 * This file contains the native replacements of the Bootstrap plugins used by the render: the
 * overlays (modal and offcanvas) use the dialog element, the menus and the tooltips use the
 * Popover API, all the overlays dispatch the md.show, md.shown, md.hide and md.hidden events.
 */

/**
 * Overlay helper
 *
 * This function programs a dialog element as overlay and returns an instance with the show,
 * hide and dispose methods, the dialog is shown as a modal dialog in the top layer, the
 * elements with the data-md-dismiss attribute close the overlay.
 *
 * @obj    => the dialog element
 * @locked => true to prevent the close by clicking outside or by pressing the escape key
 */
saltos.material.__overlay = (obj, locked) => {
    const instance = {};
    const fire = name => obj.dispatchEvent(new CustomEvent(`md.${name}`));
    instance.show = () => {
        fire('show');
        obj.showModal();
        // Without autofocus elements, the dialog itself receives the focus instead of the
        // first button, usually the close button
        if (!obj.querySelector('[autofocus]')) {
            obj.setAttribute('tabindex', '-1');
            obj.focus();
        }
        document.documentElement.classList.add('md-overlay-open');
        requestAnimationFrame(() => {
            obj.classList.add('md-open');
            fire('shown');
        });
    };
    instance.hide = () => {
        if (!obj.open || obj.classList.contains('md-closing')) {
            return;
        }
        fire('hide');
        obj.classList.add('md-closing');
        obj.classList.remove('md-open');
        setTimeout(() => {
            obj.close();
            obj.classList.remove('md-closing');
            if (!document.querySelector('dialog[open]')) {
                document.documentElement.classList.remove('md-overlay-open');
            }
            fire('hidden');
        }, 150);
    };
    instance.dispose = () => {
        obj.remove();
    };
    obj.addEventListener('cancel', event => {
        event.preventDefault();
        if (!locked) {
            instance.hide();
        }
    });
    obj.addEventListener('click', event => {
        if (event.target.closest('[data-md-dismiss]')) {
            instance.hide();
            return;
        }
        if (event.target === obj && !locked) {
            const rect = obj.getBoundingClientRect();
            const inside = event.clientX >= rect.left && event.clientX <= rect.right &&
                event.clientY >= rect.top && event.clientY <= rect.bottom;
            if (!inside || obj.classList.contains('md-sheet-dialog')) {
                instance.hide();
            }
        }
    });
    return instance;
};

/**
 * Popover id helper
 *
 * This function returns the id of an element, creating a new one if the element has no id.
 *
 * @obj => the element
 */
saltos.material.__popover_id = obj => {
    if (obj.id === '') {
        obj.id = saltos.core.uniqid();
    }
    return obj.id;
};

/**
 * Position helper
 *
 * This function places a floating element near an anchor element, below the anchor by default
 * or above if there is no space, aligned to the start or to the end of the anchor, and always
 * inside the viewport.
 *
 * @obj    => the floating element
 * @anchor => the anchor element
 * @args   => an object with the side (bottom, top or right) and the align (start, center or end)
 */
saltos.material.__position = (obj, anchor, args) => {
    saltos.core.check_params(args, ['side', 'align']);
    const gap = 4;
    const rect = anchor.getBoundingClientRect();
    const width = obj.offsetWidth;
    const height = obj.offsetHeight;
    if (args.side === 'right') {
        const left = Math.min(rect.right + gap, window.innerWidth - width - gap);
        const top = Math.max(gap, Math.min(rect.top + (rect.height - height) / 2,
            window.innerHeight - height - gap));
        obj.style.top = `${top}px`;
        obj.style.left = `${left}px`;
        return;
    }
    let top = rect.bottom + gap;
    if (args.side === 'top' || top + height > window.innerHeight) {
        if (rect.top - gap - height >= 0) {
            top = rect.top - gap - height;
        }
    }
    let left = rect.left;
    if (args.align === 'end') {
        left = rect.right - width;
    }
    if (args.align === 'center') {
        left = rect.left + (rect.width - width) / 2;
    }
    left = Math.max(gap, Math.min(left, window.innerWidth - width - gap));
    top = Math.max(gap, Math.min(top, window.innerHeight - height - gap));
    obj.style.top = `${top}px`;
    obj.style.left = `${left}px`;
};

/**
 * Menu helper
 *
 * This function programs a button that opens a menu using the Popover API, the menu is closed
 * when the user selects an item, clicks outside, presses the escape key or scrolls a container
 * of the button.
 *
 * @button => the button that opens the menu
 * @menu   => the menu element
 * @end    => true to align the menu to the end of the button
 */
saltos.material.__menu_popover = (button, menu, end) => {
    menu.setAttribute('popover', 'auto');
    menu.classList.add('md-popover');
    button.setAttribute('popovertarget', saltos.material.__popover_id(menu));
    button.setAttribute('aria-haspopup', 'menu');
    menu.addEventListener('beforetoggle', event => {
        button.setAttribute('aria-expanded', event.newState === 'open' ? 'true' : 'false');
        button.classList.toggle('show', event.newState === 'open');
    });
    // Keyboard support, the menus opened with the keyboard move the focus to the first item
    // (or to the last item with the up arrow), the arrows move the focus between the items
    // and the escape key returns the focus to the button
    const items = () => [...menu.querySelectorAll('button:not(:disabled), a[href]')];
    const move = where => {
        const list = items();
        if (list.length) {
            list[where === 'first' ? 0 : list.length - 1].focus();
        }
    };
    let focus = null;
    button.addEventListener('keydown', event => {
        if (['Enter', ' ', 'ArrowDown'].includes(event.key)) {
            focus = 'first';
        } else if (event.key === 'ArrowUp') {
            focus = 'last';
        } else {
            return;
        }
        if (event.key.startsWith('Arrow')) {
            event.preventDefault();
            if (menu.matches(':popover-open')) {
                move(focus);
                focus = null;
            } else {
                menu.showPopover();
            }
        }
    });
    // The menus opened with the mouse move the focus to the items with the first arrow key,
    // wherever the focus is (the button or the body)
    const arrows = event => {
        if (!['ArrowDown', 'ArrowUp'].includes(event.key) || menu.contains(document.activeElement) ||
            document.activeElement === button) {
            return;
        }
        event.preventDefault();
        move(event.key === 'ArrowDown' ? 'first' : 'last');
    };
    menu.addEventListener('toggle', event => {
        if (event.newState === 'open') {
            saltos.material.__position(menu, button, {
                align: end ? 'end' : 'start',
            });
            if (focus) {
                move(focus);
            }
            document.addEventListener('keydown', arrows);
        } else {
            document.removeEventListener('keydown', arrows);
        }
        focus = null;
    });
    menu.addEventListener('keydown', event => {
        const list = items();
        const index = list.indexOf(document.activeElement);
        let next = null;
        if (event.key === 'ArrowDown') {
            next = index < list.length - 1 ? index + 1 : 0;
        } else if (event.key === 'ArrowUp') {
            next = index > 0 ? index - 1 : list.length - 1;
        } else if (event.key === 'Home') {
            next = 0;
        } else if (event.key === 'End') {
            next = list.length - 1;
        } else if (event.key === 'Escape') {
            event.preventDefault();
            menu.hidePopover();
            button.focus();
        } else if (event.key === 'Tab') {
            menu.hidePopover();
        }
        if (next !== null && list.length) {
            event.preventDefault();
            list[next].focus();
        }
    });
    menu.addEventListener('click', event => {
        if (event.target.closest('button:not(:disabled)')) {
            menu.hidePopover();
        }
    });
};

/**
 * Close popovers helper
 *
 * This function closes all the menus and tooltips, used when the user scrolls a container
 * because the floating elements do not follow their anchors.
 */
saltos.material.__close_popovers = () => {
    document.querySelectorAll('.md-popover:popover-open').forEach(item => {
        item.hidePopover();
    });
    saltos.material.tooltip_hide();
};

document.addEventListener('scroll', event => {
    if (event.target instanceof Element && event.target.closest('.md-popover')) {
        return;
    }
    saltos.material.__close_popovers();
}, true);

/**
 * Tooltip helper
 *
 * This function shows the data-bs-title attribute of the element as a tooltip after a small
 * delay when the mouse is over the element, the tooltip is hidden when the mouse leaves the
 * element, or when the element is clicked or focused.
 *
 * @obj => the element that contains the tooltip
 */
saltos.material.__tooltip_helper = obj => {
    let timer = null;
    const hide = () => {
        clearTimeout(timer);
        saltos.material.tooltip_hide();
    };
    obj.addEventListener('mouseenter', () => {
        // The items of the drawer only show the tooltip when the drawer is a rail
        if (obj.closest('.md-drawer') && !document.body.classList.contains('md-drawer-rail')) {
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(() => {
            const title = obj.getAttribute('data-bs-title');
            if (!title || !obj.isConnected) {
                return;
            }
            saltos.material.tooltip_hide();
            const tooltip = saltos.core.html(
                `<div class="md-tooltip md-popover" popover="manual"></div>`);
            tooltip.textContent = title;
            document.body.append(tooltip);
            tooltip.showPopover();
            const rail = obj.closest('.md-drawer') !== null;
            saltos.material.__position(tooltip, obj, {
                side: rail ? 'right' : 'top',
                align: 'center',
            });
        }, 500);
    });
    obj.addEventListener('mouseleave', hide);
    obj.addEventListener('focus', hide);
    obj.addEventListener('click', hide);
};

/**
 * Tooltip hide
 *
 * This function is intended to hide all running tooltips, it's used when some widgets
 * replaces the old elements by new elements, if the tooltip is show when the transition
 * happens, it's necessary to remove it to prevent a blocking elements in the user
 * interface.
 */
saltos.material.tooltip_hide = () => {
    document.querySelectorAll('.md-tooltip').forEach(item => {
        item.remove();
    });
};
