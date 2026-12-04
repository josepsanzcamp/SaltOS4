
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
 * Email application
 *
 * This application implements typical features associated with email functionality,
 * such as initialization, server actions, email deletion, sending, setting states,
 * handling signatures, generating and downloading PDFs, viewing email sources, replying
 * and forwarding.
 */

/**
 * Main object
 *
 * This object contains all SaltOS code related to email operations.
 */
saltos.emails = {};

/**
 * Initialize the email application
 *
 * This method handles initialization tasks for different views (`create`, `view`, `close`, `list`)
 * in the email application. It manages UI updates, visibility behaviors, and email state changes.
 *
 * @param {string} arg Specifies the type of view or action to initialize.
 */
saltos.emails.init = arg => {
    // Handle list visibility and reset button states
    if (['create', 'view', 'close'].includes(arg)) {
        const obj = document.getElementById('list');
        if (obj && 'set_active' in obj.saltos) {
            obj.saltos.set_active('');
        }
    }

    // Load the folders tree each time that a filter is loaded, including the last
    // filter restored when the list is opened
    if (['list'].includes(arg)) {
        saltos.window.set_listener('saltos.filter.load', event => {
            if (document.getElementById('folders')) {
                saltos.emails.folders();
            }
        });
        // And each time that the synchronization of the IMAP accounts changes the folders
        saltos.window.set_listener('saltos.emails.folders', event => {
            if (document.getElementById('folders')) {
                saltos.emails.folders();
            }
        });
    }

    // Handle state changes for list and view
    if (['list', 'view'].includes(arg)) {
        const id = saltos.hash.decode.public(saltos.hash.get()).id;
        const obj = document.getElementById('list');
        const item = obj && 'get_item' in obj.saltos ? obj.saltos.get_item(id) : null;
        if (item) {
            obj.saltos.set_active(id);
            const changes = {highlight: 0};
            if (['New', T('New')].includes(item.body_text.trim())) {
                changes.body_text = T('Read');
                changes.body_color = '';
            }
            obj.saltos.update_item(id, changes);
        }
    }

    // Handle initialization for creating emails
    if (['create'].includes(arg)) {
        saltos.core.when_visible('from', () => {
            saltos.emails.old_account = document.getElementById('from').value;
        });
    }

    // Handle initialization for viewing emails
    if (['view'].includes(arg)) {
        // Remove unnecessary fields
        if (document.getElementById('cc').value === '') {
            saltos.render.get_wrapper(document.getElementById('cc')).remove();
        }
        if (document.getElementById('bcc').value === '') {
            saltos.render.get_wrapper(document.getElementById('bcc')).remove();
        }
        if (document.getElementById('state_error').value === '') {
            saltos.render.get_wrapper(document.getElementById('state_error')).remove();
        }

        // Remove unnecessary switches and buttons
        if (document.getElementById('is_outbox').value === '1') {
            saltos.render.get_wrapper(document.getElementById('state_new')).remove();
            saltos.render.get_wrapper(document.getElementById('state_reply')).remove();
            saltos.render.get_wrapper(document.getElementById('reply')).remove();
            saltos.render.get_wrapper(document.getElementById('new0')).remove();
            saltos.render.get_wrapper(document.getElementById('new1')).remove();
        } else {
            saltos.render.get_wrapper(document.getElementById('state_sent')).remove();
            saltos.render.get_wrapper(document.getElementById('forward')).remove();
            if (document.getElementById('state_new').value === '1') {
                saltos.render.get_wrapper(document.getElementById('new1')).remove();
            } else {
                saltos.render.get_wrapper(document.getElementById('new0')).remove();
            }
        }
        if (document.getElementById('state_wait').value === '1') {
            saltos.render.get_wrapper(document.getElementById('wait1')).remove();
        } else {
            saltos.render.get_wrapper(document.getElementById('wait0')).remove();
        }

        // Remove unnecessary table if no files exist
        if (document.getElementById('num_files').value === '0') {
            saltos.render.get_wrapper(document.getElementById('files')).remove();
        }

        // Load the email body with images
        saltos.core.when_visible('body', () => {
            const iframe = document.getElementById('body');
            if (!iframe) {
                return;
            }
            const hasimg = srcdoc => {
                return /data:image\/gif;base64,/.test(srcdoc);
            };
            if (!hasimg(iframe.srcdoc)) {
                return;
            }

            const id1 = saltos.hash.decode.public(saltos.hash.get()).id;
            saltos.app.ajax({
                url: saltos.hash.encode.private({
                    app: 'emails',
                    action: 'view',
                    subaction: 'body',
                    id: id1,
                }),
                success: response => {
                    const id2 = saltos.hash.decode.public(saltos.hash.get()).id;
                    if (id1 !== id2) {
                        return;
                    }
                    const iframe = document.getElementById('body');
                    if (!iframe) {
                        return;
                    }
                    iframe.saltos.set_value({srcdoc: response.srcdoc});
                },
                loading: false,
            });
        });
    }
};

