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

// phpcs:disable PSR1.Classes.ClassDeclaration
// phpcs:disable Squiz.Classes.ValidClassName
// phpcs:disable PSR1.Methods.CamelCapsMethodName
// phpcs:disable PSR1.Files.SideEffects

/**
 * Test crm
 *
 * This test performs some tests to validate the correctness of the quotes
 * app functions (unmake_matrix_data and set_quote), using the web interface
 * since these functions are loaded on demand by the XML router and can't be
 * required directly (their name clashes with other apps that define a
 * function with the same name, such as apps/users/php/matrix.php)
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
require_once 'apps/sales/php/taxes.php';

/**
 * Main class of this unit test
 */
final class test_crm extends TestCase
{
    #[testdox('authtoken action')]
    /**
     * Authtoken
     *
     * This function execute the authtoken rest request, and must to get the
     * json with the valid token to continue in the nexts unit tests
     */
    public function test_authtoken(): array
    {
        $json = test_web_helper('auth/login', [
            'user' => 'admin',
            'pass' => 'admin',
        ], '', '');
        $this->assertSame($json['status'], 'ok');
        $this->assertArrayHasKey('token', $json);
        return $json;
    }

    #[Depends('test_authtoken')]
    #[testdox('quotes functions')]
    /**
     * quotes test
     *
     * This test performs some tests to validate the correctness of the
     * unmake_matrix_data and set_quote functions, exercised through the
     * insert and update rest actions of the quotes app
     */
    public function test_quotes(array $json): void
    {
        $token = $json['token'];

        // Setup the master tax used by lines and taxes
        $query = make_insert_query('app_taxes', [
            'name' => 'IVA test crm',
            'value' => 21,
            'active' => 1,
        ]);
        db_query($query);
        $tax_id = execute_query('SELECT MAX(id) FROM app_taxes');

        // Insert a new quote submitting a real matrix (lines, taxes, totals),
        // this is the only way to make check_real_matrix succeed and reach
        // the real diff logic of unmake_matrix_data, instead of the early
        // return used by simpler tests that submit associative rows
        $json2 = test_web_helper('app/quotes/insert', [
            'customer_name' => 'Test crm customer',
            'lines' => [
                ['Item A', '1', '100', '0', '21', '', '100'],
                ['Item B', '1', '50', '0', '21', '', '50'],
                ['Item to be dropped', '1', '30', '0', '21', '', '30'],
            ],
            'taxes' => [
                ['Tax', 'IVA test crm', '150', '31.5'],
            ],
            'totals' => [
                [180, 37.8, 0, 217.8],
            ],
        ], $token, '');
        $this->assertSame('ok', $json2['status']);
        $quote_id = $json2['created_id'];

        // set_quote must have generated a code, a date and a valid_until,
        // and must have filled in the company_* fields
        $quote = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $this->assertMatchesRegularExpression('/^Q\d{4}-\d+$/', $quote['code']);
        $this->assertSame(current_date(), $quote['date']);
        $this->assertSame(current_date(), $quote['valid_until']);
        $company = execute_query('SELECT * FROM app_company WHERE id = ?', [1]);
        $this->assertSame($company['name'], $quote['company_name']);
        $this->assertSame($company['code'], $quote['company_code']);

        // unmake_matrix_data must have inserted the three submitted lines and
        // the one submitted tax, since the quote didn't have any of them yet
        $lines_array = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(3, $lines_array);
        $this->assertSame('Item A', $lines_array[0]['description']);
        $this->assertSame('Item B', $lines_array[1]['description']);

        $taxes_array = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(1, $taxes_array);

        // Update the quote: line 0 unchanged, line 1 changed, the 3rd line is
        // dropped since it's not part of the submitted matrix, and the tax is
        // submitted unchanged too
        $json3 = test_web_helper("app/quotes/update/$quote_id", [
            'code' => $quote['code'],
            'lines' => [
                [
                    $lines_array[0]['description'],
                    $lines_array[0]['quantity'],
                    $lines_array[0]['price'],
                    $lines_array[0]['discount'],
                    $lines_array[0]['tax_value'],
                    $lines_array[0]['withholding_value'],
                    $lines_array[0]['total'],
                ],
                ['Item C', '3', '10', '0', '21', '', '30'],
            ],
            'taxes' => [
                [
                    'Tax',
                    $taxes_array[0]['tax_name'],
                    $taxes_array[0]['base'],
                    $taxes_array[0]['tax'],
                ],
            ],
            'totals' => [
                [180, 37.8, 0, 217.8],
            ],
        ], $token, '');
        $this->assertSame('ok', $json3['status']);

        $lines_array2 = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $lines_array2);
        $ids2 = array_column($lines_array2, 'id');
        $this->assertContains($lines_array[0]['id'], $ids2);
        $this->assertContains($lines_array[1]['id'], $ids2);
        $this->assertNotContains($lines_array[2]['id'], $ids2);
        $changed_line =
            current(array_filter($lines_array2, fn($row) => $row['id'] === $lines_array[1]['id']));
        $this->assertSame('Item C', $changed_line['description']);

