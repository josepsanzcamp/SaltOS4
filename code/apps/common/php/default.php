<?php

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

declare(strict_types=1);

/**
 * Apps helper module
 *
 * This file contains functions intended to be used as hepers of other functions,
 * allowing to convert between formats like yaml to xml using a small specification
 */

/**
 * Make app file
 *
 * This function returns the xml of an app using the follow specs passed in @data, the
 * optional datefilter spec defines a date or datetime field of the table, it adds the from
 * date and the until date fields to the search form and limits the rows of the list to the
 * range of these dates:
 *
 * @require   => this field defines the required php that contains the make_app_file
 *               function like this file
 * @_template => the xml app file used as template, this file contains the default
 *               specification of the app used in the quick apps defined in the yaml
 * @screen    => the screen used by the template
 * @list      => the list of fields used in the list screen, this must be a list of
 *               arrays with 3 elements: id, type and label, types can be as follow:
 *               -text    => default field with text
 *               -select  => this field resolves the text from a table and field, see
 *                           the @select spec
 *               -options => this field resolves the text from a fixed list of options,
 *                           see the @options spec
 *               -boolean => this field uses an icon with V o X in green or red to
 *                           see the value of the field (generaly 1 or 0)
 *               -hastext => this field is similar to boolean but the true or false
 *                           is detedmined using the contents of the text, no text is
 *                           false and some text is true
 * @form      => the list of fields used in the form screen, this must be a list of
 *               arrays with 3 elements: id, type and label, types can be as follow:
 *               - text, date, time, datetime, checkbox, switch, integer, float,
 *                 color => default widget
 *               - textarea, joditeditor, codemirror => widget with 5em of height
 *               - select => widget that uses the select spec to resolve the contents
 *               - options => widget that uses the options spec to resolve the contents
 *               - multiselect => widget that uses the select spec to resolve the
 *                 contents, the value is the list of the selected ids joined by
 *                 the separator of the widget (comma by default)
 *               - newline => empty col that breaks the line of the form
 *               - hrline => horizontal line that uses all the row of the form
 *               the newline and hrline types do not use the id and the label, so
 *               they can be written alone instead of an array
 * @select    => this spec is intended to defined the selects used in the list and
 *               forms, requires an array of 3 elements: id, table and field, if the
 *               last field is not specified, saltos tries to resolve it using the
 *               manifest information (internally use the table2field feature), a
 *               fourth optional element can be used to define the where applied
 *               to the rows of the select and multiselect widgets of the form, and
 *               the rows of the table of an app are also filtered by the list
 *               permission of the user
 * @options   => this spec is intended to defined the options used in the list and
 *               forms, requires a named array that defines the id of the field and
 *               each array entry must to be a list of arrays with 2 elements: value
 *               and label
 * @attr      => this part contain an array with extra features added to the forms
 *               widgets, the spec requires to use a named array that defines the
 *               id of the field and each array entry must to be another pair of
 *               key and val with the name of the property and the value of it
 * @col_size  => the default size of the form fields, as columns of a 12 columns row
 *               (6 by default)
 * @dropdown  => true, false or auto (by default) to show the actions of the rows of
 *               the list in a dropdown or as buttons
 * @overload  => optional xml file whose nodes are added to the app, as extra actions,
 *               a node with the name of an existing node does not replace it, it
 *               is added as another node with the same name
 */