/**
 * Load folders
 *
 * This method loads the tree of folders of the accounts of the user, marking as selected
 * the node of the account and the folder of the search form
 */
saltos.emails.folders = () => {
    saltos.app.ajax({
        url: 'app/emails/list/folders',
        success: response => {
            const account_id = document.getElementById('account_id').value;
            const folder_id = document.getElementById('folder_id').value;
            saltos.emails.__folders_select(response.data, `${account_id}/${folder_id}`);
            saltos.emails.__folders_data = response.data;
            document.getElementById('folders').saltos.set_value(response.data);
        },
    });
};

/**
 * Folders select helper
 *
 * This method marks as selected the node of the tree that matches the id, and opens it and
 * its parents to show it and its children when it is inside a closed node or when it is a
 * closed node, like the disabled accounts
 *
 * @nodes => the nodes of the tree
 * @id    => the id of the node to select
 *
 * Returns true if the node is found
 */
saltos.emails.__folders_select = (nodes, id) => {
    let found = false;
    for (const node of nodes) {
        if (node.id === id) {
            node.state.selected = true;
            node.state.opened = true;
            found = true;
        }
        if (saltos.emails.__folders_select(node.children, id)) {
            node.state.opened = true;
            found = true;
        }
    }
    return found;
};

/**
 * Select folder
 *
 * This method is executed when a node of the tree is selected, the value contains the
 * account and the folder separated by a slash (folder 0 for all folders of the account),
 * sets both in the search form and searchs the emails
 */
saltos.emails.folder = value => {
    const [account_id, folder_id] = String(value).split('/');
    document.getElementById('account_id').saltos.set_value(account_id);
    document.getElementById('folder_id').value = folder_id;
    saltos.driver.search();
};

/**
 * All emails
 *
 * This method shows the emails of all the accounts together in the same list (except the
 * trash and the junk), keeping the other filters of the search form, and reloads the
 * folders tree to remove the selection of the previous folder
 */
saltos.emails.folder_all = () => {
    document.getElementById('account_id').saltos.set_value('');
    document.getElementById('folder_id').value = '0';
    saltos.driver.search();
    saltos.emails.folders();
};

/**
 * Reset filter
 *
 * This method resets the search filter and reloads the folders tree to remove the
 * selection of the previous folder
 */
saltos.emails.reset = () => {
    saltos.driver.reset();
    saltos.emails.folders();
};

/**
 * Folders data
 *
 * This property stores the last data loaded in the folders tree
 */
saltos.emails.__folders_data = [];

/**
 * Selected folder helper
 *
 * This method returns the account and the folder selected in the tree, and the nodes of
 * both, or shows a modal and returns null if no account is selected
 */
