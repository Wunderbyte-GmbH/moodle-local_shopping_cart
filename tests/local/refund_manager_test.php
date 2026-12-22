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

namespace local_shopping_cart\local;

use local_shopping_cart\event\item_refunded;
use local_shopping_cart\event\refund_required;
use local_shopping_cart\hook\gateway_refund;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Refunds to the original payment method while credits are disabled (#2637).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(refund_manager::class)]
#[CoversClass(gateway_refund::class)]
#[CoversClass(item_refunded::class)]
final class refund_manager_test extends \advanced_testcase {
    /** @var int Cart identifier of the purchase. */
    private const IDENTIFIER = 5001;

    /** @var \stdClass Customer. */
    private \stdClass $customer;

    /** @var int Sale row in the ledger. */
    private int $saleid;

    /** @var gateway_refund[] Hooks the gateway saw. */
    private array $asked = [];

    /**
     * Customer with a paid purchase of 25 EUR on payment account 7; credits disabled.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        set_config('disablecredits', 1, 'local_shopping_cart');
        $this->customer = $this->getDataGenerator()->create_user();
        $this->saleid = (int)$DB->insert_record('local_shopping_cart_ledger', (object)[
            'userid' => $this->customer->id,
            'itemid' => 11,
            'itemname' => 'Yoga',
            'price' => 25.00,
            'tax' => 4.17,
            'taxpercentage' => 0.2,
            'discount' => 0,
            'credits' => 0,
            'fee' => 0,
            'currency' => 'EUR',
            'componentname' => 'mod_booking',
            'area' => 'option',
            'costcenter' => 'Yoga Anna',
            'identifier' => self::IDENTIFIER,
            'payment' => LOCAL_SHOPPING_CART_PAYMENT_METHOD_ONLINE,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
            'accountid' => 7,
            'usermodified' => $this->customer->id,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * A gateway that answers with the given outcomes, one per call (the last one repeats).
     *
     * @param array $answers [status, refundid, error] per call; null = no answer.
     */
    private function gateway(array $answers): void {
        $this->redirectHook(gateway_refund::class, function (gateway_refund $hook) use (&$answers): void {
            $this->asked[] = $hook;
            $answer = count($answers) > 1 ? array_shift($answers) : $answers[0];
            if ($answer !== null) {
                $hook->set_result(...$answer);
            }
        });
    }

    /**
     * Requests the refund of 20 EUR for the purchase (5 EUR cancellation fee).
     *
     * @return \stdClass
     */
    private function request(): \stdClass {
        return refund_manager::request(
            (int)$this->customer->id,
            20.00,
            5.00,
            'EUR',
            'Yoga Anna',
            refund_required::REASON_CANCELLATION,
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 11, 'identifier' => self::IDENTIFIER]
        );
    }

    /**
     * The gateway refunds at once: a refund row with negative price goes to the ledger and item_refunded is fired.
     */
    public function test_gateway_refund_succeeds(): void {
        global $DB;
        $this->gateway([[gateway_refund::STATUS_SUCCEEDED, 're_1', null]]);
        $sink = $this->redirectEvents();

        $row = $this->request();

        $hook = $this->asked[0];
        $this->assertSame([7, 'local_shopping_cart', 'main', self::IDENTIFIER, 2000, 'EUR'], [
            $hook->paymentaccountid, $hook->component, $hook->paymentarea, $hook->identifier, $hook->amount, $hook->currency,
        ]);
        $this->assertSame('shoppingcart-refund-' . $row->id . '-0', $hook->idempotencykey);
        $this->assertSame(refund_manager::STATUS_SUCCEEDED, $row->status);
        $this->assertSame('re_1', $row->refundid);
        $this->assertEquals(5.00, $row->fee);

        $ledger = $DB->get_record('local_shopping_cart_ledger', ['id' => $row->refundledgerid]);
        $this->assertEquals(-20.00, $ledger->price);
        $this->assertEquals(-3.34, $ledger->tax);
        $this->assertEquals(LOCAL_SHOPPING_CART_PAYMENT_METHOD_GATEWAY_REFUND, $ledger->payment);
        $this->assertEquals($this->saleid, $ledger->parentledgerid);
        $this->assertSame('re_1', $ledger->refundid);
        $this->assertEquals(7, $ledger->accountid);
        $this->assertNotEquals(self::IDENTIFIER, $ledger->identifier, 'own identifier for its own receipt');

        $events = $sink->get_events();
        $this->assertCount(1, $events, 'no checkout_completed for the refund row');
        $this->assertInstanceOf(item_refunded::class, $events[0]);
        $this->assertSame(7, $events[0]->other['accountid']);
        $this->assertSame((int)$row->refundledgerid, $events[0]->other['ledgerid']);
        $this->assertSame($this->saleid, $events[0]->other['parentledgerid']);
        $this->assertSame([], refund_manager::get_open());
    }

    /**
     * A pending refund is asked again with the same key until it succeeds; only then is the ledger written.
     */
    public function test_pending_refund_completes_later(): void {
        global $DB;
        $this->gateway([[gateway_refund::STATUS_PENDING, 're_1', null], [gateway_refund::STATUS_SUCCEEDED, 're_1', null]]);

        $row = $this->request();
        $this->assertSame(refund_manager::STATUS_PENDING, $row->status);
        $this->assertFalse($DB->record_exists('local_shopping_cart_ledger', ['parentledgerid' => $this->saleid]));

        $this->assertSame(0, refund_manager::process_open());

        $this->assertSame($this->asked[0]->idempotencykey, $this->asked[1]->idempotencykey);
        $this->assertSame(refund_manager::STATUS_SUCCEEDED, refund_manager::get($row->id)->status);
        $this->assertTrue($DB->record_exists('local_shopping_cart_ledger', ['parentledgerid' => $this->saleid]));
    }

    /**
     * Failed attempts are retried with the same key; after MAX_ATTEMPTS the admins are told, a cashier retries
     * with a new key.
     */
    public function test_failed_refund_retries_and_notifies(): void {
        $this->gateway([[gateway_refund::STATUS_FAILED, null, 'insufficient_funds']]);
        $sink = $this->redirectMessages();

        $row = $this->request();
        refund_manager::process_open();
        refund_manager::process_open();
        refund_manager::process_open();

        $row = refund_manager::get($row->id);
        $this->assertSame(refund_manager::STATUS_FAILED, $row->status);
        $this->assertEquals(3, $row->attempts);
        $this->assertSame('insufficient_funds', $row->lasterror);
        $this->assertCount(3, $this->asked, 'no further automatic attempt');
        $this->assertCount(1, array_unique(array_map(fn($hook) => $hook->idempotencykey, $this->asked)));
        $this->assertNotEmpty($sink->get_messages_by_component_and_type('local_shopping_cart', 'refundrequired'));
        $this->assertCount(1, refund_manager::get_open());

        refund_manager::retry((int)$row->id);
        $this->assertSame('shoppingcart-refund-' . $row->id . '-1', end($this->asked)->idempotencykey);
    }

    /**
     * Without a gateway answer the refund waits for a cashier, who confirms it as paid back outside the cart.
     */
    public function test_external_refund_confirmed_by_cashier(): void {
        global $DB;
        $this->gateway([null]);
        $sink = $this->redirectEvents();

        $row = $this->request();

        $this->assertSame(refund_manager::STATUS_EXTERNAL_PENDING, $row->status);
        $required = array_filter($sink->get_events(), fn($event) => $event instanceof refund_required);
        $this->assertCount(1, $required, 'admins are told');
        $sink->clear();

        $row = refund_manager::confirm_external((int)$row->id, 'Transfer 2026-12-09');

        $this->assertSame(refund_manager::STATUS_EXTERNAL_CONFIRMED, $row->status);
        $ledger = $DB->get_record('local_shopping_cart_ledger', ['id' => $row->refundledgerid]);
        $this->assertEquals(LOCAL_SHOPPING_CART_PAYMENT_METHOD_REFUNDED_EXTERNALLY, $ledger->payment);
        $this->assertSame('Transfer 2026-12-09', $ledger->annotation);
        $this->assertNull($ledger->refundid);
        $this->assertInstanceOf(item_refunded::class, $sink->get_events()[0]);
        $this->assertSame('external_confirmed', $sink->get_events()[0]->other['status']);

        $this->expectException(\moodle_exception::class);
        refund_manager::confirm_external((int)$row->id);
    }

    /**
     * A disputed payment, or a purchase without sale row, has to be paid back outside the cart.
     */
    public function test_disputed_or_unknown_payment_goes_external(): void {
        $this->gateway([[gateway_refund::STATUS_DISPUTED, null, null]]);
        $this->assertSame(refund_manager::STATUS_EXTERNAL_PENDING, $this->request()->status);

        $unknown = refund_manager::request(
            (int)$this->customer->id,
            10.00,
            0,
            'EUR',
            '',
            refund_required::REASON_UNDELIVERED,
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 99]
        );
        $this->assertSame(refund_manager::STATUS_EXTERNAL_PENDING, $unknown->status);
        $this->assertSame('no payment found', $unknown->lasterror);
        $this->assertCount(1, $this->asked, 'the gateway is not asked without payment');
    }

    /**
     * A succeeded refund cannot be retried.
     */
    public function test_only_failed_refunds_can_be_retried(): void {
        $this->gateway([[gateway_refund::STATUS_SUCCEEDED, 're_1', null]]);
        $row = $this->request();

        $this->expectException(\moodle_exception::class);
        refund_manager::retry((int)$row->id);
    }

    /**
     * Unknown statuses are refused.
     */
    public function test_hook_refuses_unknown_status(): void {
        $hook = new gateway_refund(7, 'local_shopping_cart', 'main', 1, 100, 'EUR', 'cancellation', 'key');
        $this->assertFalse($hook->is_answered());
        $this->expectException(\coding_exception::class);
        $hook->set_result('done');
    }
}
