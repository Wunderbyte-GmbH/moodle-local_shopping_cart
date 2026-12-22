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
 * Tests for coupons of a seller (cost center).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\form\addedit_coupon;
use local_shopping_cart\hook\context_costcenter;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\local\coupon;
use local_shopping_cart\local\seller_account;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');
require_once($CFG->libdir . '/formslib.php');

/**
 * Coupons of a seller only discount the seller's items; codes are unique per seller.
 *
 * Mock items in area option: 6 = CostCenter1 (10.00), 7 = CostCenter2 (20.30), 8 = CostCenter2 (13.80).
 * @covers \local_shopping_cart\local\coupon
 * @covers \local_shopping_cart\local\pricemodifier\modifiers\coupon
 * @covers \local_shopping_cart\form\addedit_coupon
 * @covers \local_shopping_cart\local\seller_account
 * @covers \local_shopping_cart\shopping_cart_handler
 */
final class seller_coupons_test extends \advanced_testcase {
    /** @var int Buyer. */
    private int $userid;

    /**
     * Coupons on, no booking fee, a buyer.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('couponenabled', 1, 'local_shopping_cart');
        set_config('bookingfee', 0, 'local_shopping_cart');
        set_config('rounddiscounts', 0, 'local_shopping_cart');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->userid = (int)$user->id;
    }

    /**
     * Mandatory clean-up after each test.
     */
    protected function tearDown(): void {
        parent::tearDown();
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');
    }

    /**
     * A seller's coupon discounts the seller's items.
     */
    public function test_seller_coupon_discounts_seller_items(): void {
        $this->create_coupon('SUMMER', 10, 'CostCenter2');
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 7, $this->userid);

        [$success, $message] = (new coupon($this->userid))->apply_coupon_code('SUMMER');