saltos.emails.__folder_selected = () => {
    const account_id = document.getElementById('account_id').value;
    const folder_id = document.getElementById('folder_id').value;
    const account = saltos.emails.__folders_data.find(node => node.id === `${account_id}/0`);
    if (!account) {
        saltos.app.modal(
            'Select folder',
            'You must select a folder or an account in the tree',
            {
                color: 'danger',
            },
        );
        return null;
    }
    const find = nodes => {
        for (const node of nodes) {
            if (node.id === `${account_id}/${folder_id}`) {
                return node;
            }
            const temp = find(node.children);
            if (temp) {
                return temp;
            }
        }
        return null;
    };
    return {
        account_id: account_id,
        folder_id: folder_id,
        account: account,
        folder: find(account.children),
    };
};

/**
 * Folder action helper
 *
 * This method sends an action of the folders management to the server, shows the response,
 * reloads the folders tree and updates the list of emails
 *
 * @data => the data of the action
 */
saltos.emails.__folder_action = data => {
    saltos.app.ajax({
        url: 'app/emails/action/folder',
        proxy: 'network',
        data: data,
        success: response => {
            saltos.app.toast('Response', response.text);
            saltos.emails.folders();
            saltos.window.send('saltos.emails.update');
        },
    });
};

/**
 * Folders panel
 *
 * This method shows and hides the folders panel, an offcanvas with the folders tree and its
 * options, using the same mechanism of the search form (saltos.common.filter): the
 * contents of the folders_panel div are moved to the offcanvas while it is open
 */
saltos.emails.folders_panel = () => {
    if (saltos.render.offcanvas('isopen')) {
        saltos.render.offcanvas('close');
        return;
    }
    saltos.gettext.render.offcanvas({
        pos: 'left',
        close: 'Close',
    });
    saltos.common.__panel_open('folders', 'offcanvas');
    const panel = document.getElementById('folders_panel');
    if (saltos.render.get_attr(panel, 'title') !== null) {
        saltos.render.offcanvas('title').innerHTML = T(saltos.render.get_attr(panel, 'title'));
    }
    const items = Array.prototype.slice.call(panel.childNodes);
    const parents = [];
    for (const i in items) {
        parents[i] = items[i].parentElement;
        saltos.render.offcanvas('body').append(items[i]);
    }
    saltos.render.offcanvas('onhide', event => {
        for (const i in items) {
            parents[i].append(items[i]);
        }
    });
};

/**
 * Folders panel restore
 *
 * This line adds the folders panel to the panels that can be restored using the panel
 * param of the hash
 */
saltos.common.__panels.folders = () => saltos.emails.folders_panel();

/**
 * Folder modal helper
 *
 * This method programs the close of the modal of the folders management when the search
 * form, that contains the folders tree, is closed
 */
saltos.emails.__folder_modal = () => {
    if (!saltos.render.offcanvas('isopen')) {
        return;
    }
    saltos.render.offcanvas('onhide', event => {
        if (saltos.render.modal('isopen')) {
            saltos.render.modal('close');
        }
    });
};

/**
 * Create folder
 *
 * This method shows a modal to create a new folder in the account selected in the tree,
 * using the selected folder as default parent
 */
saltos.emails.folder_create = () => {
    const selected = saltos.emails.__folder_selected();
    if (!selected) {
        return;
    }
    const rows = [{
        label: selected.account.text,
        value: '0',
    }];
    saltos.emails.__move_rows(selected.account.children, rows, '');
    const body = saltos.core.html('<div></div>');
    const parent = saltos.gettext.render.field('select', {
        id: 'folder_parent_id',
        label: 'Parent folder',
        rows: rows,
        value: selected.folder_id,
    });
    const label = saltos.gettext.render.field('text', {
        id: 'folder_label',
        label: 'Name',
    });
    body.append(parent, saltos.gettext.render.field('div', {type: 'spacer'}), label);
    saltos.app.modal('New folder', body, {
        buttons: [{
            label: 'Create',
            color: 'success',
            icon: 'check-lg',
            onclick: () => {
                saltos.emails.__folder_action({
                    action: 'create',
                    account_id: selected.account_id,
                    parent_id: document.getElementById('folder_parent_id').value,
                    label: document.getElementById('folder_label').value,
                });
            },
        },{
            label: 'Cancel',
            color: 'danger',
            icon: 'x-lg',
            onclick: () => {},
        }],
    });
    saltos.emails.__folder_modal();
};

