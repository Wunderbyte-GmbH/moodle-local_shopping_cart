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

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use local_shopping_cart\local\guestcheckout;
use local_shopping_cart\shopping_cart;
use moodle_exception;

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
class add_item_to_cart extends external_api {
    /**
     * Describes the parameters for add_item_to_cart.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component'  => new external_value(PARAM_COMPONENT, 'component', VALUE_DEFAULT, ''),
            'area'  => new external_value(PARAM_TEXT, 'area', VALUE_DEFAULT, ''),
            'itemid'  => new external_value(PARAM_INT, 'itemid', VALUE_DEFAULT, 0),
            'userid'  => new external_value(PARAM_INT, 'userid', VALUE_DEFAULT, 0),
            ]);
    }

    /**
     * Webservice for shopping_cart class to add a new item to the cart.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $userid
     *
     * @return array
     */
    public static function execute(string $component, string $area, int $itemid, int $userid): array {
        $guestusercreated = false;

        // We do this to ensure that we have the userid available during the request.
        shopping_cart::buy_for_user($userid);

        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'area' => $area,
            'itemid' => $itemid,
            'userid' => $userid,
        ]);

        // Guest checkout: if the feature is enabled and the current visitor is not
        // logged in (or is a Moodle guest), create a temporary user and log them in
        // before proceeding.  This must happen before require_login() is called.
        if (
            !isloggedin()
            || isguestuser()
        ) {
            if (get_config('local_shopping_cart', 'guestoncheckout')) {
                guestcheckout::create_guest_user();
                $guestusercreated = true;
            }
        }

        require_login();

        $context = context_system::instance();

        self::validate_context($context);

        if (!has_capability('local/shopping_cart:canbuy', $context)) {
            throw new moodle_exception('norighttoaccess', 'local_shopping_cart');
        }

        // Only a cashier works on the cart of another user.
        shopping_cart::get_userid_for_webservice((int)$params['userid'], $context);

        // The transformation of the userid will be done in the add_item_to_cart function.
        $item = shopping_cart::add_item_to_cart($params['component'], $params['area'], $params['itemid'], $params['userid']);
        $item['itemname'] = format_string($item['itemname'] ?? "");
        $item['guestusercreated'] = $guestusercreated ? 1 : 0;
        return $item;
    }

    /**
     * Returns description of method result value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'itemid' => new external_value(PARAM_INT, 'Item id', VALUE_DEFAULT, 0),
            'itemname' => new external_value(PARAM_TEXT, 'Item name', VALUE_DEFAULT, ''),
            'price' => new external_value(PARAM_FLOAT, 'Item price', VALUE_DEFAULT, ''),
            'currency' => new external_value(PARAM_ALPHA, 'Currency', VALUE_DEFAULT, ''),
            'componentname' => new external_value(PARAM_COMPONENT, 'Component name', VALUE_DEFAULT, ''),
            'area' => new external_value(PARAM_TEXT, 'Area', VALUE_DEFAULT, ''),
            'expirationtime' => new external_value(PARAM_INT, 'Expiration timestamp'),
            'description' => new external_value(PARAM_RAW, 'Item description', VALUE_DEFAULT, ''),
            'success' => new external_value(PARAM_INT, 'Successfully added'),
            'buyforuser' => new external_value(PARAM_INT, '0 if user bought for herself'),
            'guestusercreated' => new external_value(PARAM_INT, '1 if guest user was created in this request', VALUE_DEFAULT, 0),
            ]);
    }
}
