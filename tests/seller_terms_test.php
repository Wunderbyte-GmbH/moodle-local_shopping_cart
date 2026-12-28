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

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\hook\seller_terms as seller_terms_hook;
use local_shopping_cart\hook\seller_terms_accepted;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\local\checkout_process\checkout_manager;
use local_shopping_cart\local\checkout_process\items\termsandconditions;
use local_shopping_cart\local\checkout_process\steps\termsandconditions_form;
use local_shopping_cart\local\seller_terms;

/**
 * Terms of the seller in the checkout: shown, required on the server, bound to one text and reported with the order.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_shopping_cart\local\seller_terms
 * @covers     \local_shopping_cart\hook\seller_terms
 * @covers     \local_shopping_cart\hook\seller_terms_accepted
 * @covers     \local_shopping_cart\local\checkout_process\items\termsandconditions
 */
final class seller_terms_test extends \advanced_testcase {
    /** @var string Reference the seller answers with, empty for a seller without terms. */
    private string $reference = 'anna:1';

    /** @var seller_terms_accepted[] Acceptances reported. */
    private array $accepted = [];

    /** @var \stdClass Buyer. */
    private \stdClass $user;

    /**
     * A buyer with one item in the cart, and a seller with terms.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('accountid', 1, 'local_shopping_cart');
        $this->redirectHook(seller_terms_hook::class, function (seller_terms_hook $hook): void {
            if ($this->reference !== '') {
                $hook->set_terms($this->reference, 'Yoga & Anna', '<p>Bring a mat.</p>', new \moodle_url('/terms.php'));
            }
        });
        $this->redirectHook(seller_terms_accepted::class, function (seller_terms_accepted $hook): void {
            $this->accepted[] = $hook;
        });
        $this->user = $this->getDataGenerator()->create_user();
        $this->setUser($this->user);
        shopping_cart::add_item_to_cart('local_shopping_cart', 'main', 1, (int)$this->user->id);
        $this->assertNotEmpty(cartstore::instance((int)$this->user->id)->get_items());
    }

    /**
     * Forgets the carts, which outlive a test.
     */
    protected function tearDown(): void {
        parent::tearDown();
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');
    }

    /**
     * Submits the terms step.
     *
     * @param array $data
     * @return bool Whether the checkout may be paid.
     */
    private function submit(array $data): bool {
        $userid = (int)$this->user->id;
        $result = (new termsandconditions($userid))->evaluate_step($data);
        checkout_manager::persist_form_step_result($userid, 'termsandconditions', $result);
        return $result['valid'];
    }

    /**
     * Without terms of a seller the step stays as it was.
     */
    public function test_no_terms(): void {
        $this->reference = '';
        $this->assertFalse(termsandconditions::is_active([], []));
        $items = cartstore::instance((int)$this->user->id)->get_items();
        $this->assertFalse(seller_terms::is_acceptance_missing($items, (int)$this->user->id));
        $this->assertSame(['a' => 1], seller_terms::sync_checkout_cache(['a' => 1], (int)$this->user->id));
        $this->assertNull(seller_terms::for_items([]));
    }