/**
 * Server folders
 *
 * This method shows a modal with the folders of the server of the IMAP account selected in
 * the tree, to subscribe and unsubscribe them: the emails of the subscribed folders are
 * synchronized, and the emails of the unsubscribed folders are deleted in SaltOS (they stay
 * in the server); the special folders can not be changed
 */
saltos.emails.folder_server = () => {
    const selected = saltos.emails.__folder_selected();
    if (!selected) {
        return;
    }
    saltos.app.ajax({
        url: 'app/emails/action/server_folders',
        proxy: 'network',
        data: {
            account_id: selected.account_id,
        },
        success: response => {
            if (response.status !== 'ok') {
                saltos.app.modal('Server folders', response.text, {color: 'danger'});
                return;
            }
            const body = saltos.core.html('<div></div>');
            const help = saltos.core.html('<p></p>');
            help.textContent = T('The unsubscribed folders are removed from SaltOS with its ' +
                'emails, they stay in the server');
            body.append(help);
            const fields = [];
            for (const folder of response.folders) {
                const field = saltos.gettext.render.field('switch', {
                    id: `server_folder_${folder.id}`,
                    label: folder.name,
                    value: folder.subscribed,
                    disabled: folder.locked,
                });
                fields.push([folder.id, field]);
                body.append(field);
            }
            saltos.app.modal('Server folders', body, {
                buttons: [{
                    label: 'Save',
                    color: 'success',
                    icon: 'check-lg',
                    onclick: () => {
                        const ids = fields.filter(([id, field]) => {
                            return document.getElementById(`server_folder_${id}`).checked;
                        }).map(([id, field]) => id);
                        saltos.emails.__folder_action({
                            action: 'subscribe',
                            account_id: selected.account_id,
                            ids: ids.join(','),
                        });
                    },
                },{
                    label: 'Cancel',
                    color: 'danger',
                    icon: 'x-lg',
                    onclick: () => {},
                }],
            });
            saltos.emails.__folder_modal();
        },
    });
};

/**
 * Rename folder
 *
 * This method shows a modal to rename the folder selected in the tree
 */
saltos.emails.folder_rename = () => {
    const selected = saltos.emails.__folder_selected();
    if (!selected) {
        return;
    }
    if (!selected.folder) {
        saltos.app.modal(
            'Select folder',
            'You must select a folder in the tree',
            {
                color: 'danger',
            },
        );
        return;
    }
    const label = saltos.gettext.render.field('text', {
        id: 'folder_label',
        label: 'Name',
        value: selected.folder.text,
    });
    saltos.app.modal('Rename folder', label, {
        buttons: [{
            label: 'Rename',
            color: 'success',
            icon: 'check-lg',
            onclick: () => {
                saltos.emails.__folder_action({
                    action: 'rename',
                    folder_id: selected.folder_id,
                    label: document.getElementById('folder_label').value,
                });
            },
        },{
            label: 'Cancel',
            color: 'danger',
            icon: 'x-lg',
            onclick: () => {},
        }],
    });
    saltos.emails.__folder_modal();
};

/**
 * Move folder
 *
 * This method shows a modal to move the folder selected in the tree inside another folder
 * of the same account
 */
