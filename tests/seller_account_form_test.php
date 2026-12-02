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
 * Tests for the payment account field of items (fixed seller account).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\hook\fixed_item_paymentaccount;
use local_shopping_cart\local\seller_account;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Tests for the payment account handling of shopping_cart_handler.
 */
#[CoversClass(shopping_cart_handler::class)]
final class seller_account_form_test extends \advanced_testcase {
    /** @var \stdClass Course of the provider. */
    private \stdClass $course;

    /** @var int Payment account of the provider (course context). */
    private int $provideraccount;

    /** @var int Payment account of another provider (other course). */
    private int $otheraccount;

    /** @var int Payment account of the platform (system context). */
    private int $platformaccount;

    /**
     * Payment accounts in two courses and the system context.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        $this->course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $this->provideraccount = $this->create_payment_account(\context_course::instance($this->course->id), 'Provider A');
        $this->otheraccount = $this->create_payment_account(\context_course::instance($other->id), 'Provider B');
        $this->platformaccount = $this->create_payment_account(\context_system::instance(), 'Platform');
        set_config('accountid', $this->platformaccount, 'local_shopping_cart');
    }

    /**
     * A provider saving an option cannot change the fixed account; a manipulated post is ignored.
     */
    public function test_save_enforces_fixed_account_for_provider(): void {
        $this->fix_account();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->save(42, $this->otheraccount);

        $this->assertSame($this->provideraccount, seller_account::get_item_paymentaccountid('mod_booking', 'option', 42));
    }

    /**
     * Admins can override the fixed account.
     */
    public function test_save_lets_admin_override(): void {
        $this->fix_account();
        $this->setAdminUser();

        $this->save(42, $this->platformaccount);

        $this->assertSame($this->platformaccount, seller_account::get_item_paymentaccountid('mod_booking', 'option', 42));
    }

    /**
     * Without a submitted value (e.g. import without the column) the fixed account is stored, not the default.
     */
    public function test_save_without_value_uses_fixed_account(): void {
        $this->fix_account();
        $this->setAdminUser();

        $this->save(42, null);

        $this->assertSame($this->provideraccount, seller_account::get_item_paymentaccountid('mod_booking', 'option', 42));
    }

    /**
     * Without a fixed account a provider's save keeps the stored account (behaviour as before).
     */
    public function test_save_without_fixed_account_keeps_stored_account(): void {
        $this->setAdminUser();
        $this->save(42, $this->provideraccount);
        $this->setUser($this->getDataGenerator()->create_user());

        $this->save(42, $this->otheraccount);

        $this->assertSame($this->provideraccount, seller_account::get_item_paymentaccountid('mod_booking', 'option', 42));
    }

    /**
     * Providers see the fixed account read-only, without a select.
     */
    public function test_definition_shows_fixed_account_read_only(): void {
        $this->fix_account();
        $this->setUser($this->getDataGenerator()->create_user());

        $mform = $this->definition(42);

        $this->assertFalse($mform->elementExists('sch_paymentaccountid'));
        $this->assertTrue($mform->elementExists('sch_paymentaccountid_fixed'));
        $this->assertStringContainsString('Provider A', $mform->getElement('sch_paymentaccountid_fixed')->toHtml());
    }

    /**
     * Admins choose from the accounts of the item's context (its course and the system), not of other courses.
     */
    public function test_definition_lists_accounts_of_the_context(): void {
        $this->setAdminUser();

        $mform = $this->definition(42);

        $select = $mform->getElement('sch_paymentaccountid');
        $values = [];
        foreach ($select->_options as $option) {
            $values[] = (int)$option['attr']['value'];
        }
        sort($values);
        $expected = [$this->provideraccount, $this->platformaccount];
        sort($expected);
        $this->assertSame($expected, $values);
    }

    /**
     * Without a fixed account providers see no payment account field (behaviour as before).
     */
    public function test_definition_without_fixed_account_for_provider(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $mform = $this->definition(42);

        $this->assertFalse($mform->elementExists('sch_paymentaccountid'));
        $this->assertFalse($mform->elementExists('sch_paymentaccountid_fixed'));
    }

    /**
     * Fixes the provider's account for items in the provider's course.
     */
    private function fix_account(): void {
        $coursecontext = \context_course::instance($this->course->id);
        $accountid = $this->provideraccount;
        $this->redirectHook(
            fixed_item_paymentaccount::class,
            static function (fixed_item_paymentaccount $hook) use ($coursecontext, $accountid): void {
                if ($hook->context && $hook->context->id === $coursecontext->id) {
                    $hook->set_paymentaccountid($accountid);
                }
            }
        );
    }

    /**
     * Saves the cart fields of an item like the option form does.
     *
     * @param int $itemid
     * @param int|null $submitted Submitted payment account, null if the field was not submitted.
     */
    private function save(int $itemid, ?int $submitted): void {
        $formdata = (object)['id' => $itemid];
        if ($submitted !== null) {
            $formdata->sch_paymentaccountid = $submitted;
        }
        $handler = new shopping_cart_handler('mod_booking', 'option', $itemid, \context_course::instance($this->course->id));
        $handler->save_data($formdata, (object)['id' => $itemid]);
    }

    /**
     * Builds the cart fields of an item like the option form does.
     *
     * @param int $itemid
     * @return \MoodleQuickForm
     */
    private function definition(int $itemid): \MoodleQuickForm {
        $mform = new \MoodleQuickForm('test', 'post', '');
        $formdata = ['id' => $itemid];
        $handler = new shopping_cart_handler('mod_booking', 'option', $itemid, \context_course::instance($this->course->id));
        $handler->definition($mform, $formdata);
        return $mform;
    }

    /**
     * Creates an enabled payment account with an enabled gateway in a context.
     *
     * @param \context $context
     * @param string $name
     * @return int
     */
    private function create_payment_account(\context $context, string $name): int {
        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['contextid' => $context->id, 'name' => $name, 'gateways' => 'paypal']);
        return (int)$account->get('id');
    }
}
