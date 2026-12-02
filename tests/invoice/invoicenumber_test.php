<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Tests for invoice numbers per cost center.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart\invoice;

use local_shopping_cart\hook\invoice_number_sequence;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for invoicenumber.
 */
#[CoversClass(invoicenumber::class)]
#[CoversClass(invoice_number_sequence::class)]
final class invoicenumber_test extends \advanced_testcase {
    /**
     * Resets the database after each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('startinvoicenumber', 'INV-10000', 'local_shopping_cart');
    }

    /**
     * Without cost center sequences all invoices share the site sequence (as before).
     */
    public function test_site_sequence_as_before(): void {
        $this->assertSame('INV-10000', invoicenumber::assign(1, ''));
        $this->assertSame('INV-10001', invoicenumber::assign(2, 'Yoga Anna'));
        $this->assertSame('INV-10002', invoicenumber::assign(3, ''));
    }

    /**
     * The next number is the numeric maximum, not the text maximum (INV-999 > INV-1000 as text).
     */
    public function test_next_number_is_numeric(): void {
        set_config('startinvoicenumber', 'INV-1', 'local_shopping_cart');
        $this->store_invoice(100, 'INV-999');
        $this->store_invoice(101, 'INV-1000');

        $this->assertSame('INV-1001', invoicenumber::assign(1, ''));
        $this->assertSame('INV-1002', invoicenumber::assign(2, ''));
    }

    /**
     * Cost centers listed in the setting get their own gapless sequence.
     */
    public function test_cost_center_sequence_from_setting(): void {
        set_config('invoicenumbercostcenters', "Yoga Anna|YA-|1\nPilates Paul | PP-2026- | 100", 'local_shopping_cart');

        $this->assertSame('YA-1', invoicenumber::assign(1, 'Yoga Anna'));
        $this->assertSame('PP-2026-100', invoicenumber::assign(2, 'Pilates Paul'));
        $this->assertSame('YA-2', invoicenumber::assign(3, 'Yoga Anna'));
        $this->assertSame('INV-10000', invoicenumber::assign(4, 'Other'));
        $this->assertSame('YA-3', invoicenumber::assign(5, 'Yoga Anna'));
    }

    /**
     * A callback can define the sequence of a cost center (e.g. local_marketplace for a new provider).
     */
    public function test_cost_center_sequence_from_hook(): void {
        $this->redirectHook(invoice_number_sequence::class, static function (invoice_number_sequence $hook): void {
            if ($hook->costcenter === 'Yoga Anna') {
                $hook->set_sequence('YA-', 1);
            }
        });

        $this->assertSame('YA-1', invoicenumber::assign(1, 'Yoga Anna'));
        $this->assertSame('INV-10000', invoicenumber::assign(2, 'Other'));
    }

    /**
     * The admin setting wins over the hook.
     */
    public function test_setting_wins_over_hook(): void {
        set_config('invoicenumbercostcenters', 'Yoga Anna|ANNA-|5', 'local_shopping_cart');
        $this->redirectHook(invoice_number_sequence::class, static function (invoice_number_sequence $hook): void {
            $hook->set_sequence('YA-', 1);
        });

        $this->assertSame('ANNA-5', invoicenumber::assign(1, 'Yoga Anna'));
    }

    /**
     * A purchase keeps its number; asking again does not use up a new one.
     */
    public function test_assign_is_idempotent(): void {
        global $DB;
        $this->assertSame('INV-10000', invoicenumber::assign(1, ''));
        $this->assertSame('INV-10000', invoicenumber::assign(1, ''));
        $this->assertSame('INV-10001', invoicenumber::assign(2, ''));
        $this->assertSame(1, $DB->count_records('local_shopping_cart_invoices', ['identifier' => 1]));
    }

    /**
     * The invoice row remembers its cost center.
     */
    public function test_invoice_stores_cost_center(): void {
        global $DB;
        set_config('invoicenumbercostcenters', 'Yoga Anna|YA-|1', 'local_shopping_cart');

        invoicenumber::assign(1, 'Yoga Anna');

        $this->assertSame('Yoga Anna', $DB->get_field('local_shopping_cart_invoices', 'costcenter', ['identifier' => 1]));
        $this->assertSame('YA-1', invoicenumber::get_invoicenumber_by_identifier(1));
    }

    /**
     * The payment_confirmed observer takes the cost center of the purchase from the ledger.
     */
    public function test_save_invoice_number_uses_cost_center_of_purchase(): void {
        global $DB;
        set_config('invoicenumbercostcenters', 'Yoga Anna|YA-|1', 'local_shopping_cart');
        $this->store_ledger(555, '');
        $this->store_ledger(555, 'Yoga Anna');

        $event = \local_shopping_cart\event\payment_confirmed::create([
            'context' => \context_system::instance(),
            'userid' => 2,
            'relateduserid' => 2,
            'other' => ['identifier' => 555, 'price' => 10, 'cart' => '{}', 'component' => 'mod_booking'],
        ]);
        invoicenumber::save_invoice_number($event);

        $this->assertSame('YA-1', invoicenumber::get_invoicenumber_by_identifier(555));
    }