saltos.emails.folder_move = () => {
    const selected = saltos.emails.__folder_selected();
    if (!selected) {
        return;
    }
    if (!selected.folder) {
        saltos.app.modal(
            'Select folder',
            'You must select a folder in the tree',
            {
                color: 'danger',
            },
        );
        return;
    }
    const rows = [{
        label: selected.account.text,
        value: '0',
    }];
    saltos.emails.__move_rows(selected.account.children, rows, '', selected.folder.id);
    const parent = saltos.gettext.render.field('select', {
        id: 'folder_parent_id',
        label: 'Parent folder',
        rows: rows,
    });
    saltos.app.modal('Move folder', parent, {
        buttons: [{
            label: 'Move',
            color: 'success',
            icon: 'check-lg',
            onclick: () => {
                saltos.emails.__folder_action({
                    action: 'move',
                    folder_id: selected.folder_id,
                    parent_id: document.getElementById('folder_parent_id').value,
                });
            },
        },{
            label: 'Cancel',
            color: 'danger',
            icon: 'x-lg',
            onclick: () => {},
        }],
    });
    saltos.emails.__folder_modal();
};

/**
 * Delete folder
 *
 * This method shows a modal with the summary of the folders and emails affected and
 * deletes the folder selected in the tree with its subfolders, the emails are moved
 * to the trash, and the emails of the account are shown after the delete
 */
saltos.emails.folder_delete = () => {
    const selected = saltos.emails.__folder_selected();
    if (!selected) {
        return;
    }
    if (!selected.folder) {
        saltos.app.modal(
            'Select folder',
            'You must select a folder in the tree',
            {
                color: 'danger',
            },
        );
        return;
    }
    saltos.app.ajax({
        url: 'app/emails/action/folder_summary',
        data: {
            folder_id: selected.folder_id,
        },
        success: response => {
            if (response.status !== 'ok') {
                saltos.app.modal('Delete folder', response.text, {color: 'danger'});
                return;
            }
            saltos.app.modal('Delete folder???', response.text, {
                buttons: [{
                    label: 'Yes',
                    color: 'success',
                    icon: 'check-lg',
                    onclick: () => {
                        document.getElementById('folder_id').value = '0';
                        saltos.emails.__folder_action({
                            action: 'delete',
                            folder_id: selected.folder_id,
                        });
                    },
                },{
                    label: 'No',
                    color: 'danger',
                    icon: 'x-lg',
                    onclick: () => {},
                }],
                color: 'danger',
            });
            saltos.emails.__folder_modal();
        },
    });
};

/**
 * Empty folder
 *
 * This method shows a modal with the number of emails affected and deletes permanently
 * the emails of the trash or the junk folder of the account selected in the tree
 *
 * @folder => the folder to empty, trash or junk
 */
saltos.emails.folder_empty = folder => {
    const selected = saltos.emails.__folder_selected();
    if (!selected) {
        return;
    }
    saltos.app.ajax({
        url: 'app/emails/action/folder_empty_summary',
        data: {
            account_id: selected.account_id,
            folder: folder,
        },
        success: response => {
            if (response.status !== 'ok') {
                const title = folder === 'trash' ? 'Empty trash' : 'Empty junk';
                saltos.app.modal(title, response.text, {color: 'danger'});
                return;
            }
            const title = folder === 'trash' ? 'Empty trash???' : 'Empty junk???';
            saltos.app.modal(title, response.text, {
                buttons: [{
                    label: 'Yes',
                    color: 'success',
                    icon: 'check-lg',
                    onclick: () => {
                        saltos.emails.__folder_action({
                            action: 'empty',
                            account_id: selected.account_id,
                            folder: folder,
                        });
                    },
                },{
                    label: 'No',
                    color: 'danger',
                    icon: 'x-lg',
                    onclick: () => {},
                }],
                color: 'danger',
            });
            saltos.emails.__folder_modal();
        },
    });
};

/**
 * Move selected emails
 *
 * This method moves the emails selected in the list to another folder
 */
saltos.emails.move1 = () => {
    const ids = saltos.app.checkbox_ids(document.getElementById('list'));
    if (!ids.length) {
        saltos.app.modal(
            'Select emails',
            'You must select the desired emails to be moved',
            {
                color: 'danger',
            },
        );
        return;
    }
    saltos.emails.__move(ids.join(','));
};

/**
 * Move this email
 *
 * This method moves the email opened in the view to another folder
 */
saltos.emails.move2 = () => {
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.emails.__move(id);
};