        // Since the quote already had a code, it must not be regenerated
        $quote2 = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $this->assertSame($quote['code'], $quote2['code']);
        $this->assertSame($quote['date'], $quote2['date']);

        // The valid_until received must be stored instead of the current date
        $json4 = test_web_helper("app/quotes/update/$quote_id", [
            'valid_until' => '2030-01-01',
        ], $token, '');
        $this->assertSame('ok', $json4['status']);

        $quote3 = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $this->assertSame('2030-01-01', $quote3['valid_until']);

        // The form only sends the modified fields, by this reason an update
        // without the code and the valid_until must maintain their values
        $json5 = test_web_helper("app/quotes/update/$quote_id", [
            'description' => 'Test crm description',
        ], $token, '');
        $this->assertSame('ok', $json5['status']);

        $quote4 = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $this->assertSame('Test crm description', $quote4['description']);
        $this->assertSame($quote['code'], $quote4['code']);
        $this->assertSame($quote['date'], $quote4['date']);
        $this->assertSame('2030-01-01', $quote4['valid_until']);

        $query = "DELETE FROM app_quotes WHERE id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_lines WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_taxes WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_taxes WHERE id = $tax_id";
        db_query($query);
    }

    #[Depends('test_authtoken')]
    #[testdox('quotes matrix edge cases')]
    /**
     * quotes matrix edge cases test
     *
     * This test performs some tests to validate the correctness of the
     * unmake_matrix_data and set_quote functions when they receive edge
     * case inputs: an empty payload, a fully blank new row (must be
     * dropped silently), a blank existing row (must become a deletion
     * marker) and a leftover row beyond the submitted matrix (must also
     * become a deletion marker)
     */
    public function test_quotes_matrix_edge_cases(array $json): void
    {
        $token = $json['token'];

        // Submitting a completely empty payload must hit the early
        // returns of unmake_matrix_data and set_quote
        $json0 = test_web_helper('app/quotes/insert', [], $token, '');
        $this->assertSame('ko', $json0['status']);

        // Submitting a payload with a "lines" array that is not a real
        // matrix must hit the check_real_matrix guard early return; since
        // the array doesn't get emptied by the guard, the main row ends up
        // inserted before the (still raw) lines array fails its own field
        // validation, so the stray row must be cleaned up too
        $before_id = execute_query('SELECT MAX(id) FROM app_quotes');
        $json0b = test_web_helper('app/quotes/insert', [
            'lines' => [['foo' => 'Item']],
        ], $token, '');
        $this->assertSame('ko', $json0b['status']);
        $after_id = execute_query('SELECT MAX(id) FROM app_quotes');
        if ($after_id > $before_id) {
            db_query("DELETE FROM app_quotes WHERE id = $after_id");
        }

        // Setup a second master tax used by the extra taxes row below
        $query = make_insert_query('app_taxes', [
            'name' => 'IVA test crm 2',
            'value' => 10,
            'active' => 1,
        ]);
        db_query($query);
        $tax_id2 = execute_query('SELECT MAX(id) FROM app_taxes');

        $query = make_insert_query('app_taxes', [
            'name' => 'IVA test crm 3',
            'value' => 21,
            'active' => 1,
        ]);
        db_query($query);
        $tax_id3 = execute_query('SELECT MAX(id) FROM app_taxes');

        // Insert a quote with one line and two taxes
        $json1 = test_web_helper('app/quotes/insert', [
            'customer_name' => 'Test crm edge customer',
            'lines' => [
                ['Keep item', '1', '100', '0', '21', '', '100'],
            ],
            'taxes' => [
                ['Tax', 'IVA test crm 3', '100', '21'],
                ['Tax', 'IVA test crm 2', '50', '5'],
            ],
            'totals' => [
                [150, 26, 0, 176],
            ],
        ], $token, '');
        $this->assertSame('ok', $json1['status']);
        $quote_id = $json1['created_id'];

        $lines_array = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $taxes_array = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(1, $lines_array);
        $this->assertCount(2, $taxes_array);

        // Update only the lines matrix, as the client does when the taxes
        // and the totals are not changed, the existing line must be updated
        // and the taxes must be maintained
        $json1b = test_web_helper("app/quotes/update/$quote_id", [
            'lines' => [
                ['Keep item changed', '1', '100', '0', '21', '', '100'],
            ],
        ], $token, '');
        $this->assertSame('ok', $json1b['status']);
        $lines_array1b = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(1, $lines_array1b);
        $this->assertSame($lines_array[0]['id'], $lines_array1b[0]['id']);
        $this->assertSame('Keep item changed', $lines_array1b[0]['description']);
        $taxes_array1b = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $taxes_array1b);

        // Update only the totals matrix with a different total, the lines
        // must be maintained
        $json1c = test_web_helper("app/quotes/update/$quote_id", [
            'totals' => [
                [150, 26, 0, 177],
            ],
        ], $token, '');
        $this->assertSame('ok', $json1c['status']);
        $lines_array1c = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(1, $lines_array1c);

        $quote = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);

        // Update: blank out the existing line (deletion marker), add a
        // fully blank new line (dropped silently), drop the second tax
        // by not resubmitting it (leftover deletion marker), and
        // resubmit the exact same totals as currently stored, to hit
        // the "no change" branches of the totals box
        $json2 = test_web_helper("app/quotes/update/$quote_id", [
            'code' => $quote['code'],
            'lines' => [
                ['', '', '', '', '', '', ''],
                ['', '', '', '', '', '', ''],
            ],
            'taxes' => [
                [
                    'Tax',
                    $taxes_array[0]['tax_name'],
                    $taxes_array[0]['base'],
                    $taxes_array[0]['tax'],
                ],
            ],
            'totals' => [
                [$quote['subtotal'], $quote['tax'], $quote['withholding'], $quote['total']],
            ],
        ], $token, '');
        $this->assertSame('ok', $json2['status']);

        $lines_array2 = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(0, $lines_array2);

        $taxes_array2 = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(1, $taxes_array2);
        $this->assertSame($taxes_array[0]['id'], $taxes_array2[0]['id']);

        // Update again: submit two brand new lines that are only
        // partially blank (one field left non-blank to avoid the
        // fully-blank early drop), to hit the remaining per-field unset
        // branches of the new-line case; blank out the remaining
        // existing tax (deletion marker), add two brand new partially
        // blank taxes (per-field unset branches) and a brand new fully
        // blank tax (dropped silently)
        $json3 = test_web_helper("app/quotes/update/$quote_id", [
            'code' => $quote['code'],
            'lines' => [
                ['', '', '', '', '', '', '30'],
                ['New item', '', '', '', '', '', ''],
            ],
            'taxes' => [
                ['', '', '', ''],
                ['', '', '50', '10'],
                ['Tax', 'Unknown tax name', '', ''],
                ['', '', '', ''],
            ],
            'totals' => [
                [180, 30, 0, 210],
            ],
        ], $token, '');
        $this->assertSame('ok', $json3['status']);

        $lines_array3 = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $lines_array3);

        $taxes_array3 = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $taxes_array3);

        $query = "DELETE FROM app_quotes WHERE id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_lines WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_taxes WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_taxes WHERE id IN ($tax_id2, $tax_id3)";
        db_query($query);
    }

    #[Depends('test_authtoken')]
    #[testdox('quotes withholding')]
    /**
     * quotes withholding test
     *
     * This test performs some tests to validate the correctness of the
     * unmake_matrix_data function when the lines are using taxes and
     * withholdings, the withholdings must be stored in the lines, in the
     * taxes breakdown using the withholding type and in the totals
     */
    public function test_quotes_withholding(array $json): void
    {
        $token = $json['token'];

        // Setup the master tax and the master withholding used by lines and taxes
        $query = make_insert_query('app_taxes', [
            'type' => 0,
            'name' => 'IVA test crm w',
            'value' => 21,
            'active' => 1,
        ]);
        db_query($query);
        $tax_id = execute_query('SELECT MAX(id) FROM app_taxes');

        $query = make_insert_query('app_taxes', [
            'type' => 1,
            'name' => 'IRPF test crm w',
            'value' => 15,
            'active' => 1,
        ]);
        db_query($query);
        $withholding_id = execute_query('SELECT MAX(id) FROM app_taxes');

        // Insert a new quote where only the first line has withholding, the
        // selects of the document mode are submitted too and must be ignored
        $json2 = test_web_helper('app/quotes/insert', [
            'customer_name' => 'Test crm withholding customer',
            'tax_document' => '21',
            'withholding_document' => '15',
            'lines' => [
                ['Item A', '1', '1000', '0', '21', '15', '1000'],
                ['Item B', '1', '100', '0', '21', '', '100'],
            ],
            'taxes' => [
                ['tax', 'IVA test crm w', '1100', '231'],
                ['withholding', 'IRPF test crm w', '1000', '150'],
            ],
            'totals' => [
                [1100, 231, 150, 1181],
            ],
        ], $token, '');
        $this->assertSame('ok', $json2['status']);
        $quote_id = $json2['created_id'];

        $lines_array = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $lines_array);
        $this->assertEquals($tax_id, $lines_array[0]['tax_id']);
        $this->assertEquals($withholding_id, $lines_array[0]['withholding_id']);
        $this->assertEquals(15, $lines_array[0]['withholding_value']);
        $this->assertEquals($tax_id, $lines_array[1]['tax_id']);
        $this->assertEmpty($lines_array[1]['withholding_id']);
        $this->assertEmpty($lines_array[1]['withholding_value']);

        $taxes_array = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $taxes_array);
        $this->assertEquals(0, $taxes_array[0]['type']);
        $this->assertEquals($tax_id, $taxes_array[0]['tax_id']);
        $this->assertEquals(1, $taxes_array[1]['type']);
        $this->assertEquals($withholding_id, $taxes_array[1]['tax_id']);
        $this->assertSame('IRPF test crm w', $taxes_array[1]['tax_name']);
        $this->assertEquals(15, $taxes_array[1]['tax_value']);
        $this->assertEquals(1000, $taxes_array[1]['base']);
        $this->assertEquals(150, $taxes_array[1]['tax']);

        $quote = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $this->assertEquals(1100, $quote['subtotal']);
        $this->assertEquals(231, $quote['tax']);
        $this->assertEquals(150, $quote['withholding']);
        $this->assertEquals(1181, $quote['total']);

        // Update the quote removing the withholding of the first line, the
        // withholding must disappear from the line, the taxes and the totals
        $json3 = test_web_helper("app/quotes/update/$quote_id", [
            'code' => $quote['code'],
            'lines' => [
                ['Item A', '1', '1000', '0', '21', '', '1000'],
                ['Item B', '1', '100', '0', '21', '', '100'],
            ],
            'taxes' => [
                ['tax', 'IVA test crm w', '1100', '231'],
            ],
            'totals' => [
                [1100, 231, 0, 1331],
            ],
        ], $token, '');
        $this->assertSame('ok', $json3['status']);

        $lines_array2 = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $lines_array2);
        $this->assertEquals(0, $lines_array2[0]['withholding_id']);
        $this->assertEquals(0, $lines_array2[0]['withholding_value']);

        $taxes_array2 = execute_query_array(
            'SELECT * FROM app_quotes_taxes WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(1, $taxes_array2);
        $this->assertEquals(0, $taxes_array2[0]['type']);

        $quote2 = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $this->assertEquals(0, $quote2['withholding']);
        $this->assertEquals(1331, $quote2['total']);

        $query = "DELETE FROM app_quotes WHERE id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_lines WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_taxes WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_taxes WHERE id IN ($tax_id, $withholding_id)";
        db_query($query);
    }

    #[Depends('test_authtoken')]
    #[testdox('quotes numbering')]
    /**
     * quotes numbering test
     *
     * This test performs some tests to validate the correctness of the
     * numbering of the quotes, the next code must be computed using the
     * numeric value of the codes of the current year, and not their text
     */
    public function test_quotes_numbering(array $json): void
    {
        $token = $json['token'];
        $year = date('Y');

        // Setup a code with a big number in the serie of the current year,
        // and another code with a bigger number in the serie of an old year
        $query = make_insert_query('app_quotes', [
            'code' => "Q$year-999999",
            'company_id' => 1,
        ]);
        db_query($query);
        $id1 = execute_query('SELECT MAX(id) FROM app_quotes');

        $query = make_insert_query('app_quotes', [
            'code' => 'Q2000-5000000',
            'company_id' => 1,
        ]);
        db_query($query);
        $id2 = execute_query('SELECT MAX(id) FROM app_quotes');

        // The next code must continue the serie of the current year, the text
        // comparison fails here because 999999 is greater than 1000000
        $json2 = test_web_helper('app/quotes/insert', [
            'customer_name' => 'Test crm numbering customer',
        ], $token, '');
        $this->assertSame('ok', $json2['status']);
        $id3 = $json2['created_id'];
        $code = execute_query('SELECT code FROM app_quotes WHERE id = ?', [$id3]);
        $this->assertSame("Q$year-1000000", $code);

        $json3 = test_web_helper('app/quotes/insert', [
            'customer_name' => 'Test crm numbering customer',
        ], $token, '');
        $this->assertSame('ok', $json3['status']);
        $id4 = $json3['created_id'];
        $code = execute_query('SELECT code FROM app_quotes WHERE id = ?', [$id4]);
        $this->assertSame("Q$year-1000001", $code);

        $query = "DELETE FROM app_quotes WHERE id IN ($id1, $id2, $id3, $id4)";
        db_query($query);
    }

    #[Depends('test_authtoken')]
    #[testdox('quotes products')]
    /**
     * quotes products test
     *
     * This test performs some tests to validate the products search used by
     * the quotes form, that searches the active products by name, code and
     * barcode, and the storage of the product of each line, that is the last
     * column of the lines matrix and is optional
     */
    public function test_quotes_products(array $json): void
    {
        $token = $json['token'];

        // Setup an active and an inactive product with the same prefix
        $query = make_insert_query('app_products', [
            'name' => 'Product test crm',
            'code' => 'PRD-TEST-CRM',
            'barcode' => '8400000000301',
            'price' => 12.5,
            'active' => 1,
        ]);
        db_query($query);
        $product_id = execute_query('SELECT MAX(id) FROM app_products');

        $query = make_insert_query('app_products', [
            'name' => 'Product test crm inactive',
            'code' => 'PRD-TEST-CRM-OFF',
            'price' => 20,
            'active' => 0,
        ]);
        db_query($query);
        $inactive_id = execute_query('SELECT MAX(id) FROM app_products');

        // The search by code returns the label with the code and all the data
        // of the product, and the inactive products are never returned
        $json2 = test_web_helper('app/quotes/list/products', [
            'term' => 'PRD-TEST-CRM',
        ], $token, '');
        $this->assertCount(1, $json2['data']);
        $this->assertSame('Product test crm (PRD-TEST-CRM)', $json2['data'][0]['label']);
        $this->assertEquals($product_id, $json2['data'][0]['value']);
        $this->assertEquals(12.5, $json2['data'][0]['price']);
        $this->assertArrayHasKey('tax_id', $json2['data'][0]);
        $this->assertArrayHasKey('withholding_id', $json2['data'][0]);

        // The search by barcode
        $json2 = test_web_helper('app/quotes/list/products', [
            'term' => '8400000000301',
        ], $token, '');
        $this->assertCount(1, $json2['data']);
        $this->assertEquals($product_id, $json2['data'][0]['value']);

        // Insert a quote where the first line uses the product and the second
        // line is sent without the product column, the products search field is
        // sent too and must be ignored
        $json3 = test_web_helper('app/quotes/insert', [
            'customer_name' => 'Test crm products customer',
            'product' => strval($product_id),
            'lines' => [
                ['Product test crm (PRD-TEST-CRM)', '2', '12.5', '0', '', '', '25', $product_id],
                ['Item B', '1', '10', '0', '', '', '10'],
            ],
            'totals' => [
                [35, 0, 0, 35],
            ],
        ], $token, '');
        $this->assertSame('ok', $json3['status']);
        $quote_id = $json3['created_id'];

        $lines_array = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $lines_array);
        $this->assertEquals($product_id, $lines_array[0]['product_id']);
        $this->assertEmpty($lines_array[1]['product_id']);

        // Update the quote removing the product of the first line, as the client
        // does when the user changes the description of the line
        $quote = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$quote_id]);
        $json4 = test_web_helper("app/quotes/update/$quote_id", [
            'code' => $quote['code'],
            'lines' => [
                ['Other description', '2', '12.5', '0', '', '', '25', ''],
                ['Item B', '1', '10', '0', '', '', '10', ''],
            ],
        ], $token, '');
        $this->assertSame('ok', $json4['status']);

        $lines_array2 = execute_query_array(
            'SELECT * FROM app_quotes_lines WHERE quote_id = ? ORDER BY id ASC',
            [$quote_id]
        );
        $this->assertCount(2, $lines_array2);
        $this->assertEquals(0, $lines_array2[0]['product_id']);
        $this->assertSame('Other description', $lines_array2[0]['description']);

        $query = "DELETE FROM app_quotes WHERE id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_lines WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_quotes_taxes WHERE quote_id = $quote_id";
        db_query($query);
        $query = "DELETE FROM app_products WHERE id IN ($product_id, $inactive_id)";
        db_query($query);
    }

    #[Depends('test_authtoken')]
    #[testdox('quotes companies')]
    /**
     * quotes companies test
     *
     * This test performs some tests to validate the multi-company support of
     * the quotes: the new documents use the requested company when it is
     * active and the default company otherwise, the stored documents can not
     * change their company, each company has its own serie of codes with its
     * prefix, and the list can be filtered by company
     */
    public function test_quotes_companies(array $json): void
    {
        $token = $json['token'];
        $year = date('Y');

        // Setup an active and an inactive company
        $query = make_insert_query('app_company', [
            'name' => 'Company test quotes',
            'active' => 1,
            'prefix' => 'TQ',
            'tax_mode' => 0,
            'withholding_mode' => 1,
        ]);
        db_query($query);
        $company_id = execute_query('SELECT MAX(id) FROM app_company');

        $query = make_insert_query('app_company', [
            'name' => 'Company test quotes inactive',
            'active' => 0,
        ]);
        db_query($query);
        $inactive_id = execute_query('SELECT MAX(id) FROM app_company');

        // The active companies are returned with their modes as integers
        $companies = array_column(get_companies_master(), null, 'id');
        $this->assertArrayHasKey($company_id, $companies);
        $this->assertArrayNotHasKey($inactive_id, $companies);
        $this->assertSame(0, $companies[$company_id]['tax_mode']);
        $this->assertSame(1, $companies[$company_id]['withholding_mode']);

        // The default company is the company marked as default, and the first one
        // when several companies are marked
        $default = execute_query('SELECT `default` FROM app_company WHERE id = ?', [1]);
        db_query(make_update_query('app_company', ['default' => 1], ['id' => 1]));
        $this->assertSame(1, get_default_company());
        db_query(make_update_query('app_company', ['default' => 1], ['id' => $company_id]));
        $this->assertEquals(1, get_default_company());
        db_query(make_update_query('app_company', ['default' => 0], ['id' => 1]));
        $this->assertSame($company_id, get_default_company());
        db_query(make_update_query('app_company', ['default' => $default], ['id' => 1]));
        db_query(make_update_query('app_company', ['default' => 0], ['id' => $company_id]));

        // The new documents use the requested company and its serie
        $ids = [];
        foreach ([1, 2] as $number) {
            $json2 = test_web_helper('app/quotes/insert', [
                'customer_name' => 'Test quotes companies customer',
                'company_id' => $company_id,
            ], $token, '');
            $this->assertSame('ok', $json2['status']);
            $ids[] = $json2['created_id'];
            $row = execute_query('SELECT * FROM app_quotes WHERE id = ?', [end($ids)]);
            $this->assertEquals($company_id, $row['company_id']);
            $this->assertSame('Company test quotes', $row['company_name']);
            $this->assertSame("TQQ$year-$number", $row['code']);
        }

        // The inactive and the unknown companies are replaced by the default company
        foreach ([$inactive_id, 999999] as $requested) {
            $json2 = test_web_helper('app/quotes/insert', [
                'customer_name' => 'Test quotes companies customer',
                'company_id' => $requested,
            ], $token, '');
            $this->assertSame('ok', $json2['status']);
            $ids[] = $json2['created_id'];
            $row = execute_query('SELECT * FROM app_quotes WHERE id = ?', [end($ids)]);
            $this->assertEquals(1, $row['company_id']);
        }

        // The stored documents can not change their company
        $json3 = test_web_helper("app/quotes/update/$ids[0]", [
            'customer_name' => 'Test quotes companies customer updated',
            'company_id' => 1,
        ], $token, '');
        $this->assertSame('ok', $json3['status']);
        $row = execute_query('SELECT * FROM app_quotes WHERE id = ?', [$ids[0]]);
        $this->assertEquals($company_id, $row['company_id']);
        $this->assertSame('Test quotes companies customer updated', $row['customer_name']);

        // The list can be filtered by company
        $json4 = test_web_helper('app/quotes/list/data', [
            'search' => '',
            'company' => $company_id,
        ], $token, '');
        $this->assertEqualsCanonicalizing([$ids[0], $ids[1]], array_column($json4['data'], 'id'));
        $this->assertSame('Total: 2', $json4['footer']);

        $ids = implode(',', $ids);
        $query = "DELETE FROM app_quotes WHERE id IN ($ids)";
        db_query($query);
        $query = "DELETE FROM app_company WHERE id IN ($company_id, $inactive_id)";
        db_query($query);
    }
}