        $this->assertTrue($success, $message);
        $this->assertEqualsWithDelta(2.03, (float)cartstore::instance($this->userid)->get_data()['coupondiscount'], 0.001);
    }

    /**
     * A seller's coupon cannot be used for another seller's items.
     */
    public function test_seller_coupon_refused_for_other_seller(): void {
        $this->create_coupon('SUMMER', 10, 'CostCenter2');
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 6, $this->userid);

        [$success, $message] = (new coupon($this->userid))->apply_coupon_code('SUMMER');

        $this->assertFalse($success);
        $this->assertStringContainsString(get_string('couponnotforitems', 'local_shopping_cart'), $message);
        $this->assertEqualsWithDelta(0.0, (float)(cartstore::instance($this->userid)->get_data()['coupondiscount'] ?? 0), 0.001);
    }

    /**
     * Two sellers can use the same code; the coupon of the cart's seller is applied.
     */
    public function test_same_code_of_two_sellers(): void {
        $this->create_coupon('SUMMER', 5, 'CostCenter1');
        $other = $this->create_coupon('SUMMER', 10, 'CostCenter2');
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 7, $this->userid);

        [$success] = (new coupon($this->userid))->apply_coupon_code('SUMMER');

        $data = cartstore::instance($this->userid)->get_data();
        $this->assertTrue($success);
        $this->assertSame($other, (int)$data['couponid']);
        $this->assertEqualsWithDelta(2.03, (float)$data['coupondiscount'], 0.001);
    }

    /**
     * A site-wide coupon with the same code is used for sellers without an own coupon of that code.
     */
    public function test_site_wide_coupon_for_other_sellers(): void {
        $this->create_coupon('SUMMER', 10, 'CostCenter2');
        $sitewide = $this->create_coupon('SUMMER', 50, '');
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 6, $this->userid);

        [$success] = (new coupon($this->userid))->apply_coupon_code('SUMMER');

        $data = cartstore::instance($this->userid)->get_data();
        $this->assertTrue($success);
        $this->assertSame($sitewide, (int)$data['couponid']);
        $this->assertEqualsWithDelta(5.0, (float)$data['coupondiscount'], 0.001);
    }

    /**
     * In a cart with items of other cost centers a seller's coupon only discounts the seller's items.
     */
    public function test_seller_coupon_skips_other_items_in_cart(): void {
        $this->create_coupon('SUMMER', 10, 'CostCenter2');
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 7, $this->userid);
        shopping_cart::add_item_to_cart('local_shopping_cart', 'testitem', 1, $this->userid);

        (new coupon($this->userid))->apply_coupon_code('SUMMER');

        $discounted = [];
        foreach (cartstore::instance($this->userid)->get_data()['items'] as $item) {
            if (!empty($item['coupondiscount'])) {
                $discounted[] = (int)$item['itemid'];
            }
        }
        $this->assertSame([7], $discounted);
    }

    /**
     * The coupon form refuses a code the same seller already uses, but allows it for another seller.
     */
    public function test_form_code_unique_per_seller(): void {
        $this->setAdminUser();
        $this->create_coupon('SUMMER', 10, 'CostCenter2');

        $form = new addedit_coupon(null, null, 'post', '', null, true, ['contextid' => \context_system::instance()->id]);
        $data = [
            'id' => 0,
            'coupon' => 'SUMMER',
            'discounttype' => 'percentage',
            'discountpercentage' => 10,
            'discountabsolute' => 0,
            'maxnumber' => 0,
            'maxnumberperuser' => 0,
        ];

        $this->assertArrayHasKey('coupon', $form->validation($data + ['costcenter' => 'CostCenter2'], []));
        $this->assertArrayNotHasKey('coupon', $form->validation($data + ['costcenter' => 'CostCenter1'], []));
        $this->assertArrayNotHasKey('coupon', $form->validation($data + ['costcenter' => ''], []));
    }

    /**
     * In a seller's course the code check uses the seller's cost center, whatever was posted.
     */
    public function test_form_in_seller_course_uses_seller_cost_center(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->seller_course($course, 'CostCenter2');
        $this->create_coupon('SUMMER', 10, 'CostCenter2');

        $form = new addedit_coupon(null, null, 'post', '', null, true, [
            'contextid' => \context_course::instance($course->id)->id,
        ]);
        $errors = $form->validation([
            'id' => 0,
            'coupon' => 'SUMMER',
            'costcenter' => 'CostCenter1',
            'discounttype' => 'percentage',
            'discountpercentage' => 10,
            'discountabsolute' => 0,
            'maxnumber' => 0,
            'maxnumberperuser' => 0,
        ], []);

        $this->assertArrayHasKey('coupon', $errors);
    }

    /**
     * In a seller's course the item form offers only the seller's own and the site-wide coupons.
     */
    public function test_item_form_offers_own_and_site_wide_coupons(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->seller_course($course, 'CostCenter2');
        $own = $this->create_coupon('OWN', 10, 'CostCenter2', 'couponoptin');
        $sitewide = $this->create_coupon('SITE', 10, '', 'couponoptin');
        $this->create_coupon('OTHER', 10, 'CostCenter1', 'couponoptin');

        $mform = new \MoodleQuickForm('test', 'post', '');
        $handler = new shopping_cart_handler('mod_booking', 'option', 42, \context_course::instance($course->id));
        $handler->definition($mform, ['id' => 42]);

        $offered = [];
        foreach ($mform->getElement('sch_couponoptincodes')->_options as $option) {
            $offered[] = (int)$option['attr']['value'];
        }
        sort($offered);
        $expected = [$own, $sitewide];
        sort($expected);
        $this->assertSame($expected, $offered);
    }

    /**
     * Without a callback a course has no seller.
     */
    public function test_costcenter_for_context_without_hook(): void {
        $course = $this->getDataGenerator()->create_course();

        $this->assertNull(seller_account::costcenter_for_context(\context_course::instance($course->id)));
    }

    /**
     * Makes a course the course of a seller.
     *
     * @param \stdClass $course
     * @param string $costcenter
     */
    private function seller_course(\stdClass $course, string $costcenter): void {
        $contextid = \context_course::instance($course->id)->id;
        $this->redirectHook(
            context_costcenter::class,
            static function (context_costcenter $hook) use ($contextid, $costcenter): void {
                if ($hook->context->id == $contextid) {
                    $hook->set_costcenter($costcenter);
                }
            }
        );
    }

    /**
     * Creates an active percentage coupon.
     *
     * @param string $code
     * @param float $percent
     * @param string $costcenter
     * @param string $coupontype
     * @return int Coupon id.
     */
    private function create_coupon(string $code, float $percent, string $costcenter, string $coupontype = ''): int {
        global $DB;
        coupon::add_edit_coupon(
            0,
            $code,
            $percent,
            0.0,
            'EUR',
            0,
            1,
            0,
            0,
            $this->userid,
            $coupontype,
            0,
            coupon::COUNTMODE_CHECKOUT,
            $costcenter
        );
        return (int)$DB->get_field('local_shopping_cart_coupons', 'id', ['coupon' => $code, 'costcenter' => $costcenter]);
    }
}
