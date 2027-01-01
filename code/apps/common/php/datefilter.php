<?php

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

declare(strict_types=1);

/**
 * Date filter helper module
 *
 * This file contains the functions of the date filter of the lists of the apps, the filter
 * adds the from date and the until date fields to the search form and limits the rows of the
 * list to the dates of the range, it is used by the apps defined in yaml with the datefilter
 * key and it can be used by the apps defined in xml
 */

/**
 * Add date filter fields
 *
 * This function adds the from date and the until date fields to the first row of the search
 * form of the filter panel, after the search field
 *
 * @div => the filter panel, as returned by the filter.xml file
 *
 * Returns the filter panel with the date fields
 */
function add_datefilter_fields($div)
{
    $row = &$div['value']['div']['value']['row']['value'];
    if (!isset($row)) {
        show_php_error(['phperror' => 'search form row not found']);
    }
    $xml = '<root>
                <date id="date1" label="From date" col_size="xs:6"/>
                <date id="date2" label="Until date" col_size="xs:6"/>
            </root>';
    $row = array_merge($row, xml2array($xml)['root']);
    return $div;
}

/**
 * Make date filter query
 *
 * This function returns the condition that limits the field to the range of the from date
 * and the until date of the search, both dates are included and both are optional, the dates
 * are normalized with dateval before using them
 *
 * @field => the field of the table filtered by the dates
 *
 * Returns the condition of the range, or 1 = 1 when there are no dates
 */
function make_datefilter_query($field)
{
    $field = escape_reserved_word($field);
    $query = [];
    $date1 = strval_protected(get_data('json/date1'));
    if ($date1 !== '') {
        $date1 = dateval($date1);
        $query[] = "DATE($field) >= DATE('$date1')";
    }
    $date2 = strval_protected(get_data('json/date2'));
    if ($date2 !== '') {
        $date2 = dateval($date2);
        $query[] = "DATE($field) <= DATE('$date2')";
    }
    if (!count($query)) {
        return '1 = 1';
    }
    return '(' . implode(' AND ', $query) . ')';
}

/**
 * Check date filter
 *
 * This function returns if a date is inside the range of the from date and the until date
 * of the search, it is the version of make_datefilter_query used by the lists that are not
 * read from a database
 *
 * @datetime => the date or the datetime to check
 *
 * Returns true when the date is inside the range or when there are no dates
 */
function check_datefilter($datetime)
{
    $date = dateval($datetime);
    $date1 = strval_protected(get_data('json/date1'));
    if ($date1 !== '' && $date < dateval($date1)) {
        return false;
    }
    $date2 = strval_protected(get_data('json/date2'));
    if ($date2 !== '' && $date > dateval($date2)) {
        return false;
    }
    return true;
}
