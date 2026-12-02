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

use local_shopping_cart\hook\seller_tax_profile;
use local_shopping_cart\local\checkout_process\items_helper\vatnumberhelper;
use local_shopping_cart\taxcategories;

/**
 * Tax of a sale made by a seller (marketplace): rate from the seller's country, VAT status and the place of supply.
 *
 * Rates come from the setting taxcategories (one row per country). The tax categories listed in the settings
 * taxcategoriesonline and taxcategorieslocation decide the place of supply:
 * - location (courses, events on site): always taxed in the seller's country, also for businesses;
 * - online (electronically supplied services): consumers are taxed in their country (OSS), foreign EU/GB
 *   businesses get reverse charge;
 * - all other categories: consumers are taxed in the seller's country, foreign EU/GB businesses get reverse charge.
 * Sellers with small business exemption or without VAT registration charge no VAT.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seller_tax {
    /** @var string Place of supply where the service is performed (seller's country). */
    public const RULE_LOCATION = 'location';

    /** @var string Electronically supplied service: consumer's country. */
    public const RULE_ONLINE = 'online';

    /** @var string General rule: seller's country for consumers, customer's country for businesses. */
    public const RULE_GENERAL = 'general';

    /** @var string No VAT: small business exemption or not registered. */
    public const REASON_EXEMPT = 'exempt';

    /** @var string No VAT: reverse charge to a foreign business. */
    public const REASON_REVERSECHARGE = 'reversecharge';

    /**
     * Tax profile of the seller a cart is paid to, or null (then the site's tax settings apply).
     *
     * @param cartstore $cartstore
     * @return array|null Keys country, vatstatus, vatid, note.
     */
    public static function profile_for_cart(cartstore $cartstore): ?array {
        $paymentaccountid = $cartstore->get_paymentaccountid();
        return $paymentaccountid ? self::profile($paymentaccountid) : null;
    }

    /**
     * Tax profile of the seller of a payment account, or null.
     *
     * @param int $paymentaccountid
     * @return array|null Keys country, vatstatus, vatid, note.
     */
    public static function profile(int $paymentaccountid): ?array {
        $hook = new seller_tax_profile($paymentaccountid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_profile();
    }

    /**
     * Place of supply rule of a tax category.
     *
     * @param string|null $category
     * @return string One of the RULE_* constants.
     */
    public static function rule_for_category(?string $category): string {
        $category = trim((string)$category);
        if ($category !== '' && in_array($category, self::categories_from_setting('taxcategoriesonline'), true)) {
            return self::RULE_ONLINE;
        }
        if ($category !== '' && in_array($category, self::categories_from_setting('taxcategorieslocation'), true)) {
            return self::RULE_LOCATION;
        }
        return self::RULE_GENERAL;
    }

    /**
     * Tax of an item sold by the seller.
     *
     * @param array $profile Seller's tax profile.
     * @param string|null $category Tax category of the item.
     * @param string $buyercountry Country of the buyer (ISO 3166 alpha-2), '' if unknown.
     * @param bool $buyerhasvatid Whether the buyer gave a validated VAT ID (business).
     * @param taxcategories $taxcategories Rates per country.
     * @return array [float rate (0-1) contained in or added to the price, bool zero rated, string reason ('' or REASON_*)]
     */
    public static function rate(
        array $profile,
        ?string $category,
        string $buyercountry,
        bool $buyerhasvatid,
        taxcategories $taxcategories
    ): array {
        if ($profile['vatstatus'] !== seller_tax_profile::STATUS_STANDARD) {
            return [0.0, false, self::REASON_EXEMPT];
        }

        $sellercountry = $profile['country'];
        $buyercountry = strtoupper(trim($buyercountry));
        $sellerrate = $taxcategories->tax_for_category($category, $sellercountry);
        $rule = self::rule_for_category($category);

        if ($rule === self::RULE_LOCATION) {
            return [$sellerrate, false, ''];
        }

        $foreignbusiness = $buyerhasvatid
            && $buyercountry !== ''
            && $buyercountry !== $sellercountry
            && (vatnumberhelper::is_european_region($buyercountry) || vatnumberhelper::get_vat_region($buyercountry) === 'gb');
        if ($foreignbusiness) {
            return [$sellerrate, true, self::REASON_REVERSECHARGE];
        }

        if ($rule === self::RULE_ONLINE && $buyercountry !== '' && vatnumberhelper::is_european_region($buyercountry)) {
            return [$taxcategories->tax_for_category($category, $buyercountry), false, ''];
        }
        return [$sellerrate, false, ''];
    }

    /**
     * Tax categories listed in a setting (comma separated).
     *
     * @param string $setting
     * @return string[]
     */
    private static function categories_from_setting(string $setting): array {
        $value = (string)get_config('local_shopping_cart', $setting);
        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn($c) => $c !== ''));
    }
}
