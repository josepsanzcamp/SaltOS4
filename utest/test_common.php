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

// phpcs:disable PSR1.Classes.ClassDeclaration
// phpcs:disable Squiz.Classes.ValidClassName
// phpcs:disable PSR1.Methods.CamelCapsMethodName
// phpcs:disable PSR1.Files.SideEffects

/**
 * Test common
 *
 * This test performs some tests to validate the correctness
 * of the common functions
 */

/**
 * Importing namespaces
 */
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\Depends;

/**
 * Loading helper function
 *
 * This file contains the needed function used by the unit tests
 */
require_once 'lib/utestlib.php';
require_once 'php/lib/version.php';
require_once 'apps/common/php/pdf.php';
require_once 'apps/common/php/default.php';
require_once 'apps/common/php/datefilter.php';

/**
 * Main class of this unit test
 */
final class test_common extends TestCase
{
    #[testdox('common functions')]
    /**
     * common test
     *
     * This test performs some tests to validate the correctness
     * of the common functions
     */
    public function test_common(): void
    {
        $name = execute_query('SELECT name FROM app_customers WHERE id=100');

        $json = test_cli_helper('app/customers/update/100', ['name' => ''], '', '', 'admin');
        $this->assertSame($json['status'], 'ok');

        $json = test_cli_helper('app/customers/update/100', ['name' => $name], '', '', 'admin');
        $this->assertSame($json['status'], 'ok');

        $json = test_cli_helper('app/customers/view/version/100', [], '', '', 'admin');
        $this->assertIsArray($json);
        $this->assertStringContainsString('jspreadsheet', sprintr($json));

        $json = test_cli_helper('app/customers/view/log/100', [], '', '', 'admin');
        $this->assertIsArray($json);
        $this->assertStringContainsString('jspreadsheet', sprintr($json));

        $this->assertSame(del_version('customers', 100), 1);
        $this->assertEquals(del_version('customers', 100), 1);

        $this->assertSame('apps/sales/xml/invoices_pdf.xml', detect_pdf_file('invoices'));
        $this->assertTrue(exists_pdf_file('invoices'));

        $this->assertSame('apps/crm/xml/customers_pdf.xml', detect_pdf_file('customers'));
        $this->assertFalse(exists_pdf_file('customers'));
    }

    #[testdox('make_app_file functions')]
    /**
     * make_app_file test
     *
     * This test performs some tests to validate the correctness of the
     * make_app_file function, used to convert a quick app yaml spec into
     * its equivalent xml file
     */
    public function test_make_app_file(): void
    {
        // meetings.yaml uses dropdown: true, to cover the explicit true branch
        $data = yaml_parse_file('apps/crm/xml/meetings.yaml');
        $this->assertSame(true, $data['dropdown']);

        // Add a multiselect field, to cover the multiselect branch
        $data['form'][] = ['extra_multi', 'multiselect', 'Extra Multi'];
        $data['select'][] = ['extra_multi', 'app_customers', 'name'];

        // Add a field with a fixed list of options, to cover the options branches
        $data['list'][] = ['extra_option', 'options', 'Extra Option'];
        $data['form'][] = ['extra_option', 'options', 'Extra Option'];
        $data['options'] = [
            'extra_option' => [
                ['one', "One's"],
                [2, 'Two'],
            ],
        ];

        // Add a select with a where, to cover the where branch
        $data['form'][] = ['extra_where', 'select', 'Extra Where'];
        $data['select'][] = ['extra_where', 'app_customers', 'name', 'active = 1'];

        // Add a newline and a hrline field, to cover both branches
        $data['form'][] = ['nl1', 'newline', ''];
        $data['form'][] = ['hr1', 'hrline', ''];

        // Add an overload file, to cover the overload branch
        $data['overload'] = 'apps/common/xml/navbar.xml';

        $array = make_app_file($data);
        $this->assertIsArray($array);
        $this->assertSame(
            'true',
            $array['list#1']['value']['layout']['value']['row#1']['value']['table']['#attr']['dropdown']
        );
        $this->assertArrayHasKey('navbar', $array);
        $this->assertStringContainsString(
            "CASE extra_option WHEN 'one' THEN 'One''s' WHEN 2 THEN 'Two' ELSE '' END extra_option",
            $array['list#2']['value']['data']['value']
        );
        $form = json_encode($array['_form']);
        $this->assertStringContainsString('"value":"2"', $form);
        // The rows of the selects of the tables of the apps are filtered by the list permission
        $check = "check_sql('customers', 'list')";
        $this->assertStringContainsString("FROM app_customers WHERE (active = 1) AND \\\".$check", $form);
        $this->assertStringContainsString("FROM app_customers WHERE \\\".$check", $form);
        $this->assertStringNotContainsString('FROM app_customers\")', $form);

        // Cover the auto detection of the dropdown attr
        $data2 = yaml_parse_file('apps/crm/xml/meetings.yaml');
        unset($data2['dropdown']);
        $array2 = make_app_file($data2);
        $this->assertSame(
            'true',
            $array2['list#1']['value']['layout']['value']['row#1']['value']['table']['#attr']['dropdown']
        );
    }