function make_app_file($data)
{
    // load the template and apply specific features
    $array = xmlfile2array($data['template']);

    // initial checks
    $screen = &$array['main']['screen'];
    if (!isset($screen)) {
        show_php_error(['phperror' => 'main/screen node not found']);
    }
    if ($screen !== 'TODO') {
        show_php_error(['phperror' => 'main/screen TODO not found']);
    }

    $dropdown = &$array['list#1']['value']['layout']['value']['row#1']['value']['table']['#attr']['dropdown'];
    if (!isset($dropdown)) {
        show_php_error(['phperror' => 'list/dropdown attr not found']);
    }
    if ($dropdown !== 'TODO') {
        show_php_error(['phperror' => 'list/dropdown TODO not found']);
    }

    $header = &$array['list#1']['value']['layout']['value']['row#1']['value']['table']['value']['header'];
    if (!isset($header)) {
        show_php_error(['phperror' => 'list/header node not found']);
    }
    if ($header !== 'TODO') {
        show_php_error(['phperror' => 'list/header TODO not found']);
    }

    $actions = &$array['list#1']['value']['layout']['value']['row#1']['value']['table']['value']['actions'];
    if (!isset($actions)) {
        show_php_error(['phperror' => 'list/actions node not found']);
    }
    if (!is_array($actions)) {
        show_php_error(['phperror' => 'list/actions ARRAY not found']);
    }

    $list = &$array['list#2']['value']['data']['value'];
    if (!isset($list)) {
        show_php_error(['phperror' => 'list/data node not found']);
    }
    if (!strpos($list, 'TODO1')) {
        show_php_error(['phperror' => 'list/data TODO1 not found']);
    }
    if (!strpos($list, 'TODO2')) {
        show_php_error(['phperror' => 'list/data TODO2 not found']);
    }

    $total = &$array['list#2']['value']['temp#1']['value'];
    if (!isset($total)) {
        show_php_error(['phperror' => 'list/total node not found']);
    }
    if (!strpos($total, 'TODO2')) {
        show_php_error(['phperror' => 'list/total TODO2 not found']);
    }

    $form = &$array['_form'];
    if (!isset($form)) {
        show_php_error(['phperror' => 'form node not found']);
    }
    if ($form !== 'TODO') {
        show_php_error(['phperror' => 'form TODO not found']);
    }

    $col_size = [
        'create' => &$array['create#1']['value']['layout']['value']['row']['#attr']['col_size'],
        'view' => &$array['view#1']['value']['layout']['value']['row']['#attr']['col_size'],
        'edit' => &$array['edit#1']['value']['layout']['value']['row']['#attr']['col_size'],
    ];
    foreach ($col_size as $key => $val) {
        if (!isset($col_size[$key])) {
            show_php_error(['phperror' => "$key col_size not found"]);
        }
        if ($col_size[$key] !== 'TODO') {
            show_php_error(['phperror' => "$key col_size TODO not found"]);
        }
    }

    // set the screen
    $screen = $data['screen'];

    // add the date filter to the search form and to the queries of the list
    $date = '1 = 1';
    if (isset($data['datefilter'])) {
        $div = &$array['list#1']['value']['layout']['value']['div'];
        $div['value'] = "add_datefilter_fields({$div['value']})";
        $div['#attr'] = ['require' => 'apps/common/php/datefilter.php'] + $div['#attr'];
        unset($div);
        $date = "'.make_datefilter_query('{$data['datefilter']}').'";
    }
    $list = str_replace('TODO2', $date, $list);
    $total = str_replace('TODO2', $date, $total);

    // connect to the database if needed
    $bool = get_config('db/obj');
    if (!$bool) {
        db_connect();
    }

    // convert the fields array into a key => val array using the id as key
    $keys = ['id', 'type', 'label'];
    $views = ['list', 'form'];
    foreach ($views as $view) {
        foreach ($data[$view] as $key => $val) {
            if (is_array($val)) {
                $data[$view][$key] = array_combine($keys, $val);
            } else {
                $data[$view][$key] = ['type' => $val];
            }
        }
    }

    // convert the select array into a key => val array using id as key
    if (isset($data['select'])) {
        $keys = ['id', 'table', 'field', 'where'];
        foreach ($data['select'] as $key => $val) {
            // as an additional feature, tries to resolve the field if there is not found
            if (!isset($val[2])) {
                $val[2] = table2field($val[1]);
            }
            // the where is optional and only applies to the rows of the form widget
            if (!isset($val[3])) {
                $val[3] = '';
            }
            $data['select'][$key] = array_combine($keys, $val);
        }
        $data['select'] = array_combine(array_column($data['select'], 'id'), $data['select']);
    }

    // convert the options array into a list of value => val and label => val arrays
    if (isset($data['options'])) {
        $keys = ['value', 'label'];
        foreach ($data['options'] as $key => $val) {
            foreach ($val as $key2 => $val2) {
                $data['options'][$key][$key2] = array_combine($keys, $val2);
            }
        }
    }

    // set the list header
    $xml = [];
    foreach ($data['list'] as $field) {
        $id = $field['id'];
        $type = $field['type'];
        $label = $field['label'];
        switch ($type) {
            case 'text':
            case 'select':
            case 'options':
                $xml[] = "<$id label=\"$label\" order=\"true\"/>";
                break;
            case 'boolean':
            case 'hastext':
                $xml[] = "<$id label=\"$label\" type=\"boolean\" align=\"center\"/>";
                break;
            default:
                show_php_error(['phperror' => "$type not found"]);
        }
    }
    $xml = '<root>' . implode('', $xml) . '</root>';
    $header = xml2array($xml)['root'];

    // update the actions array
    foreach ($actions as $key => $action) {
        if (!__app_has_perm($data['app'], $key)) {
            unset($actions[$key]);
        }
    }

    // set the dropdown attr to true or false string
    if (!isset($data['dropdown']) || $data['dropdown'] === 'auto') {
        $dropdown = count($actions) === 1 ? 'false' : 'true';
    } elseif ($data['dropdown'] === true) {
        $dropdown = 'true';
    } elseif ($data['dropdown'] === false) {
        $dropdown = 'false';
    } else {
        show_php_error(['phperror' => 'unknown dropdown value']);
    }

    // remove labels in actions if needed
    if ($dropdown === 'false') {
        foreach ($actions as $key => $action) {
            unset($actions[$key]['#attr']['label']);
        }
    }

    // set the select fields list
    $query = $list;
    $fields = [];
    $alias = 'b'; // first alias used for select, to prevent field collisions
    foreach ($data['list'] as $field) {
        $id = $field['id'];
        $type = $field['type'];
        $label = $field['label'];
        $fixed = escape_reserved_word($id);
        switch ($type) {
            case 'text':
                $fields[] = $fixed;
                break;
            case 'boolean':
                $fields[] = "IF($fixed != 0, 1, 0) $fixed";
                break;
            case 'hastext':
                $fields[] = "IF($fixed != '', 1, 0) $fixed";
                break;
            case 'select':
                $field2 = $data['select'][$id]['field'];
                $table2 = $data['select'][$id]['table'];
                $fields[] = "IFNULL((SELECT $field2
                    FROM $table2 $alias WHERE $alias.id = a.$fixed), '') $fixed";
                $alias = chr(ord($alias) + 1); // compute the next alias, to prevent field collisions
                break;
            case 'options':
                $cases = [];
                foreach ($data['options'][$id] as $option) {
                    $value2 = $option['value'];
                    if (!is_int($value2)) {
                        $value2 = "'" . str_replace("'", "''", strval($value2)) . "'";
                    }
                    $label2 = str_replace("'", "''", strval($option['label']));
                    $cases[] = "WHEN $value2 THEN '$label2'";
                }
                $cases = implode(' ', $cases);
                $fields[] = "CASE $fixed $cases ELSE '' END $fixed";
                break;
            default:
                show_php_error(['phperror' => "$type not found"]);
        }
    }
    $fields = implode(', ', $fields);
    $query = str_replace('TODO1', $fields, $query);
    $list = $query;

    // set the form fields
    $xml = [];
    foreach ($data['form'] as $field) {
        $id = $field['id'] ?? '';
        $type = $field['type'];
        $label = $field['label'] ?? '';
        $attr = $data['attr'][$id] ?? [];
        foreach ($attr as $key => $val) {
            $attr[$key] = "$key=\"$val\"";
        }
        $attr = implode(' ', $attr);
        switch ($type) {
            case 'text':
            case 'date':
            case 'time':
            case 'datetime':
            case 'checkbox':
            case 'switch':
            case 'integer':
            case 'float':
            case 'color':
            case 'textarea':
            case 'joditeditor':
            case 'codemirror':
                $xml[] = "<$type id=\"$id\" label=\"$label\" $attr/>";
                break;
            case 'select':
                $field2 = $data['select'][$id]['field'];
                $table2 = $data['select'][$id]['table'];
                $where2 = __make_app_file_where($data['select'][$id]);
                $xml[] = "<select id=\"$id\" label=\"$label\" $attr>";
                $xml[] = "<rows eval=\"true\">execute_query_array(\"
                    SELECT '' label, '0' value UNION
                    SELECT $field2 label, id value FROM $table2 $where2\")</rows>";
                $xml[] = '</select>';
                break;
            case 'options':
                $xml[] = "<select id=\"$id\" label=\"$label\" $attr>";
                $xml[] = '<rows>';
                foreach ($data['options'][$id] as $option) {
                    $value2 = $option['value'];
                    $label2 = $option['label'];
                    $xml[] = "<row label=\"$label2\" value=\"$value2\"/>";
                }
                $xml[] = '</rows>';
                $xml[] = '</select>';
                break;
            case 'multiselect':
                $field2 = $data['select'][$id]['field'];
                $table2 = $data['select'][$id]['table'];
                $where2 = __make_app_file_where($data['select'][$id]);
                $xml[] = "<multiselect id=\"$id\" label=\"$label\" $attr>";
                $xml[] = "<rows eval=\"true\">execute_query_array(\"
                    SELECT $field2 label, id value FROM $table2 $where2\")</rows>";
                $xml[] = '</multiselect>';
                break;
            case 'newline':
                $xml[] = "<div col_type='newline'/>";
                break;
            case 'hrline':
                $xml[] = "<hr col_size='xs:12' type='form'/>";
                break;
            default:
                show_php_error(['phperror' => "$type not found"]);
        }
    }
    $xml = '<root>' . implode('', $xml) . '</root>';
    $form = xml2array($xml)['root'];

    // set the col_size if needed
    foreach ($col_size as $key => $val) {
        $col_size[$key] = $data['col_size'] ?? '6';
    }

    if (isset($data['overload'])) {
        $overload = xmlfile2array($data['overload']);
        foreach ($overload as $key => $val) {
            set_array($array, $key, $val);
        }
    }

    // disconnect to the database if needed
    if (!$bool) {
        db_disconnect();
    }

    // end of function
    return $array;
}

/**
 * Make app file where
 *
 * This function returns the where of the rows offered by the select and multiselect
 * widgets of the form, with the optional where of the select spec and, for the table
 * of an app, the list permission of the user, evaluated in each request
 *
 * @select => the select spec of the field, with the table and the where
 */
function __make_app_file_where($select)
{
    $where = $select['where'];
    if (table_exists($select['table'])) {
        $check = "\".check_sql('" . table2app($select['table']) . "', 'list').\"";
        if ($where === '') {
            $where = $check;
        } else {
            $where = "($where) AND $check";
        }
    }
    if ($where !== '') {
        $where = "WHERE $where";
    }
    return $where;
}