    /**
     * The step is active without terms of the site, shows the text and needs the tick.
     */
    public function test_step_needs_the_tick(): void {
        $this->assertTrue(termsandconditions::is_active([], []));
        $html = (new termsandconditions_form(null, null, 'post', '', [], true, [], false))->render();
        $this->assertStringContainsString('Bring a mat.', $html);
        $this->assertStringContainsString('Yoga &amp; Anna', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('name="acceptsellerterms"', $html);
        $this->assertStringContainsString('name="acceptsellerterms"', termsandconditions::render_body([])['template']);

        $this->assertFalse($this->submit([]));
        $this->assertFalse($this->submit(['acceptsellerterms' => 0]));
        // Another text than the one shown.
        $this->assertFalse($this->submit(['acceptsellerterms' => 1, 'sellertermsreference' => 'anna:0']));
        $this->assertTrue($this->submit(['acceptsellerterms' => 1, 'sellertermsreference' => 'anna:1']));
    }

    /**
     * The tick counts for one text only.
     */
    public function test_new_text_voids_the_tick(): void {
        $userid = (int)$this->user->id;
        $items = cartstore::instance($userid)->get_items();
        $this->assertTrue(seller_terms::is_acceptance_missing($items, $userid));
        $this->submit(['acceptsellerterms' => 1]);
        $this->assertFalse(seller_terms::is_acceptance_missing($items, $userid));

        $this->reference = 'anna:2';
        $this->assertTrue(seller_terms::is_acceptance_missing($items, $userid));
        $data = cartstore::instance($userid)->get_localized_data();
        new checkout_manager($data + ['userid' => $userid], []);
        $cache = checkout_manager::get_cache($userid);
        $this->assertArrayNotHasKey('termsandconditions', $cache['steps'] ?? []);
        $this->assertFalse($cache['checkout_validation']);
        $this->assertSame('anna:2', $cache['sellerterms']);
    }

    /**
     * The button names the obligation to pay when the cart has terms of a seller and a price.
     */
    public function test_button_label(): void {
        global $OUTPUT;
        $userid = (int)$this->user->id;
        $label = function (float $price) use ($userid, $OUTPUT): string {
            $data = ['userid' => $userid, 'price' => $price] + cartstore::instance($userid)->get_localized_data();
            $overview = (new checkout_manager($data, []))->render_overview();
            return $OUTPUT->render_from_template('local_shopping_cart/checkout_payment_checkout', $data + $overview);
        };
        $order = get_string('orderwithobligationtopay', 'local_shopping_cart');
        $usual = get_string('sendpaymentbutton', 'local_shopping_cart');
        $this->assertStringContainsString($order, $label(10));
        $this->submit(['acceptsellerterms' => 1]);
        $this->assertStringContainsString($order, $label(10));
        $this->assertStringNotContainsString($order, $label(0));

        $this->reference = '';
        $this->assertStringNotContainsString($order, $label(10));
        $this->assertStringContainsString($usual, $label(10));
    }

    /**
     * An order cannot be started without the tick; with it the seller side learns text, order and buyer.
     */
    public function test_order_is_refused_or_reported(): void {
        $userid = (int)$this->user->id;
        $cartstore = cartstore::instance($userid);
        $data = $cartstore->get_data();
        $cartstore->get_expanded_checkout_data($data, false);
        $identifier = (int)$data['identifier'];
        try {
            shopping_cart_history::fetch_data_from_schistory_cache((string)$identifier);
            $this->fail('The order was accepted without the tick.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:sellertermsnotaccepted', $e->errorcode);
        }
        $this->assertSame([], shopping_cart_history::return_data_via_identifier($identifier));
        $this->assertSame([], $this->accepted);

        $this->submit(['acceptsellerterms' => 1]);
        shopping_cart_history::fetch_data_from_schistory_cache((string)$identifier);
        $this->assertNotEmpty(shopping_cart_history::return_data_via_identifier($identifier));
        $this->assertCount(1, $this->accepted);
        $this->assertSame('anna:1', $this->accepted[0]->reference);
        $this->assertSame($identifier, $this->accepted[0]->identifier);
        $this->assertSame($userid, $this->accepted[0]->userid);
        $this->assertGreaterThan(time() - 60, $this->accepted[0]->timeaccepted);
    }

    /**
     * A cashier sells without the tick of the buyer, and nothing is reported.
     */
    public function test_cashier(): void {
        $userid = (int)$this->user->id;
        $this->submit(['acceptsellerterms' => 1]);
        $this->setAdminUser();
        $this->assertFalse(seller_terms::is_acceptance_missing(cartstore::instance($userid)->get_items(), $userid));
        $result = shopping_cart::confirm_payment($userid, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
        $this->assertSame(1, $result['status']);
        $this->assertSame([], $this->accepted);
    }

    /**
     * Terms without reference or text are a mistake of the plugin.
     */
    public function test_hook_needs_reference_and_text(): void {
        $hook = new seller_terms_hook(7);
        $this->assertNull($hook->get_terms());
        $this->expectException(\coding_exception::class);
        $hook->set_terms('', 'Anna', '<p>Text</p>');
    }
}
