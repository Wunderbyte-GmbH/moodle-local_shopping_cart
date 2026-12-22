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
 * Tests for the tax of sales made by a seller (country, VAT status, place of supply).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\hook\seller_tax_profile;
use local_shopping_cart\invoice\seller_placeholders;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\local\seller_tax;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Tax categories: A = course on site, E = online service, G = other service.
 * @covers \local_shopping_cart\local\seller_tax
 * @covers \local_shopping_cart\hook\seller_tax_profile
 * @covers \local_shopping_cart\local\pricemodifier\modifiers\taxes
 * @covers \local_shopping_cart\invoice\seller_placeholders
 */
final class seller_tax_test extends \advanced_testcase {
    /** @var string Rates per country in percent. */
    private const RATES = "AT A:20 E:20 G:20\nDE A:19 E:19 G:19\nFR A:20 E:20 G:20\nCH A:8.1 E:8.1 G:8.1\n"
        . "default A:0 E:0 G:0";

    /**
     * Rates and place of supply settings.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('taxcategorieslocation', 'A', 'local_shopping_cart');
        set_config('taxcategoriesonline', 'E', 'local_shopping_cart');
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
     * Cases of the acceptance criteria and the place of supply rules.
     *
     * @return array
     */
    public static function rate_provider(): array {
        $standard = seller_tax_profile::STATUS_STANDARD;
        $small = seller_tax_profile::STATUS_SMALLBUSINESS;
        return [
            'AT standard, course, AT consumer' => ['AT', $standard, 'A', 'AT', false, 0.20, false, ''],
            'DE standard, course, DE consumer' => ['DE', $standard, 'A', 'DE', false, 0.19, false, ''],
            'AT small business' => ['AT', $small, 'A', 'AT', false, 0.0, false, seller_tax::REASON_EXEMPT],
            'not registered' => ['AT', seller_tax_profile::STATUS_NOTREGISTERED, 'G', 'DE', true, 0.0, false,
                seller_tax::REASON_EXEMPT],
            'DE to AT business, service: reverse charge' => ['DE', $standard, 'G', 'AT', true, 0.19, true,
                seller_tax::REASON_REVERSECHARGE],
            'DE to AT business, course on site: taxed where performed' => ['DE', $standard, 'A', 'AT', true, 0.19, false, ''],
            'DE to AT consumer, service: seller country' => ['DE', $standard, 'G', 'AT', false, 0.19, false, ''],
            'DE online event to FR consumer: OSS' => ['DE', $standard, 'E', 'FR', false, 0.20, false, ''],
            'DE online event to US consumer: seller country' => ['DE', $standard, 'E', 'US', false, 0.19, false, ''],
            'DE online event to FR business: reverse charge' => ['DE', $standard, 'E', 'FR', true, 0.19, true,
                seller_tax::REASON_REVERSECHARGE],
            'CH seller, course' => ['CH', $standard, 'A', 'CH', false, 0.081, false, ''],
            'unknown buyer country: seller country' => ['AT', $standard, 'E', '', false, 0.20, false, ''],
        ];
    }

    /**
     * The rate follows the seller's country, VAT status and the place of supply of the category.
     *
     * @param string $sellercountry
     * @param string $status
     * @param string $category
     * @param string $buyercountry
     * @param bool $buyerhasvatid
     * @param float $rate
     * @param bool $zerorated
     * @param string $reason
     * @dataProvider rate_provider
     */
    #[DataProvider('rate_provider')]
    public function test_rate(
        string $sellercountry,
        string $status,
        string $category,
        string $buyercountry,
        bool $buyerhasvatid,
        float $rate,
        bool $zerorated,
        string $reason
    ): void {
        $profile = ['country' => $sellercountry, 'vatstatus' => $status, 'vatid' => '', 'note' => ''];
        $taxcategories = taxcategories::from_raw_string('A', self::RATES);

        [$actualrate, $actualzerorated, $actualreason] = seller_tax::rate(
            $profile,
            $category,
            $buyercountry,
            $buyerhasvatid,
            $taxcategories
        );

        $this->assertEqualsWithDelta($rate, $actualrate, 0.0001);
        $this->assertSame($zerorated, $actualzerorated);
        $this->assertSame($reason, $actualreason);
    }

