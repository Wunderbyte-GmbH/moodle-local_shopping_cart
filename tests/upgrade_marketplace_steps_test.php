<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_shopping_cart;

use advanced_testcase;
use xmldb_field;
use xmldb_file;
use xmldb_index;
use xmldb_table;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->dirroot . '/local/shopping_cart/db/upgrade.php');

/**
 * The upgrade steps of the marketplace payments (2026122200, 2026122201 and 2026122202).
 *
 * The savepoint test only checks the numbers of the steps. This test runs them and compares the
 * tables they leave behind with db/install.xml: an upgraded site and a new installation must end
 * up with the same tables, fields and indexes.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::xmldb_local_shopping_cart_upgrade
 */
final class upgrade_marketplace_steps_test extends advanced_testcase {
    /** @var int The version of release 2.2.3, the last one without the steps. */
    private const RELEASE_223 = 2026120900;

    /**
     * A site with the tables of release 2.2.3 has the tables of a new installation after the upgrade.
     *
     * @return void
     */
    public function test_upgrade_from_223_leads_to_the_schema_of_a_new_installation(): void {
        $this->resetAfterTest();

        $this->assertSame([], $this->schema_errors(), 'The test site does not match db/install.xml before the test.');

        $this->downgrade_schema_to_223();
        // Control: the comparison really notices what the steps have to add.
        $errors = $this->schema_errors();
        foreach (
            [
                'local_shopping_cart_invoices',
                'local_shopping_cart_invoiceseq',
                'local_shopping_cart_coupons',
                'local_shopping_cart_ledger',
                'local_shopping_cart_refund',
            ] as $tablename
        ) {
            $this->assertArrayHasKey($tablename, $errors, "The schema of 2.2.3 should differ in $tablename.");
        }

        // The savepoints must not look like a downgrade.
        set_config('version', self::RELEASE_223, 'local_shopping_cart');
        $this->assertTrue(xmldb_local_shopping_cart_upgrade(self::RELEASE_223));

        $this->assertSame([], $this->schema_errors());
        // The comparison with install.xml does not tell a unique index from a normal one.
        $this->assertFalse($this->coupon_index_is_unique(), 'The same coupon code has to be possible once per cost center.');
        $this->assertEquals(2026122202, get_config('local_shopping_cart', 'version'));
    }

    /**
     * The steps run through on a site that already has their tables and fields.
     *
     * They were developed with numbers that were not above release 2.2.3 and got new numbers later,
     * so sites that used a development version run them a second time.
     *
     * @return void
     */
    public function test_steps_can_run_on_a_site_that_already_has_the_changes(): void {
        $this->resetAfterTest();

        set_config('version', self::RELEASE_223, 'local_shopping_cart');
        $this->assertTrue(xmldb_local_shopping_cart_upgrade(self::RELEASE_223));

        $this->assertSame([], $this->schema_errors());
    }

    /**
     * Takes back what the three steps add, so the tables look like in release 2.2.3.
     *
     * @return void
     */
    private function downgrade_schema_to_223(): void {
        global $DB;
        $dbman = $DB->get_manager();

        $dbman->drop_table(new xmldb_table('local_shopping_cart_invoiceseq'));
        $dbman->drop_table(new xmldb_table('local_shopping_cart_refund'));

        $dropfields = [
            'local_shopping_cart_invoices' => ['costcenter', 'invoicetype', 'originalidentifier'],
            'local_shopping_cart_coupons' => ['costcenter'],
            'local_shopping_cart_ledger' => ['refundid', 'parentledgerid'],
        ];
        foreach ($dropfields as $tablename => $fieldnames) {
            $table = new xmldb_table($tablename);
            foreach ($fieldnames as $fieldname) {
                $dbman->drop_field($table, new xmldb_field($fieldname));
            }
        }

        // In 2.2.3 the coupon code was unique.
        $table = new xmldb_table('local_shopping_cart_coupons');
        $dbman->drop_index($table, new xmldb_index('coupon_idx', XMLDB_INDEX_NOTUNIQUE, ['coupon']));
        $dbman->add_index($table, new xmldb_index('coupon_idx', XMLDB_INDEX_UNIQUE, ['coupon']));
        $this->assertTrue($this->coupon_index_is_unique());
    }

    /**
     * Whether the index on the coupon code is a unique one.
     *
     * @return bool
     */
    private function coupon_index_is_unique(): bool {
        global $DB;

        foreach ($DB->get_indexes('local_shopping_cart_coupons') as $index) {
            if ($index['columns'] === ['coupon']) {
                return (bool)$index['unique'];
            }
        }
        $this->fail('The coupons table has no index on the coupon code.');
    }

    /**
     * Compares the tables of the plugin in the database with db/install.xml.
     *
     * @return array The differences, indexed by table name. Empty when there are none.
     */
    private function schema_errors(): array {
        global $CFG, $DB;

        $xmldbfile = new xmldb_file($CFG->dirroot . '/local/shopping_cart/db/install.xml');
        $this->assertTrue($xmldbfile->loadXMLStructure(), 'db/install.xml could not be read.');

        // The tables of all other plugins are "extra tables" for the file of one plugin.
        return $DB->get_manager()->check_database_schema($xmldbfile->getStructure(), ['extratables' => false]);
    }
}