/**
 * Move helper
 *
 * This method shows a modal with the folders of the account of the emails, and moves the
 * emails to the selected folder, all emails must be of the same account
 *
 * @ids => the ids of the emails separated by commas
 */
saltos.emails.__move = ids => {
    saltos.app.ajax({
        url: 'app/emails/list/folders',
        data: {
            ids: ids,
        },
        success: response => {
            if (response.data.length !== 1) {
                saltos.app.modal(
                    'Select emails',
                    'You must select emails of only one account to be moved',
                    {
                        color: 'danger',
                    },
                );
                return;
            }
            const rows = [];
            saltos.emails.__move_rows(response.data[0].children, rows, '');
            const field = saltos.gettext.render.field('select', {
                id: 'move_folder_id',
                label: 'Folder',
                rows: rows,
            });
            saltos.app.modal('Move emails', field, {
                buttons: [{
                    label: 'Move',
                    color: 'success',
                    icon: 'check-lg',
                    autofocus: true,
                    onclick: () => {
                        saltos.app.ajax({
                            url: 'app/emails/action/move',
                            proxy: 'network',
                            data: {
                                ids: ids,
                                folder_id: document.getElementById('move_folder_id').value,
                            },
                            success: response => {
                                saltos.app.toast('Response', response.text);
                                saltos.window.send('saltos.emails.update');
                            },
                        });
                    },
                },{
                    label: 'Cancel',
                    color: 'danger',
                    icon: 'x-lg',
                    onclick: () => {},
                }],
            });
        },
    });
};

/**
 * Move rows helper
 *
 * This method converts the nodes of the folders of an account in the rows of a select,
 * using the path of each folder as label
 *
 * @nodes  => the nodes of the tree
 * @rows   => the array where the rows are added
 * @prefix => the path of the parent node
 * @skip   => the id of the node excluded with its children (optional)
 */
saltos.emails.__move_rows = (nodes, rows, prefix, skip = '') => {
    for (const node of nodes) {
        if (node.id === skip) {
            continue;
        }
        const label = prefix + node.text;
        rows.push({
            label: label,
            value: node.id.split('/').at(1),
        });
        saltos.emails.__move_rows(node.children, rows, label + ' / ', skip);
    }
};

/**
 * Perform server-related actions for emails
 *
 * This method triggers server-side actions for emails and displays the responses in toasts,
 * then updates the list and the folders tree (the synchronization can change the folders).
 */
saltos.emails.server = () => {
    saltos.app.ajax({
        url: 'app/emails/action/server',
        proxy: 'network',
        success: response => {
            for (const key in response) {
                saltos.app.toast('Response', response[key]);
            }
            saltos.window.send('saltos.emails.update');
            saltos.window.send('saltos.emails.folders');
        },
    });
};

/**
 * Delete selected emails
 *
 * This method deletes multiple emails selected by the user, after showing a confirmation modal.
 */
saltos.emails.delete1 = () => {
    let ids = saltos.app.checkbox_ids(document.getElementById('list'));
    if (!ids.length) {
        saltos.app.modal(
            'Select emails',
            'You must select the desired emails to be deleted',
            {
                color: 'danger',
            },
        );
        return;
    }
    ids = ids.join(',');
    saltos.app.modal('Delete emails???', 'Do you want to delete the selected emails???', {
        buttons: [{
            label: 'Yes',
            color: 'success',
            icon: 'check-lg',
            autofocus: true,
            onclick: () => {
                saltos.app.ajax({
                    url: saltos.hash.encode.private({
                        app: 'emails',
                        action: 'delete',
                        id: ids,
                    }),
                    proxy: 'network',
                    success: response => {
                        saltos.app.toast('Response', response.text);
                        saltos.window.send('saltos.emails.update');
                    },
                });
            },
        },{
            label: 'No',
            color: 'danger',
            icon: 'x-lg',
            onclick: () => {},
        }],
        color: 'danger',
    });
};