    #[testdox('datefilter functions')]
    /**
     * datefilter test
     *
     * This test performs some tests to validate the correctness of the date filter of the
     * lists, the datefilter key of the yaml apps, the fields of the search form and the
     * condition of the range of dates
     */
    public function test_datefilter(): void
    {
        // meetings.yaml uses the datefilter key with the start_time field
        $data = yaml_parse_file('apps/crm/xml/meetings.yaml');
        $this->assertSame('start_time', $data['datefilter']);
        $array = make_app_file($data);
        $div = $array['list#1']['value']['layout']['value']['div'];
        $this->assertStringStartsWith('add_datefilter_fields(', $div['value']);
        // The require must be processed before the eval
        $this->assertSame(['require', 'eval'], array_keys($div['#attr']));
        $data = $array['list#2']['value']['data']['value'];
        $total = $array['list#2']['value']['temp#1']['value'];
        $this->assertStringContainsString("make_datefilter_query('start_time')", $data);
        $this->assertStringContainsString("make_datefilter_query('start_time')", $total);
        // The query of the total keeps its count, without the fields and the limit of the list
        $this->assertStringContainsString('SELECT COUNT(*) total', $total);
        $this->assertStringNotContainsString('LIMIT', $total);

        // Without the datefilter key the list does not use the date filter
        $data = yaml_parse_file('apps/crm/xml/meetings.yaml');
        unset($data['datefilter']);
        $array = make_app_file($data);
        $div = $array['list#1']['value']['layout']['value']['div'];
        $this->assertStringStartsWith('xmlfile2array(', $div['value']);
        $this->assertStringNotContainsString('make_datefilter_query', sprintr($array));
        $this->assertStringNotContainsString('TODO2', sprintr($array));

        // The fields are added to the first row of the search form
        $div = add_datefilter_fields(xmlfile2array('apps/common/xml/filter.xml')['div']);
        $row = $div['value']['div']['value']['row']['value'];
        $this->assertSame('date1', $row['date']['#attr']['id']);
        $this->assertSame('date2', $row['date#1']['#attr']['id']);

        // The condition of the range, both dates are optional and are normalized
        set_data('json/date1', '');
        set_data('json/date2', '');
        $this->assertSame('1 = 1', make_datefilter_query('start_time'));
        set_data('json/date1', '2026-11-03');
        $this->assertSame("(DATE(start_time) >= DATE('2026-11-03'))", make_datefilter_query('start_time'));
        set_data('json/date2', '2026/11/30');
        $this->assertSame(
            "(DATE(start_time) >= DATE('2026-11-03') AND DATE(start_time) <= DATE('2026-11-30'))",
            make_datefilter_query('start_time')
        );
        set_data('json/date1', '');
        set_data('json/date2', "2026-11-30' OR 1 = 1");
        $this->assertStringNotContainsString('OR', make_datefilter_query('start_time'));
        set_data('json/date2', '');

        // The check of the dates of the lists that are not read from a database
        $this->assertTrue(check_datefilter('2026-11-03 10:00:00'));
        set_data('json/date1', '2026-11-03');
        set_data('json/date2', '2026-11-04');
        $this->assertFalse(check_datefilter('2026-11-02 23:59:59'));
        $this->assertTrue(check_datefilter('2026-11-03 00:00:00'));
        $this->assertTrue(check_datefilter('2026-11-04 23:59:59'));
        $this->assertFalse(check_datefilter('2026-11-05'));
        set_data('json/date1', '');
        set_data('json/date2', '');

        // The rows of the list are limited to the range, and the total too
        $json = test_cli_helper('app/loginslog/list/data', [
            'date1' => '2026-11-03',
            'date2' => '2026-11-03',
        ], '', '', 'admin');
        $this->assertIsArray($json);
        foreach ($json['data'] as $row) {
            $this->assertStringStartsWith('2026-11-03', $row['created_at']);
        }
        $this->assertSame(sprintf('Total: %d', count($json['data'])), $json['footer']);

        test_external_exec('php/datefilter1.php', 'phperror.log', 'search form row not found');
    }
}