    /**
     * Categories map to their place of supply rule; unlisted categories use the general rule.
     */
    public function test_rule_for_category(): void {
        set_config('taxcategorieslocation', 'A, B', 'local_shopping_cart');

        $this->assertSame(seller_tax::RULE_LOCATION, seller_tax::rule_for_category('B'));
        $this->assertSame(seller_tax::RULE_ONLINE, seller_tax::rule_for_category('E'));
        $this->assertSame(seller_tax::RULE_GENERAL, seller_tax::rule_for_category('G'));
        $this->assertSame(seller_tax::RULE_GENERAL, seller_tax::rule_for_category(null));
    }

    /**
     * In the cart the seller's profile decides: a small business charges no VAT, a German seller 19 %.
     */
    public function test_cart_taxes_by_seller_profile(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_config('enabletax', 1, 'local_shopping_cart');
        set_config('itempriceisnet', 1, 'local_shopping_cart');
        set_config('defaulttaxcategory', 'A', 'local_shopping_cart');
        set_config('taxcategories', self::RATES, 'local_shopping_cart');
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        set_config('bookingfee', 0, 'local_shopping_cart');
        $small = $this->create_payment_account();
        $german = $this->create_payment_account();
        $this->store_account(1, $small);
        $this->store_account(2, $german);
        $this->redirectHook(seller_tax_profile::class, static function (seller_tax_profile $hook) use ($small, $german): void {
            if ($hook->paymentaccountid === $small) {
                $hook->set_profile('AT', seller_tax_profile::STATUS_SMALLBUSINESS, '', 'Kleinunternehmer');
            } else if ($hook->paymentaccountid === $german) {
                $hook->set_profile('DE', seller_tax_profile::STATUS_STANDARD, 'DE123456789');
            }
        });

        // Mock item 1 costs 10.00 net (category A).
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, (int)$user->id);
        $item = $this->first_item((int)$user->id);
        $this->assertEqualsWithDelta(10.00, (float)$item['price'], 0.001);
        $this->assertEqualsWithDelta(0.0, (float)$item['tax'], 0.001);

        cartstore::instance((int)$user->id)->delete_all_items();
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');

        // Mock item 2 costs 20.30 net; the German seller adds 19 %.
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 2, (int)$user->id);
        $item = $this->first_item((int)$user->id);
        $this->assertEqualsWithDelta(24.16, (float)$item['price'], 0.001);
        $this->assertEqualsWithDelta(0.19, (float)$item['taxpercentage'], 0.001);
    }

    /**
     * The receipt shows the seller's exemption note, or the reverse charge note for a zero-rated business sale.
     */
    public function test_receipt_tax_note(): void {
        $this->redirectHook(seller_tax_profile::class, static function (seller_tax_profile $hook): void {
            if ($hook->paymentaccountid === 1) {
                $hook->set_profile('AT', seller_tax_profile::STATUS_SMALLBUSINESS, '', 'Kleinunternehmer gemäß UStG');
            } else {
                $hook->set_profile('DE', seller_tax_profile::STATUS_STANDARD, 'DE123456789');
            }
        });

        $small = seller_placeholders::replace('[[tax_note]]', [['accountid' => 1, 'price' => 10, 'tax' => 0]]);
        $reverse = seller_placeholders::replace('[[tax_note]]', [
            ['accountid' => 2, 'price' => 10, 'tax' => 0, 'vatnumber' => 'ATU12345678', 'taxcategory' => 'G'],
        ]);
        $normal = seller_placeholders::replace('[[tax_note]]', [['accountid' => 2, 'price' => 11.9, 'tax' => 1.9]]);

        $this->assertSame('Kleinunternehmer gemäß UStG', $small);
        $this->assertSame(s(get_string('taxnote:reversecharge', 'local_shopping_cart')), $reverse);
        $this->assertSame('', $normal);
    }

    /**
     * First item of the cart with its computed prices.
     *
     * @param int $userid
     * @return array
     */
    private function first_item(int $userid): array {
        $items = cartstore::instance($userid)->get_data()['items'];
        return reset($items);
    }

    /**
     * Stores the payment account of a mock item in area option.
     *
     * @param int $itemid
     * @param int $paymentaccountid
     */
    private function store_account(int $itemid, int $paymentaccountid): void {
        global $DB;
        $DB->insert_record('local_shopping_cart_iteminfo', (object)[
            'itemid' => $itemid,
            'componentname' => 'local_shopping_cart',
            'area' => 'option',
            'json' => json_encode(['paymentaccountid' => $paymentaccountid]),
            'usermodified' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Creates an enabled payment account.
     *
     * @return int
     */
    private function create_payment_account(): int {
        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        return (int)$generator->create_payment_account()->get('id');
    }
}