    /**
     * A cancellation of an invoiced purchase takes the next number of the same sequence and points to the invoice.
     */
    public function test_cancellation_takes_next_number_of_same_sequence(): void {
        global $DB;
        set_config('invoicenumbercostcenters', 'Yoga Anna|YA-|1', 'local_shopping_cart');
        invoicenumber::assign(1, 'Yoga Anna');
        invoicenumber::assign(2, '');

        $this->assertSame('YA-2', invoicenumber::assign_cancellation(10, 1));

        $row = $DB->get_record('local_shopping_cart_invoices', ['identifier' => 10]);
        $this->assertSame(invoicenumber::TYPE_CANCELLATION, $row->invoicetype);
        $this->assertSame('Yoga Anna', $row->costcenter);
        $this->assertSame('YA-1', invoicenumber::get_original_invoicenumber(10));
        $this->assertSame('YA-1', invoicenumber::get_invoicenumber_by_identifier(1));
        $this->assertSame('', invoicenumber::get_original_invoicenumber(1));
        $this->assertSame('YA-3', invoicenumber::assign(3, 'Yoga Anna'));
    }

    /**
     * A purchase without invoice number (e.g. no invoicing on the site) gets no cancellation number either.
     */
    public function test_no_cancellation_number_without_invoice(): void {
        global $DB;
        $this->assertSame('', invoicenumber::assign_cancellation(10, 1));
        $this->assertFalse($DB->record_exists('local_shopping_cart_invoices', ['identifier' => 10]));
    }

    /**
     * Buying and cancelling through the cart numbers invoice and cancellation in the same sequence.
     *
     * @runInSeparateProcess
     */
    public function test_purchase_and_cancellation_through_the_cart(): void {
        set_config('invoicingplatform', 'saveinvoicenumber', 'local_shopping_cart');
        $account = \core_payment\helper::save_payment_account((object)['name' => 'Test 1', 'idnumber' => '']);
        \core_payment\helper::save_payment_gateway(
            (object)['accountid' => $account->get('id'), 'gateway' => 'paypal', 'config' => 'T1']
        );
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        \local_shopping_cart\external\add_item_to_cart::execute('local_shopping_cart', 'main', 1, (int)$user->id);
        $purchase = \local_shopping_cart\external\confirm_cash_payment::execute((int)$user->id, '3', 'invoice test');
        $this->assertEquals(1, $purchase['status']);
        $historyitem = \local_shopping_cart\external\get_history_item::execute('local_shopping_cart', 'main', 1, (int)$user->id);
        $identifier = (int)$purchase['identifier'];
        $this->assertSame('INV-10000', invoicenumber::get_invoicenumber_by_identifier($identifier));

        $cancel = \local_shopping_cart\shopping_cart::cancel_purchase(
            1,
            'main',
            (int)$user->id,
            'local_shopping_cart',
            (int)$historyitem['id'],
            1.0
        );
        $this->assertEquals(1, $cancel['success']);

        global $DB;
        $row = $DB->get_record('local_shopping_cart_invoices', ['originalidentifier' => $identifier], '*', MUST_EXIST);
        $this->assertSame('INV-10001', $row->invoiceid);
        $this->assertSame(invoicenumber::TYPE_CANCELLATION, $row->invoicetype);
    }

    /**
     * Stores an invoice like older versions did.
     *
     * @param int $identifier
     * @param string $invoiceid
     */
    private function store_invoice(int $identifier, string $invoiceid): void {
        global $DB;
        $DB->insert_record('local_shopping_cart_invoices', (object)[
            'identifier' => $identifier,
            'invoiceid' => $invoiceid,
            'timecreated' => time(),
        ]);
    }

    /**
     * Stores a ledger row of a purchase.
     *
     * @param int $identifier
     * @param string $costcenter
     */
    private function store_ledger(int $identifier, string $costcenter): void {
        global $DB;
        $DB->insert_record('local_shopping_cart_ledger', (object)[
            'userid' => 2,
            'itemid' => 1,
            'itemname' => 'Item',
            'price' => 10,
            'currency' => 'EUR',
            'componentname' => 'mod_booking',
            'area' => 'option',
            'identifier' => $identifier,
            'payment' => 1,
            'paymentstatus' => 2,
            'costcenter' => $costcenter,
            'usermodified' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }
}
