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

/**
 * This class contains a list of webservice functions related to the Shopping Cart Module by Wunderbyte.
 *
 * @package    local_shopping_cart
 * @copyright  2022 Georg Maißer <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart\external;

use block_recentlyaccesseditems\external;
use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_value;
use core_external\external_single_structure;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\shopping_cart_history;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

/**
 * External Service for shopping cart.
 *
 * @package   local_shopping_cart
 * @copyright 2022 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author    Georg Maißer
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_history_items extends external_api {
    /**
     * Describes the paramters for this service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid'  => new external_value(PARAM_INT, 'userid', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Excecute this webservice.
     * @param int $userid
     * @return array
     */
    public static function execute($userid): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'userid' => $userid,
        ]);

        require_login();

        $context = context_system::instance();

        self::validate_context($context);

        if (has_capability('local/shopping_cart:cashier', $context)) {
            $userid = $params['userid'] == 0 ? (int)$USER->id : $params['userid'];
        } else {
            $userid = (int)$USER->id;
        }

        return shopping_cart_history::get_history_list_for_user($userid);
    }

    /**
     * Definition of return value
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure(
                [
                    'itemid' => new external_value(PARAM_INT, 'Item id'),
                    'id' => new external_value(PARAM_INT, 'Historyid id'),
                    'itemname' => new external_value(PARAM_TEXT, 'Item name'),
                    'area' => new external_value(PARAM_TEXT, 'Area'),
                    'componentname' => new external_value(PARAM_TEXT, 'Componentname'),
                    'buttonclass' => new external_value(PARAM_TEXT, 'Buttonclass', VALUE_DEFAULT, ''),
                    'price' => new external_value(PARAM_FLOAT, 'Price'),
                    'quotaconsumed' => new external_value(PARAM_FLOAT, 'Quota consumed', VALUE_DEFAULT, 0),
                    'round' => new external_value(PARAM_INT, 'Round', VALUE_DEFAULT, 0),
                    'price_gross' => new external_value(PARAM_FLOAT, 'Gros price of item', VALUE_DEFAULT, null),
                    'price_net' => new external_value(PARAM_FLOAT, 'Net price of item', VALUE_DEFAULT, null),
                    'taxpercentage_visual' => new external_value(PARAM_TEXT, 'Tax percentage visual', VALUE_DEFAULT, null),
                    'timecreated' => new external_value(PARAM_TEXT, 'Time created', VALUE_DEFAULT, null),
                    'timemodified' => new external_value(PARAM_TEXT, 'Time modified', VALUE_DEFAULT, null),
                    'serviceperiodstart' => new external_value(PARAM_TEXT, 'Service period start', VALUE_DEFAULT, null),
                    'serviceperiodend' => new external_value(PARAM_TEXT, 'Service period end', VALUE_DEFAULT, null),
                    'paymentstring' => new external_value(PARAM_TEXT, 'Paid with', VALUE_DEFAULT, ''),
                    'orderid' => new external_value(PARAM_TEXT, 'Order id', VALUE_DEFAULT, ''),
                    'customorderid' => new external_value(PARAM_TEXT, 'Custom order id', VALUE_DEFAULT, ''),
                    'gateway' => new external_value(PARAM_TEXT, 'Gateway', VALUE_DEFAULT, ''),
                    'canceluntil' => new external_value(PARAM_TEXT, 'Cancel until', VALUE_DEFAULT, ''),
                    'hasinstallments' => new external_value(PARAM_BOOL, 'Has installments', VALUE_DEFAULT, false),
                    'receipturl' => new external_value(PARAM_URL, 'Receipt url', VALUE_DEFAULT, ''),
                    'installmentreceipturls' => new external_multiple_structure(
                        new external_single_structure(
                            [
                                'identifier' => new external_value(PARAM_INT, 'Identifier'),
                                'installmentreceipturl' => new external_value(PARAM_URL, 'Receipt url', VALUE_DEFAULT, ''),
                            ]
                        ),
                        'installmentreceipturls',
                        VALUE_DEFAULT,
                        []
                    ),
                    'canceled' => new external_value(PARAM_BOOL, 'Canceled', VALUE_DEFAULT, false),
                    'cancelconfirmation' => new external_single_structure(
                        [
                            'identifier' => new external_value(PARAM_INT, 'Identifier'),
                            'cancelconfirmationurl' => new external_value(PARAM_URL, 'Cancel confirmation url'),
                        ],
                        '',
                        VALUE_DEFAULT,
                        null
                    ),
                    'showrebooking' => new external_value(PARAM_BOOL, 'Show rebooking', VALUE_DEFAULT, false),
                    'rebooking' => new external_value(PARAM_BOOL, 'Rebooking', VALUE_DEFAULT, false),
                    'currency' => new external_value(PARAM_ALPHA, 'Currency', VALUE_DEFAULT, ''),
                    'paymentstatus' => new external_value(PARAM_INT, 'Paymentstatus', VALUE_DEFAULT, 0),
                    // The following values are only added by the history list (shoppingcart_history_list), which
                    // reload_history returns. The history template needs them, so they must not be dropped.
                    'userid' => new external_value(PARAM_INT, 'User id', VALUE_OPTIONAL),
                    'roundrefundamount' => new external_value(PARAM_INT, 'Round refund amount', VALUE_OPTIONAL),
                    'timecreatedrendered' => new external_value(PARAM_TEXT, 'Time created, formatted', VALUE_OPTIONAL),
                    'timemodifiedrendered' => new external_value(PARAM_TEXT, 'Time modified, formatted', VALUE_OPTIONAL),
                    'canceluntilrendered' => new external_value(PARAM_TEXT, 'Cancel until, formatted', VALUE_OPTIONAL),
                    'canceluntilalert' => new external_value(PARAM_TEXT, 'Cancel until hint', VALUE_OPTIONAL),
                    'serviceperiodstartrendered' => new external_value(
                        PARAM_TEXT,
                        'Service period start, formatted',
                        VALUE_OPTIONAL
                    ),
                    'serviceperiodendrendered' => new external_value(PARAM_TEXT, 'Service period end, formatted', VALUE_OPTIONAL),
                    'bocoursestarttime' => new external_value(PARAM_TEXT, 'Course start of booking option', VALUE_OPTIONAL),
                    'partiallyrefunded' => new external_value(PARAM_TEXT, 'Sum already refunded, formatted', VALUE_OPTIONAL),
                    'partialrefunds' => new external_multiple_structure(
                        new external_single_structure([
                            'amount' => new external_value(PARAM_TEXT, 'Refunded amount, formatted'),
                            'date' => new external_value(PARAM_TEXT, 'Date of the refund, formatted'),
                            'currency' => new external_value(PARAM_TEXT, 'Currency', VALUE_DEFAULT, ''),
                        ]),
                        'Partial refunds',
                        VALUE_OPTIONAL
                    ),
                ]
            )
        );
    }
}
