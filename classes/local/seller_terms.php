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

use local_shopping_cart\hook\seller_terms as seller_terms_hook;
use local_shopping_cart\hook\seller_terms_accepted;
use local_shopping_cart\local\checkout_process\checkout_manager;

/**
 * The terms of the seller in the checkout: which ones apply to a cart, and whether the buyer has accepted them.
 *
 * The acceptance is part of the terms step in the checkout cache. It belongs to one reference (seller and version), so
 * it is void as soon as the cart gets another seller or the seller changes the text.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seller_terms {
    /** @var string Name of the checkbox in the terms step. */
    public const FIELD = 'acceptsellerterms';

    /** @var string Step of the checkout the checkbox belongs to. */
    private const STEP = 'termsandconditions';

    /**
     * Terms that apply to items, or null.
     *
     * @param array $items Cart items.
     * @return array|null Keys reference, sellername, html, url.
     */
    public static function for_items(array $items): ?array {
        if ($items === []) {
            return null;
        }
        try {
            $paymentaccountid = seller_account::cart_paymentaccountid($items);
        } catch (\moodle_exception $e) {
            // Such a cart cannot be paid; the payment tells the reason.
            return null;
        }
        $hook = new seller_terms_hook($paymentaccountid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_terms();
    }

    /**
     * Terms that apply to the cart of a user, or null.
     *
     * @param int $userid
     * @return array|null Keys reference, sellername, html, url.
     */
    public static function for_user(int $userid): ?array {
        return $userid > 0 ? self::for_items(cartstore::instance($userid)->get_items()) : null;
    }

    /**
     * Removes the result of the terms step when the terms that apply have changed since.
     *
     * @param array $managercache Cache of the checkout manager.
     * @param int $userid
     * @return array The cache to go on with.
     */
    public static function sync_checkout_cache(array $managercache, int $userid): array {
        $reference = self::for_user($userid)['reference'] ?? '';
        if (($managercache['sellerterms'] ?? '') === $reference) {
            return $managercache;
        }
        $managercache['sellerterms'] = $reference;
        $managercache['checkout_validation'] = false;
        // The number of steps can change with the seller.
        unset($managercache['steps'][self::STEP], $managercache['body_mandatory_count']);
        return $managercache;
    }

    /**
     * What the terms step remembers about the acceptance.
     *
     * @param array $terms Terms that apply now.
     * @param array $data Submitted data of the step.
     * @return array Data to keep; the field FIELD tells whether the terms are accepted.
     */
    public static function step_data(array $terms, array $data): array {
        // The form names the text it showed. Another one may apply by now.
        $sametext = !isset($data['sellertermsreference']) || $data['sellertermsreference'] === $terms['reference'];
        return [
            self::FIELD => !empty($data[self::FIELD]) && $sametext,
            'sellertermsreference' => $terms['reference'],
            'sellertermstime' => time(),
        ];
    }

    /**
     * The acceptance a buyer has given in the checkout, or null.
     *
     * @param int $userid
     * @return array|null Keys reference and time.
     */
    private static function accepted(int $userid): ?array {
        $data = checkout_manager::get_cache($userid)['steps'][self::STEP]['data'] ?? [];
        if (!is_array($data) || empty($data[self::FIELD]) || empty($data['sellertermsreference'])) {
            return null;
        }
        return ['reference' => (string)$data['sellertermsreference'], 'time' => (int)($data['sellertermstime'] ?? time())];
    }

    /**
     * Whether a buyer still has to accept terms before paying. Never for somebody else, e.g. a cashier.
     *
     * @param array $items Items to be paid.
     * @param int $userid Buyer.
     * @return bool
     */
    public static function is_acceptance_missing(array $items, int $userid): bool {
        global $USER;
        if ($userid !== (int)$USER->id) {
            return false;
        }
        $terms = self::for_items($items);
        return $terms !== null && (self::accepted($userid)['reference'] ?? '') !== $terms['reference'];
    }

    /**
     * Tells the seller side which terms were accepted for an order.
     *
     * @param int $identifier Identifier of the order.
     * @param int $userid Buyer.
     */
    public static function report_acceptance(int $identifier, int $userid): void {
        global $USER;
        // The checkout cache belongs to the session of the buyer.
        $accepted = $identifier > 0 && $userid === (int)$USER->id ? self::accepted($userid) : null;
        if ($accepted) {
            $hook = new seller_terms_accepted($accepted['reference'], $identifier, $userid, $accepted['time']);
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
        }
    }
}