/**
 * Delete a single email
 *
 * This method deletes the currently viewed email after showing a confirmation modal.
 */
saltos.emails.delete2 = () => {
    saltos.app.modal('Delete this email???', 'Do you want to delete this email???', {
        buttons: [{
            label: 'Yes',
            color: 'success',
            icon: 'check-lg',
            autofocus: true,
            onclick: () => {
                const id = saltos.hash.decode.public(saltos.hash.get()).id;
                saltos.app.ajax({
                    url: saltos.hash.encode.private({
                        app: 'emails',
                        action: 'delete',
                        id,
                    }),
                    proxy: 'network',
                    success: response => {
                        saltos.app.toast('Response', response.text);
                        saltos.window.send('saltos.emails.update');
                        saltos.driver.close();
                    },
                });
            },
        },{
            label: 'No',
            color: 'danger',
            icon: 'x-lg',
            onclick: () => {},
        }],
        color: 'danger',
    });
};

/**
 * Send an email
 *
 * This method validates the required fields and sends the email data to the server.
 * It handles responses and clears unsaved data on success.
 */
saltos.emails.send = () => {
    saltos.backup.restore('detail');
    if (!saltos.app.check_required()) {
        saltos.app.toast('Warning', 'Required fields not found', {color: 'danger'});
        return;
    }
    const data = saltos.app.get_data(true);
    const route = saltos.hash.decode.public(saltos.hash.get());
    saltos.app.ajax({
        url: saltos.hash.encode.private({
            app: 'emails',
            action: 'sendmail',
            subaction: route.subaction,
            id: route.id,
        }),
        data: data,
        proxy: 'network,queue',
        success: response => {
            if (response.status === 'ok') {
                saltos.app.toast('Response', response.text);
                saltos.window.send('saltos.emails.update');
                saltos.autosave.clear('detail');
                saltos.driver.close();
                return;
            }
            if (response.status === 'ko') {
                saltos.app.toast('Response', response.text, {color: 'danger'});
                return;
            }
            saltos.app.show_error(response);
        },
    });
};

/**
 * Set email state
 *
 * This function updates the state of a specific email identified by its ID. The updated state is sent
 * to the server, and the UI is refreshed afterward.
 *
 * @param {string} what Specifies the state to set for the email.
 */
saltos.emails.setter = what => {
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.app.ajax({
        url: saltos.hash.encode.private({
            app: 'emails',
            action: 'view',
            subaction: 'setter',
            id,
        }),
        proxy: 'network',
        data: {
            'what': what,
        },
        success: response => {
            saltos.app.toast('Response', response.text);
            saltos.window.send('saltos.emails.update');
            saltos.hash.trigger();
        },
    });
};

/**
 * Add signature to email
 *
 * This function applies the email signature based on the selected account and its related data.
 * The signature is retrieved from the server and updated in the email form.
 */
saltos.emails.signature = () => {
    const old_account = saltos.emails.old_account;
    const new_account = document.getElementById('from').value;
    const body = document.getElementById('body').value;
    const cc = document.getElementById('cc').value;
    const state_crt = document.getElementById('state_crt').value;
    saltos.emails.old_account = new_account;
    saltos.app.ajax({
        url: 'app/emails/create/signature',
        data: {
            'old': old_account,
            'new': new_account,
            'body': body,
            'cc': cc,
            'state_crt': state_crt,
        },
        success: response => {
            saltos.form.data(response.data);
        },
    });
};

/**
 * View email source
 *
 * This function opens the raw source of the selected email for viewing in the driver.
 */
saltos.emails.source = () => {
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.driver.open(saltos.hash.encode.public({
        app: 'emails',
        action: 'view',
        subaction: 'source',
        id,
    }));
};

/**
 * Reply to an email
 *
 * This function opens the reply form for the currently selected email.
 */
saltos.emails.reply = () => {
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.driver.open(saltos.hash.encode.public({
        app: 'emails',
        action: 'create',
        subaction: 'reply',
        id,
    }));
};

