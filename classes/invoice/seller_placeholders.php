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

namespace local_shopping_cart\invoice;

use local_shopping_cart\hook\seller_legal_data;
use local_shopping_cart\hook\seller_tax_profile;
use local_shopping_cart\local\seller_tax;

/**
 * Fills the seller placeholders of a receipt template from the seller of the sale's payment account.
 *
 * Placeholders: [[seller_name]], [[seller_address]], [[seller_vatid]], [[seller_vatnote]], [[seller_logo]],
 * [[seller_color]], [[platform_note]], [[tax_note]]. Without a seller they are replaced by empty strings.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seller_placeholders {
    /**
     * Replaces the seller placeholders.
     *
     * @param string $html Receipt template.
     * @param array $items Ledger rows of the sale (objects or arrays with accountid).
     * @return string
     */
    public static function replace(string $html, array $items): string {
        $paymentaccountid = self::paymentaccountid($items);
        $data = self::seller_data($paymentaccountid);

        $logo = $data['logourl'] !== ''
            ? \html_writer::empty_tag('img', ['src' => $data['logourl'], 'alt' => $data['name'], 'style' => 'max-height: 60px;'])
            : '';

        $replacements = [
            '[[seller_name]]' => s($data['name']),
            '[[seller_address]]' => nl2br(s($data['address']), false),
            '[[seller_vatid]]' => s($data['vatid']),
            '[[seller_vatnote]]' => s($data['vatnote']),
            '[[seller_logo]]' => $logo,
            '[[seller_color]]' => preg_match('/^#?[0-9a-zA-Z(),.% ]*$/', $data['color']) ? $data['color'] : '',
            '[[platform_note]]' => s($data['platformnote']),
            '[[tax_note]]' => s(self::tax_note($paymentaccountid, $items)),
        ];
        return strtr($html, $replacements);
    }

    /**
     * Legal tax note of the sale: the seller's exemption note, or the reverse charge note (#2635).
     *
     * @param int|null $paymentaccountid
     * @param array $items Ledger rows of the sale.
     * @return string
     */
    private static function tax_note(?int $paymentaccountid, array $items): string {
        $profile = $paymentaccountid ? seller_tax::profile($paymentaccountid) : null;
        if ($profile === null) {
            return '';
        }
        if ($profile['vatstatus'] !== seller_tax_profile::STATUS_STANDARD) {
            return $profile['note'];
        }
        foreach ($items as $item) {
            $item = (array)$item;
            $zerorated = (float)($item['price'] ?? 0) > 0
                && (float)($item['tax'] ?? 0) == 0.0
                && trim((string)($item['vatnumber'] ?? '')) !== ''
                && seller_tax::rule_for_category($item['taxcategory'] ?? null) !== seller_tax::RULE_LOCATION;
            if ($zerorated) {
                return get_string('taxnote:reversecharge', 'local_shopping_cart');
            }
        }
        return '';
    }

    /**
     * Payment account of the sale: the first ledger row with an account.
     *
     * @param array $items
     * @return int|null
     */
    private static function paymentaccountid(array $items): ?int {
        foreach ($items as $item) {
            $accountid = (int)(((array)$item)['accountid'] ?? 0);
            if ($accountid > 0) {
                return $accountid;
            }
        }
        return null;
    }

    /**
     * Legal data of the seller of a payment account.
     *
     * @param int|null $paymentaccountid
     * @return array<string, string>
     */
    private static function seller_data(?int $paymentaccountid): array {
        if ($paymentaccountid === null) {
            return (new seller_legal_data(0))->get_data();
        }
        $hook = new seller_legal_data($paymentaccountid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_data();
    }
}