/**
 * Reply to all recipients of an email
 *
 * This function opens the reply-all form for the currently selected email, including all recipients.
 */
saltos.emails.replyall = () => {
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.driver.open(saltos.hash.encode.public({
        app: 'emails',
        action: 'create',
        subaction: 'replyall',
        id,
    }));
};

/**
 * Forward an email
 *
 * This function opens the forward form for the currently selected email.
 */
saltos.emails.forward = () => {
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.driver.open(saltos.hash.encode.public({
        app: 'emails',
        action: 'create',
        subaction: 'forward',
        id,
    }));
};

/**
 * Driver search
 *
 * This function implement the search feature associated to tables and lists
 * using the filters fields
 *
 * Additionally, translates the `body_text` field of each result
 * before rendering the list.
 *
 * @arg => 'params' to replace the hash instead of adding a new entry to the history
 */
saltos.driver.search = arg => {
    document.getElementById('page').value = '0';
    saltos.backup.restore('toolbar+list');
    const data = saltos.app.get_data(true);
    saltos.filter.update('last', data);
    const fn = arg === 'params' ? saltos.hash.set : saltos.hash.add;
    fn(null, {
        ...saltos.app.get_data(),
        panel: saltos.hash.get(true).params.panel,
    });
    const app = saltos.hash.decode.public(saltos.hash.get()).app;
    // Restore the more button
    const obj = document.getElementById('more');
    if (obj && 'saltos' in obj && typeof obj.saltos.set_disabled === 'function') {
        obj.saltos.set_disabled(false);
    }
    // Continue
    saltos.app.ajax({
        url: saltos.hash.encode.private({
            app,
            action: 'list',
            subaction: 'data',
        }),
        data: data,
        success: response => {
            for (const i in response.data) {
                if (response.data[i].body_text !== '') {
                    response.data[i].body_text = T(response.data[i].body_text);
                }
            }
            document.getElementById('list').saltos.set_value(response);
            saltos.render.zone('list').scrollTop = 0;
        },
    });
};

/**
 * Actions
 *
 * These actions are the ones used by the layouts of this app
 */
saltos.actions.register('emails.folder', (arg, id, node) => saltos.emails.folder(node));
saltos.actions.register('emails.init', arg => saltos.emails.init(arg));
saltos.actions.register('emails.close', () => {
    saltos.emails.init('close');
    saltos.driver.close(true);
});
saltos.actions.register('emails.folders_panel', () => saltos.emails.folders_panel());
saltos.actions.register('emails.reset', () => saltos.emails.reset());
saltos.actions.register('emails.server', () => saltos.emails.server());
saltos.actions.register('emails.move1', () => saltos.emails.move1());
saltos.actions.register('emails.delete1', () => saltos.emails.delete1());
saltos.actions.register('emails.folder_all', () => saltos.emails.folder_all());
saltos.actions.register('emails.folder_create', () => saltos.emails.folder_create());
saltos.actions.register('emails.folder_rename', () => saltos.emails.folder_rename());
saltos.actions.register('emails.folder_move', () => saltos.emails.folder_move());
saltos.actions.register('emails.folder_delete', () => saltos.emails.folder_delete());
saltos.actions.register('emails.folder_server', () => saltos.emails.folder_server());
saltos.actions.register('emails.send', () => saltos.emails.send());
saltos.actions.register('emails.source', () => saltos.emails.source());
saltos.actions.register('emails.reply', () => saltos.emails.reply());
saltos.actions.register('emails.replyall', () => saltos.emails.replyall());
saltos.actions.register('emails.forward', () => saltos.emails.forward());
saltos.actions.register('emails.move2', () => saltos.emails.move2());
saltos.actions.register('emails.delete2', () => saltos.emails.delete2());
saltos.actions.register('emails.folder_empty', arg => saltos.emails.folder_empty(arg));
saltos.actions.register('emails.signature', arg => saltos.emails.signature(arg));
saltos.actions.register('emails.setter', arg => saltos.emails.setter(arg));
