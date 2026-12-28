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
 * Shopping cart class to manage the shopping cart.
 *
 * @package local_shopping_cart
 * @author Thomas Winkler
 * @copyright 2021 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart;

use local_shopping_cart\event\payment_confirmed;
use local_shopping_cart\local\refund_manager;
use local_shopping_cart\local\taskmanager;
use local_shopping_cart\output\shoppingcart_history_list;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');

use cache_helper;
use core_date;
use coding_exception;
use context_system;
use dml_exception;
use lang_string;
use local_shopping_cart\event\checkout_completed;
use local_shopping_cart\event\item_added;
use local_shopping_cart\event\item_bought;
use local_shopping_cart\event\item_canceled;
use local_shopping_cart\event\item_deleted;
use local_shopping_cart\event\payment_rebooked;
use local_shopping_cart\task\delete_item_task;
use moodle_exception;
use Exception;
use local_shopping_cart\event\duplicate_purchase;
use local_shopping_cart\event\item_notbought;
use local_shopping_cart\interfaces\interface_transaction_complete;
use local_shopping_cart\local\callback\service_provider as callback_service_provider;
use local_shopping_cart\local\cart_coupon_manager;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\invoice\invoicenumber;
use local_shopping_cart\local\seller_account;
use local_shopping_cart\local\seller_terms;
use local_shopping_cart\payment\service_provider;
use moodle_url;
use stdClass;

/**
 * Class shopping_cart
 *
 * @author Thomas Winkler
 * @copyright 2021 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shopping_cart {
    /**
     * entities constructor.
     */
    public function __construct() {
    }

    /**
     *
     * Add Item to cart.
     * - First we check if we are below maxitems from the shopping_cart isde.
     * - Then we check if the item is already in the cart and can be add it again the shopping_cart side.
     * - Now we check if the component has the product still available
     * - For any fail, we return success 0.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $userid
     *
     * @return array
     */
    public static function allow_add_item_to_cart(
        string $component,
        string $area,
        int $itemid,
        int $userid
    ): array {

        global $DB;

        $userid = self::set_user($userid);

        // Check the cache for items in cart.
        $maxitems = get_config('local_shopping_cart', 'maxitems');

        $cartstore = cartstore::instance($userid);
        $numberofitems = count($cartstore->get_items());

        // Check if maxitems is exceeded.
        if (isset($maxitems) && ($numberofitems >= $maxitems)) {
            return [
                'success' => LOCAL_SHOPPING_CART_CARTPARAM_CARTISFULL,
                'itemname' => '',
            ];
        }

        // Todo: Admin setting could allow for more than one item. Right now, only one.
        if ($cartstore->already_in_cart($component, $area, $itemid)) {
            return [
                'success' => LOCAL_SHOPPING_CART_CARTPARAM_ALREADYINCART,
                'itemname' => '',
            ];
        }

        if ($area == "option" || $area == "rebookitem") {
            // Such as 'samecostcenter' is always enforced...
            // ... then we do not allow to add items with different cost centers.
            $providerclass = static::get_service_provider_classname($component);
            $cartitem = component_class_callback($providerclass, 'allow_add_item_to_cart', [$area, $itemid, $userid]);

            $currentcostcenter = $cartitem['costcenter'] ?? '';
            if (!empty($cartitem)) {
                // A fixed cost center (e.g. the provider's) replaces the component's one (#2634).
                $currentcostcenter = seller_account::fixed_costcenter(
                    $cartitem['componentname'] ?? $component,
                    $cartitem['area'] ?? $area,
                    (int)($cartitem['itemid'] ?? $itemid)
                ) ?? $currentcostcenter;
            }
            if (!$cartstore->same_costcenter($currentcostcenter)) {
                return [
                    'success' => LOCAL_SHOPPING_CART_CARTPARAM_COSTCENTER,
                    'itemname' => $cartitem['itemname'] ?? '',
                ];
            }

            if (get_config('local_shopping_cart', 'allowchooseaccount') && !empty($cartitem)) {
                // The payment account of the item is its seller key (one seller per cart).
                $itemcomponent = $cartitem['componentname'] ?? $component;
                $itemarea = $cartitem['area'] ?? $area;
                $itemitemid = (int)($cartitem['itemid'] ?? $itemid);
                $paymentaccountid = seller_account::item_paymentaccountid($itemcomponent, $itemarea, $itemitemid);

                if ($paymentaccountid === null && get_config('local_shopping_cart', 'requireitemaccount')) {
                    // Fail closed: no silent fallback to the default account, which would pay the wrong seller.
                    return [
                        'success' => LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT,
                        'itemname' => $cartitem['itemname'] ?? '',
                    ];
                }
                if (
                    $paymentaccountid !== null
                    && !seller_account::is_valid($paymentaccountid, $itemcomponent, $itemarea, $itemitemid)
                ) {
                    return [
                        'success' => LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT,
                        'itemname' => $cartitem['itemname'] ?? '',
                    ];
                }

                $paymentaccountid ??= (int)(get_config('local_shopping_cart', 'accountid') ?: 1);
                $cartaccountid = $cartstore->get_paymentaccountid();
                if (!$cartstore->set_paymentaccountid($paymentaccountid)) {
                    return [
                        'success' => LOCAL_SHOPPING_CART_CARTPARAM_PAYMENTACCOUNT,
                        'itemname' => $cartitem['itemname'] ?? '',
                        'sellername' => $cartaccountid ? (seller_account::seller_name($cartaccountid) ?? '') : '',
                    ];
                }
            }
            if (empty($cartitem)) {
                return [
                    'success' => LOCAL_SHOPPING_CART_CARTPARAM_ERROR,
                    'itemname' => '',
                ];
            } else if (
                isset($cartitem['allow']) && $cartitem['allow'] == false
                && isset($cartitem['info']) && $cartitem['info'] == "fullybooked"
            ) {
                return [
                    'success' => LOCAL_SHOPPING_CART_CARTPARAM_FULLYBOOKED,
                    'itemname' => $cartitem['itemname'] ?? '',
                ];
            } else if (
                isset($cartitem['allow']) && $cartitem['allow'] == false
                && isset($cartitem['info']) && $cartitem['info'] == "alreadybooked"
            ) {
                return [
                    'success' => LOCAL_SHOPPING_CART_CARTPARAM_ALREADYBOOKED,
                    'itemname' => $cartitem['itemname'] ?? '',
                ];
            } else if (isset($cartitem['allow']) && $cartitem['allow']) {
                return [
                    'success' => LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS,
                    'itemname' => $cartitem['itemname'] ?? '',
                ];
            } else if (isset($cartitem['allow']) && $cartitem['allow'] == false) {
                return [
                    'success' => LOCAL_SHOPPING_CART_CARTPARAM_ERROR,
                    'itemname' => $cartitem['itemname'] ?? '',
                ];
            }
            // Default behavior.
            return [
                'success' => LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS,
                'itemname' => $cartitem['itemname'] ?? '',
            ];
        }

        // Default.
        return [
            'success' => LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS,
            'itemname' => '',
        ];
    }

    /**
     *
     * Add Item to cart.
     * - First we check if we are below maxitems from the shopping_cart isde.
     * - Then we check if the item is already in the cart and can be add it again the shopping_cart side.
     * - Now we check if the component has the product still available
     * - For any fail, we return success 0.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $userid
     *
     * @return array
     */
    public static function add_item_to_cart(string $component, string $area, int $itemid, int $userid): array {

        global $DB, $USER;

        $buyforuser = false;

        $userid = self::set_user($userid);

        $response = self::allow_add_item_to_cart($component, $area, $itemid, $userid);
        $cartparam = $response['success'];

        $cartstore = cartstore::instance($userid);

        // With item-specific fees every added item can change the resulting fee
        // (the highest item-specific fee wins), so the fee must be recalculated
        // on every add. Re-adding overwrites the existing fee item in the cart.
        $addfee = !$cartstore->has_items()
        || $cartstore->get_total_price_of_items() === 0
        || !empty(get_config('local_shopping_cart', 'allowcustombookingfee'));

        switch ($cartparam) {
            case LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS:
                // This gets the data from the component and also triggers reservation.
                // If reservation is not successful, we have to react here.
                $cartitemarray = self::load_cartitem($component, $area, $itemid, $userid);
                if (isset($cartitemarray['cartitem'])) {
                    // Get the itemdata as array.
                    $cartitem = $cartitemarray['cartitem'];

                    // At this point, we might have added the booking fee to the cart.
                    // This is because we always add the fee first.
                    // But if the price of the item we buy is 0, we don't want to demand a booking fee neither.
                    // Therefore, we need to delete it again from the cart.
                    if (
                        ($cartitem->price() == 0)
                        && count($cartstore->get_items()) < 2
                    ) {
                        $cartstore->delete_bookingfee();
                    }

                    // A fixed cost center (e.g. the provider's) replaces the component's one (#2634).
                    $fixedcostcenter = seller_account::fixed_costcenter($component, $area, $itemid);
                    if ($fixedcostcenter !== null) {
                        $cartitem->costcenter = $fixedcostcenter;
                    }

                    // When we add the cartitem to the cache, we receive an array.
                    $itemdata = $cartstore->add_item($cartitem);

                    // If it applies, we add the rebookingcredit.
                    shopping_cart_rebookingcredit::add_rebookingcredit($area, $buyforuser ? -1 : $userid);

                    $itemdata['success'] = LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS;
                    $itemdata['buyforuser'] = $USER->id == $userid ? 0 : $userid;

                    // Add or reschedule all delete_item_tasks for all the items in the cart.
                    self::add_or_reschedule_addhoc_tasks(
                        $itemdata['expirationtime'],
                        $userid
                    );

                    $context = context_system::instance();
                    // Trigger item deleted event.
                    $event = item_added::create([
                        'context' => $context,
                        'userid' => $USER->id,
                        'relateduserid' => $userid,
                        'other' => [
                            'itemid' => $itemid,
                            'component' => $component,
                        ],
                    ]);

                    $event->trigger();
                } else {
                    $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_ERROR, $userid);
                }
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_COSTCENTER:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_COSTCENTER, $userid);
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_ALREADYINCART:
                // This case means that we have the item already in the cart.
                // Normally, this should not happen, because of JS, but it might occure when a user is...
                // Logged in on two different devices.
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_ALREADYINCART, $userid);
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_CARTISFULL:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_CARTISFULL, $userid);
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_FULLYBOOKED:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_FULLYBOOKED, $userid);
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_ALREADYBOOKED:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_ALREADYBOOKED, $userid);
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_PAYMENTACCOUNT:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_PAYMENTACCOUNT, $userid);
                // The cart shows the seller of the items already in the cart, if known.
                $itemdata['itemname'] = $response['sellername'] ?? '';
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT, $userid);
                $itemdata['itemname'] = $response['itemname'] ?? '';
                break;
            case LOCAL_SHOPPING_CART_CARTPARAM_ERROR:
            default:
                $itemdata = self::get_dummy_item(LOCAL_SHOPPING_CART_CARTPARAM_ERROR, $userid);
                break;
        }

        if ($cartparam == LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS) {
            // If we have nothing in our cart and we are not about...
            // ... to add the booking fee...
            // ... we add the booking fee.
            [$areatocheck] = explode('-', $area);
            if (
                $addfee
                && !in_array(
                    $areatocheck,
                    [
                        'bookingfee',
                        'rebookingfee',
                        'rebookingcredit',
                        'rebookitem',
                        'installments',
                    ]
                )
            ) {
                // If we buy for user, we need to use -1 as userid.
                // Also we add $userid as second param so we can check if fee was already paid.
                shopping_cart_bookingfee::add_fee_to_cart($buyforuser ? -1 : $userid, $buyforuser ? $userid : 0);
            }
        }

        return $itemdata;
    }

    /**
     * Returns a dummy array with the correct success param.
     * @param int $success
     * @param int $userid
     * @return int[]
     * @throws dml_exception
     */
    private static function get_dummy_item(int $success, int $userid) {

        global $USER;

        $itemdata = [];
        $itemdata['itemname'] = ""; // Require to avoid php warning for unprivileged roles.
        $itemdata['success'] = $success;
        $itemdata['buyforuser'] = $USER->id == $userid ? 0 : $userid;
        $itemdata['expirationtime'] = self::get_expirationtime();
        $itemdata['price'] = 0;
        return $itemdata;
    }

    /**
     * Function to set the userid correctly.
     * @param int $userid
     * @return mixed
     * @throws coding_exception
     * @throws dml_exception
     */
    public static function set_user(int $userid) {

        global $USER;

        // If there is no user specified, we determine it automatically.
        if ($userid < 0 || $userid == self::return_buy_for_userid()) {
            $context = context_system::instance();
            if (has_capability('local/shopping_cart:cashier', $context)) {
                $userid = self::return_buy_for_userid();
            }
        } else {
            // As we are not on cashier anymore, we delete buy for user.
            self::buy_for_user(0);
        }
        if ($userid < 1) {
            $userid = $USER->id;
        }
        return $userid;
    }

    /**
     * Get expiration date time plus delta from config.
     *
     * @return int
     */
    public static function get_expirationtime(): int {
        return time() + get_config('local_shopping_cart', 'expirationtime') * 60;
    }

    /**
     * This is to unload all the items from the cart.
     * In the first instance, this is about cached items.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @param bool $unload
     * @return bool
     */
    public static function delete_item_from_cart(
        string $component,
        string $area,
        int $itemid,
        int $userid,
        bool $unload = true
    ): bool {
        global $USER;

        $userid = $userid == 0 ? $USER->id : $userid;

        $cartstore = cartstore::instance($userid);
        $cartstore->delete_item($component, $area, $itemid);

        if ($unload) {
            // This treats the related component side.

            // This function can return an array of items to unload as well.
            $response = self::unload_cartitem($component, $area, $itemid, $userid);
            foreach ($response['itemstounload'] as $cartitem) {
                self::delete_item_from_cart($component, $cartitem->area, $cartitem->itemid, $userid);
            }
        }

        if (isset($response) && isset($response['success']) && $response['success'] == 1) {
            $context = context_system::instance();
            // Trigger item deleted event.
            $event = item_deleted::create([
                'context' => $context,
                'userid' => $USER->id,
                'relateduserid' => $userid,
                'other' => [
                    'itemid' => $itemid,
                    'component' => $component,
                ],
            ]);

            $event->trigger();
        }

        $items = $cartstore->get_items();
        // If there are only fees and/or rebookingcredits left, we delete them.
        if (!empty($items)) {
            // At first, check we can delete.
            $letsdelete = true;
            foreach ($items as $remainingitem) {
                if (
                    ($remainingitem['area'] === 'bookingfee')
                    || ($remainingitem['area'] === 'rebookingcredit')
                ) {
                    continue;
                } else {
                    // If we still have bookable items, we cannot delete fees and credits from cart.
                    $letsdelete = false;

                    // Also check, if we need to adjust rebookingcredit.
                    shopping_cart_rebookingcredit::add_rebookingcredit($area, $userid);
                }
            }

            if ($letsdelete) {
                foreach ($items as $item) {
                    if (
                        ($item['area'] == 'bookingfee' || $item['area'] == 'rebookingcredit')
                        && $item['componentname'] == 'local_shopping_cart'
                    ) {
                        self::delete_all_items_from_cart($userid);
                    }
                }
            }
        }

        return true;
    }

    /**
     *
     * This is to delete all items from cart.
     *
     * @param int $userid
     * @return bool
     */
    public static function delete_all_items_from_cart(int $userid): bool {

        $cartstore = cartstore::instance($userid);
        $cartstore->delete_all_items();
        $cartstore->reset_instance($userid);
        return true;
    }

    /**
     * Get the name of the service provider class
     *
     * @param string $component The component
     * @return string
     * @throws \coding_exception
     */
    public static function get_service_provider_classname(string $component) {
        $providerclass = "$component\\shopping_cart\\service_provider";

        if (class_exists($providerclass)) {
            $rc = new \ReflectionClass($providerclass);
            if ($rc->implementsInterface(local\callback\service_provider::class)) {
                return $providerclass;
            }
        }
        throw new \coding_exception("$component does not have an eligible implementation of payment service_provider.");
    }

    /**
     * Asks the cartitem from the related component.
     *
     * @param string $component Name of the component that the cartitems belong to
     * @param string $area Name of area that the cartitems belong to
     * @param int $itemid An internal identifier that is used by the component
     * @param int $userid
     * @return array
     */
    public static function load_cartitem(string $component, string $area, int $itemid, int $userid): array {

        $providerclass = static::get_service_provider_classname($component);
        return component_class_callback($providerclass, 'load_cartitem', [$area, $itemid, $userid]);
    }

    /**
     * Unloads the cartitem from the related component.
     *
     * @param string $component Name of the component that the cartitems belong to
     * @param string $area Name of the area that the cartitems belong to
     * @param int $itemid An internal identifier that is used by the component
     * @param int $userid
     * @return array
     */
    public static function unload_cartitem(string $component, string $area, int $itemid, int $userid): array {

        $providerclass = static::get_service_provider_classname($component);
        return component_class_callback($providerclass, 'unload_cartitem', [$area, $itemid, $userid]);
    }

    /**
     * Confirms Payment and successful checkout for item.
     * This method also deals with a successful checkout for rebooking item
     * In this case, we don't book, but we cancel the original item.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @param int $identifier the purchase this checkout belongs to, handed to the component so it
     *                        can tell several purchases of the same item apart later
     * @return int one of the callback service_provider DELIVERY_* constants
     */
    public static function successful_checkout(
        string $component,
        string $area,
        int $itemid,
        int $userid,
        int $identifier = 0
    ): int {

        global $USER;

        $providerclass = static::get_service_provider_classname($component);

        // The identifier is passed as a trailing argument on purpose: it is NOT part of the
        // service_provider interface, so implementations that do not declare it simply ignore it
        // (PHP drops surplus arguments on user-defined methods) and no third-party provider breaks.
        $delivered = self::normalize_delivery_result(component_class_callback(
            $providerclass,
            'successful_checkout',
            [$area, $itemid,
            LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER,
            $userid,
            $identifier]
        ));

        if ($delivered !== callback_service_provider::DELIVERY_DELIVERED) {
            // Nothing was delivered, so this must not be announced as a sale.
            return $delivered;
        }

        // The component reported a success. It can still be a success in which nothing reached the
        // user, because they already owned the item - two paid checkouts of the same cart do that.
        // Only the component can tell that apart from a legitimate repeated purchase, so we ask.
        // Components without that callback answer null and keep the behaviour they always had.
        if (
            component_class_callback(
                $providerclass,
                'delivery_was_already_owned',
                [$area, $itemid, $userid]
            ) === true
        ) {
            return callback_service_provider::DELIVERY_ALREADY_OWNED;
        }

        $context = context_system::instance();
        // Trigger item bought event.
        $event = item_bought::create([
            'context' => $context,
            'userid' => $USER->id,
            'relateduserid' => $userid,
            'other' => [
                'itemid' => $itemid,
                'component' => $component,
            ],
        ]);

        $event->trigger();

        return $delivered;
    }

    /**
     * Brings the answer of a component callback into one of the DELIVERY_* constants.
     *
     * A component answers with a plain bool: true delivered the item, false did not. A component
     * without the callback at all answers null, which delivers nothing either. Whether a delivery
     * reached the user is asked separately, see successful_checkout().
     *
     * @param mixed $result what the component callback returned
     * @return int one of the callback service_provider DELIVERY_* constants
     */
    public static function normalize_delivery_result($result): int {

        if ($result === true) {
            return callback_service_provider::DELIVERY_DELIVERED;
        }

        if ($result === false || $result === null) {
            return callback_service_provider::DELIVERY_FAILED;
        }

        $result = (int) $result;

        if (
            !in_array($result, [
                callback_service_provider::DELIVERY_FAILED,
                callback_service_provider::DELIVERY_DELIVERED,
                callback_service_provider::DELIVERY_ALREADY_OWNED,
            ], true)
        ) {
            // An answer we do not know must not be read as a delivery.
            return callback_service_provider::DELIVERY_FAILED;
        }

        return $result;
    }

    /**
     * Cancels Purchase.
     *
     * @param string $component Name of the component that the cartitems belong to
     * @param string $area Name of the area that the cartitems belong to
     * @param int $itemid An internal identifier that is used by the component
     * @param int $userid
     * @param int $identifier the purchase being cancelled, so the component can scope the
     *                        cancellation to it instead of dropping everything for this item
     * @return local\entities\cartitem
     */
    public static function cancel_purchase_for_component(
        string $component,
        string $area,
        int $itemid,
        int $userid,
        int $identifier = 0
    ): bool {

        $providerclass = static::get_service_provider_classname($component);

        // Trailing argument, see the note in successful_checkout(): not part of the interface, so
        // providers that do not declare it are unaffected.
        return component_class_callback($providerclass, 'cancel_purchase', [$area, $itemid, $userid, $identifier]);
    }

    /**
     * Returns 0|1 fore the saved usecredit state, null if no such state exists.
     *
     * @param int $userid
     * @return ?int
     */
    public static function get_saved_usecredit_state(int $userid): ?int {

        $cartstore = cartstore::instance($userid);
        return $cartstore->get_usecredit_state();
    }

    /**
     * Sets the usecredit value in Cache for the user.
     *
     * @param int $userid
     * @param int $usecredit
     * @return void
     */
    public static function save_used_credit_state(int $userid, int $usecredit) {

        $cartstore = cartstore::instance($userid);
        return $cartstore->save_usecredit_state($usecredit);
    }

    /**
     * Sets the useinstallments value in Cache for the user.
     *
     * @param int $userid
     * @param int $useinstallments
     * @return void
     */
    public static function save_used_installments_state(int $userid, int $useinstallments) {

        $cartstore = cartstore::instance($userid);
        return $cartstore->save_useinstallments_state($useinstallments);
    }

    /**
     * To add or reschedule addhoc tasks to delete all the items once the shopping cart is expired.
     * As the expiration date is always calculated by the cart, not the item, this always updates the whole cart.
     *
     * @param int $expirationtime
     * @param int $userid
     * @return int the expiration time that actually holds, never earlier than the one already stored
     */
    public static function add_or_reschedule_addhoc_tasks(int $expirationtime, int $userid) {

        $cartstore = cartstore::instance($userid);
        $items = $cartstore->get_items();
        // When the currently used expiration time is higher than the one we want to set, we take the higher one.
        $expirationtime = $cartstore->set_expiration($expirationtime);

        foreach ($items as $taskdata) {
            // We don't touch booking fee.
            // The fee will be deleted together with the other items.
            if ($taskdata['componentname'] === 'local_shpping_cart') {
                continue;
            }

            // We need to unset expiration time to make sure we don't recreate the tasks.
            unset($taskdata['expirationtime']);

            // The area of the item itself: the task unloads exactly this item. With a fixed "option", the task
            // of any other item (e.g. a subbooking of mod_booking) unloaded the booking option with the item's id
            // instead, and the item itself stayed in the cart and reserved.
            $customdata = [
                'itemid' => $taskdata['itemid'],
                'userid' => $userid,
                'componentname' => $taskdata['componentname'],
                'area' => $taskdata['area'] ?? 'option',
            ];

            $deleteitemtask = new delete_item_task();
            $deleteitemtask->set_userid($userid);
            $deleteitemtask->set_next_run_time($expirationtime);
            $deleteitemtask->set_custom_data($customdata);
            $storedexpirationtime = taskmanager::reschedule_or_queue_adhoc_task_to_later($deleteitemtask);

            // Here we check if we had a task scheduled for later.
            if ($storedexpirationtime > $expirationtime) {
                $expirationtime = $cartstore->set_expiration($storedexpirationtime);
            }
        }

        return $expirationtime;
    }

    /**
     * Gives the price of an item back as credit, because it was paid but could not be delivered.
     *
     * The money has arrived, so the item keeps its ledger entry. What the user did not get is
     * returned as credit, which keeps the sum of the ledger equal to what the provider collected
     * and leaves the decision (pay back or rebook) to the organisation.
     *
     * @param array $item
     * @param int $userid
     * @param bool $isduplicate true when the user already owned the item, which reads differently
     *                          in the cash report than an item that could not be delivered at all
     * @return void
     */
    public static function refund_undelivered_item_as_credit(array $item, int $userid, bool $isduplicate = false) {

        global $USER;

        $price = (float) ($item['price'] ?? 0);

        if ($price <= 0) {
            return;
        }

        $currency = $item['currency'] ?? (get_config('local_shopping_cart', 'globalcurrency') ?: 'EUR');
        $costcenter = $item['costcenter'] ?? '';

        $credited = shopping_cart_credits::credit_or_report_refund(
            $userid,
            $price,
            $currency,
            $costcenter,
            event\refund_required::REASON_UNDELIVERED,
            $item
        );

        $now = time();

        $ledgerrecord = new stdClass();
        $ledgerrecord->userid = $userid;
        $ledgerrecord->itemid = 0;
        $ledgerrecord->itemname = get_string(
            $isduplicate ? 'itemalreadyowned' : 'itemnotdelivered',
            'local_shopping_cart'
        );
        $ledgerrecord->price = 0;
        $ledgerrecord->credits = $credited;
        $ledgerrecord->currency = $currency;
        $ledgerrecord->costcenter = $costcenter;
        $ledgerrecord->componentname = 'local_shopping_cart';
        $ledgerrecord->identifier = $item['identifier'] ?? 0;
        $ledgerrecord->payment = LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_CORRECTION;
        $ledgerrecord->paymentstatus = LOCAL_SHOPPING_CART_PAYMENT_SUCCESS;
        $ledgerrecord->usermodified = $USER->id;
        $ledgerrecord->timemodified = $now;
        $ledgerrecord->timecreated = $now;
        $ledgerrecord->annotation = get_string(
            $isduplicate ? 'itemalreadyownedannotation' : 'itemnotdeliveredannotation',
            'local_shopping_cart',
            (object) [
                'itemname' => $item['itemname'] ?? '',
                'identifier' => $item['identifier'] ?? '',
            ]
        );

        self::add_record_to_ledger_table($ledgerrecord);
    }

    /**
     * Add the selected user to global variable ($_GET).
     *
     * @param int $userid
     * @return int
     */
    public static function buy_for_user(int $userid): int {
        $_GET['_buyforuser_'] = $userid;
        return $userid;
    }

    /**
     * The user whose cart or history a web service of the cart works on.
     *
     * Every web service which takes a userid from the client resolves it here:
     * - 0 or the id of the logged-in user: the logged-in user.
     * - A negative id: the user a cashier buys for (_buyforuser_); without the cashier
     *   capability, or without such a user, the logged-in user.
     * - The id of another user: only with the cashier capability.
     *
     * @param int $userid the userid sent by the client
     * @param \context|null $context defaults to the system context
     * @return int
     * @throws \required_capability_exception if the id of another user is sent without the cashier capability
     */
    public static function get_userid_for_webservice(int $userid, ?\context $context = null): int {
        global $USER;

        $context = $context ?? context_system::instance();
        $ownid = (int)$USER->id;

        if ($userid === 0 || $userid === $ownid) {
            return $ownid;
        }

        $iscashier = has_capability('local/shopping_cart:cashier', $context);

        if ($userid < 0) {
            if (!$iscashier) {
                return $ownid;
            }
            $buyforuserid = (int)self::return_buy_for_userid();
            return $buyforuserid > 0 ? $buyforuserid : $ownid;
        }

        if (!$iscashier) {
            throw new \required_capability_exception($context, 'local/shopping_cart:cashier', 'nopermissions', '');
        }
        return $userid;
    }

    /**
     * Return userid from optional param. global userid if not to be found.
     *
     * @return int
     */
    public static function return_buy_for_userid() {
        global $USER;

        $userid = optional_param('_buyforuser_', 0, PARAM_INT);

        if (!$userid) {
            $userid = $USER->id;
        }

        return $userid;
    }

    /**
     * This function confirms that a user has paid for the items which are currently in her shopping cart...
     * .. or the items passed by shopping cart history. The second option is the case when we use the payment module of moodle.
     *
     * 1. Check if price is 0. If so, user can pay for herself, or cashier can pay for others.
     * 2. Create an identifier if there is none.
     * 3. If we were paying by card, we need to use credits.
     *
     * @param int $userid
     * @param int $paymenttype
     * @param ?array $datafromhistory
     * @param ?string $annotation - empty on default
     * @return array
     */
    public static function confirm_payment(
        int $userid,
        int $paymenttype,
        ?array $datafromhistory = null,
        ?string $annotation = ''
    ) {
        global $DB, $USER;

        $identifier = 0;

        // We use this flag to keep track if we have already used the credits or not.
        $creditsalreadyused = false;

        // We deal with two separate cases.
        // If we receive the data via the callback from a payment provider...
        // ... we will have an identifier and $datafromhistory will actually hold the records retrieved...
        // ... from shopping_cart_history table via this identifier.
        // If not, we need to create the identifier first, because we checkout via cashier or pay with credits.

        $context = context_system::instance();

        // When the function is called from webservice, we don't have a $datafromhistory array.
        if (!$data = $datafromhistory) {
            $cartstore = cartstore::instance($userid);
            $data = $cartstore->get_data();
            $data['costcenter'] = $cartstore->get_costcenter();

            // If the price is not null, user has to have cashier rights to proceed here.
            if (
                ($data['price'] != 0)
                && !has_capability('local/shopping_cart:cashier', $context)
            ) {
                return [
                    'status' => 0,
                    'error' => get_string('nopermission', 'local_shopping_cart'),
                    'credit' => (float)$data['remainingcredit'] ?? 0.0,
                    'identifier' => $identifier,
                ];
            }
            if (
                $paymenttype === LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS
                && seller_terms::is_acceptance_missing($data['items'] ?? [], $userid)
            ) {
                return [
                    'status' => 0,
                    'error' => get_string('error:sellertermsnotaccepted', 'local_shopping_cart'),
                    'credit' => (float)($data['remainingcredit'] ?? 0),
                    'identifier' => $identifier,
                ];
            }
            // Now the user either has enough credit to pay for herself, or she is a cashier.
            $identifier = shopping_cart_history::create_unique_cart_identifier($userid);
        } else {
            // A gateway may deliver the same order more than once (webhook plus return url, retries).
            // If every record of this identifier is already confirmed, there is nothing left to book.
            if (!empty($data['identifier'])) {
                $records = $DB->get_records('local_shopping_cart_history', ['identifier' => (int) $data['identifier']]);
                $alreadyconfirmed = !empty($records);
                foreach ($records as $record) {
                    if ((int) $record->paymentstatus !== LOCAL_SHOPPING_CART_PAYMENT_SUCCESS) {
                        $alreadyconfirmed = false;
                        break;
                    }
                }
                if ($alreadyconfirmed) {
                    [$balance] = shopping_cart_credits::get_balance($userid);
                    return [
                        'status' => 1,
                        'error' => '',
                        'credit' => (float) $balance,
                        'identifier' => (int) $data['identifier'],
                    ];
                }
            }

            // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
            // TODO: Migrate everything to the cartstore & pricemodifiers.

            // Even if we get the data from history, we still need to look in cache.
            // With this, we will know how much the user actually paid and how much comes from her credits.
            // Now we need to store the new credit balance.
            if (
                !empty($data['usecredit'])
            ) {
                shopping_cart_credits::use_credit($userid, $data);
                $creditsalreadyused = true;
            }
        }

        // Check if we have items for this user.
        if (empty($data['items'])) {
            return [
                    'status' => 0,
                    'error' => get_string('noitemsincart', 'local_shopping_cart'),
                    'credit' => 0.0,
                    'identifier' => $identifier,
            ];
        }

        $totalprice = 0;
        $success = true;
        $error = [];

        if (!shopping_cart_rebookingcredit::check_if_enough_items_for_rebooking($data)) {
            return [
                'status' => 0,
                'error' => get_string('rebookingnonewitemselected', 'local_shopping_cart'),
                'credit' => 0.0,
                'identifier' => $identifier,
            ];
        }
        // When we come from rebooking, we need to correct the price of the rebooking item.
        // The total price can't be below 0.
        shopping_cart_rebookingcredit::correct_item_price_for_rebooking($data);

        // When we use credits, we have to log this in the ledger so cash report will have the correct sums!
        if (isset($data["usecredit"]) && $data["usecredit"] && isset($data["credit"]) && $data["credit"] > 0) {
            // If we have no identifier, we look for it in items.
            if (empty($identifier)) {
                foreach ($data["items"] as $item) {
                    if (!empty($item['identifier'])) {
                        $identifier = $item['identifier'];
                        break;
                    }
                }
            }

            $ledgerrecord = new stdClass();
            $ledgerrecord->userid = $userid;
            $ledgerrecord->itemid = 0;
            $ledgerrecord->price = (float) (-1.0) * $data["deductible"];
            $ledgerrecord->credits = (float) (-1.0) * $data["deductible"];
            $ledgerrecord->currency = $data["currency"];
            $ledgerrecord->componentname = 'local_shopping_cart';
            $ledgerrecord->identifier = $identifier;
            $ledgerrecord->payment = $paymenttype;
            $ledgerrecord->paymentstatus = LOCAL_SHOPPING_CART_PAYMENT_SUCCESS;
            $ledgerrecord->usermodified = $USER->id;
            $ledgerrecord->timemodified = time();
            $ledgerrecord->timecreated = time();
            $ledgerrecord->itemname = get_string('creditsused', 'local_shopping_cart');
            $ledgerrecord->annotation = get_string('creditsusedannotation', 'local_shopping_cart');
            $ledgerrecord->address_billing = $data['address_billing'] ?? 0;
            $ledgerrecord->address_shipping = $data['address_shipping'] ?? 0;
            $ledgerrecord->vatnumber = $data['vatnrnumber'] ?? null;
            self::add_record_to_ledger_table($ledgerrecord);
        }

        // Run through all items still in the cart and confirm payment.
        foreach ($data['items'] as $item) {
            // Whether this single item could be delivered. It is reset for every item, while
            // $success keeps track of the order as a whole.
            $itemsuccess = true;
            $isduplicate = false;

            // We might retrieve the items from history or via cache. From history, they come as stdClass.
            $item = (array) $item;

            // We make sure that all our items have the address and billing information.
            $item['address_billing'] = $data['address_billing'] ?? '';
            $item['address_shipping'] = $data['address_shipping'] ?? '';
            $item['vatnumber'] = $data['vatnrnumber'] ?? '';

            $totalprice += $item['price'];

            // If the item identifier is specified (this is only the case, when we get data from history)...
            // ... we use the identifier. Else, it stays the same.
            $identifier = $item['identifier'] ?? $identifier;

            // In the shoppingcart history, we don't store the name.
            if (!isset($item['itemname'])) {
                $item['itemname'] = $item['itemid'];
            }

            // Here, we have two different ways to call the component callback.
            // And for rebooking, there is quite some change going, as we actually replace the item.
            if (
                ($item['componentname'] === 'local_shopping_cart')
                && ($item['area'] === 'rebookitem')
            ) {
                shopping_cart_rebookingcredit::checkout_rebooking_item(
                    $item['componentname'],
                    $item['area'],
                    $item['itemid'],
                    $userid,
                );
            } else {
                $delivered = self::successful_checkout(
                    $item['componentname'],
                    $item['area'],
                    $item['itemid'],
                    $userid,
                    (int)$identifier
                );

                if ($delivered === callback_service_provider::DELIVERY_ALREADY_OWNED) {
                    // The user has paid for something they already own. This happens when two
                    // checkouts of the same cart are paid - one identifier per call of
                    // checkout.php is intended, so this is a legitimate state, not an error.
                    // The item must not be sold a second time, so it is credited below, but the
                    // order itself is fine and the buyer must not see a failure.
                    $itemsuccess = false;
                    $isduplicate = true;

                    $context = context_system::instance();
                    $event = duplicate_purchase::create([
                        'context' => $context,
                        'userid' => $USER->id,
                        'relateduserid' => $userid,
                        'other' => [
                            'itemid' => $item['itemid'],
                            'component' => $item['componentname'],
                            'area' => $item['area'],
                            'identifier' => $identifier,
                            'price' => $item['price'] ?? 0,
                        ],
                    ]);
                    $event->trigger();
                } else if ($delivered !== callback_service_provider::DELIVERY_DELIVERED) {
                    // Only this item could not be delivered. The money for the whole order has
                    // arrived, so every other item of it still has to be booked, see the order
                    // flag below.
                    $itemsuccess = false;
                    $success = false;
                    $error[] = get_string('itemcouldntbebought', 'local_shopping_cart', $item['itemname']);

                    $context = context_system::instance();
                    // Trigger item deleted event.
                    $event = item_notbought::create([
                        'context' => $context,
                        'userid' => $USER->id,
                        'relateduserid' => $userid,
                        'other' => [
                            'itemid' => $item['itemid'],
                            'component' => $item['componentname'],
                        ],
                    ]);
                    $event->trigger();
                }
            }

            // The money for this item has arrived in any case, so it is booked in any case. An item
            // that could not be delivered is given back as credit further down.
            // Delete Item from cache.
            // Here, we don't need to unload the component, so the last parameter is false.
            self::delete_item_from_cart($item['componentname'], $item['area'], $item['itemid'], $userid, false);

            // We create this entry only for cash payment, that is when there is no datafromhistory yet.
            if (!$datafromhistory) {
                $paymentmethod = $paymenttype;

                // Make sure we can pass on a valid value.
                $item['discount'] = ($item['discount'] ?? 0) + ($item['coupondiscount'] ?? 0);
                $item['identifier'] = $identifier;
                $item['annotation'] = $annotation ?? '';
                $item['payment'] = $paymentmethod;
                $item['usermodified'] = $USER->id;
                $item['address_billing'] = $data['address_billing'] ?? 0;
                $item['address_shipping'] = $data['address_shipping'] ?? 0;
                $item['taxcountrycode'] = $data['taxcountrycode'] ?? 0;
                $item['vatnumber'] = $data['vatnrnumber'] ?? '';
                if (
                    ($item['componentname'] === 'local_shopping_cart')
                    && ($item['area'] === 'rebookitem')
                ) {
                        $historyitem = shopping_cart_history::return_item_from_history($item['itemid']);

                        $item['schistoryid'] = $item['itemid'];
                        $item['itemid'] = $historyitem->itemid;
                }

                $id = shopping_cart_history::create_entry_in_history(
                    $userid,
                    $item['itemid'],
                    $item['itemname'],
                    $item['price'],
                    $item['discount'],
                    $item['currency'],
                    $item['componentname'],
                    $item['area'],
                    $item['identifier'],
                    $item['payment'],
                    LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
                    $item['canceluntil'] ?? null,
                    $item['serviceperiodstart'] ?? 0,
                    $item['serviceperiodend'] ?? 0,
                    $item['tax'] ?? null,
                    $item['taxpercentage'] ?? null,
                    $item['taxcategory'] ?? null,
                    $item['costcenter'] ?? null,
                    $item['annotation'],
                    $item['usermodified'],
                    $item['schistoryid'] ?? null,
                    $item['installments'] ?? 0,
                    $item['json'] ?? '',
                    $item['address_billing'],
                    $item['address_shipping'],
                    $item['taxcountrycode'],
                    $item['vatnumber'],
                );

                $item['id'] = $id;
                // If we just paid for an installment, we need a very special treatment.
                if (
                    $item['componentname'] === 'local_shopping_cart'
                    && strpos($item['area'], 'installment') !== false
                ) {
                    $item['id'] = $id;
                }
            }
            if ($datafromhistory) {
                $item['discount'] = ($item['discount'] ?? 0) + ($item['coupondiscount'] ?? 0);
            }
            // The coupon is recorded on an item only if it actually reduced that item's price.
            // Items that opted out, were not opted in or got nothing from an already used up
            // absolute coupon must not count as a coupon usage in the ledger.
            if (!empty($data['coupon']) && !empty($item['coupondiscount'])) {
                // The cart stores the coupon id, because several sellers can use the same code (#2638).
                if (!empty($data['couponid'])) {
                    $item['coupon'] = (string)(int)$data['couponid'];
                } else {
                    $couponrecord = $DB->get_record(
                        'local_shopping_cart_coupons',
                        ['coupon' => $data['coupon']],
                        'id',
                        IGNORE_MULTIPLE
                    );
                    $item['coupon'] = $couponrecord ? (string)$couponrecord->id : null;
                }
            } else {
                $item['coupon'] = null;
            }
            shopping_cart_history::set_success_in_db(
                [(object)$item],
                $itemsuccess ? LOCAL_SHOPPING_CART_PAYMENT_SUCCESS : LOCAL_SHOPPING_CART_PAYMENT_CANCELED
            );

            if (!$itemsuccess) {
                self::refund_undelivered_item_as_credit($item, $userid, $isduplicate);
            }
        }

        // In our ledger, the credits table, we add an entry and make sure we actually deduce any credit we might have.
        // Only do this, if credits have not been used yet.
        if (
            !$creditsalreadyused && isset($data['usecredit'])
            && $data['usecredit'] === true
        ) {
            shopping_cart_credits::use_credit($userid, $data);
        } else {
            $data['remainingcredit'] = 0;
        }

        if ($success) {
            if ($paymenttype == LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_MANUAL) {
                // Trigger manual rebook event, so we can react on it within other plugins.
                $event = payment_rebooked::create([
                    'context' => context_system::instance(),
                    'userid' => $USER->id, // The cashier.
                    'relateduserid' => $userid, // The user for whom the rebooking was done.
                    'other' => [
                        'userid' => $userid, // The user for whom the rebooking was done.
                        'identifier' => $identifier,
                        'annotation' => $annotation, // The annotation. Might also contain an OrderID.
                        'usermodified' => $USER->id, // The cashier.
                    ],
                ]);
                $event->trigger();
            }

            // There can be a case during rebooking, where we are stuck with a negative total.
            // This negative total needs to be transformed to a credit.

            if ($totalprice < 0) {
                $now = time();
                $id = $data['identifier'] ?? $identifier;
                // Add credit to the user.
                $correctiondata = (object)[
                    'userid' => $userid,
                    'currency' => $data['currency'],
                    'creditsmanagercredits' => -$totalprice,
                    'creditsmanagerreason' => get_string('rebookingidentifier', 'local_shopping_cart', $id),
                    'payment' => LOCAL_SHOPPING_CART_PAYMENT_METHOD_REBOOKING_CREDITS_CORRECTION,
                    'timemodified' => $now,
                    'timecreated' => $now,
                    'identifier' => $id,
                    'costcenter' => $data['costcenter'] ?? '',
                ];
                shopping_cart_credits::creditsmanager_correct_credits($correctiondata);
            }

            // The coupon of this checkout has been used. It must not stay in the buyer's cart,
            // otherwise it would silently apply to the next purchase without checking the limits.
            if (!empty($data['coupon'])) {
                $couponmanager = new cart_coupon_manager(cartstore::instance($userid));
                if ($couponmanager->get_applied_coupon() === (string) $data['coupon']) {
                    $couponmanager->clear_coupon();
                }
            }

            // We now trigger an event to card & cashier checkout to react on it.
            if (!empty($identifier)) {
                $schlist = new shoppingcart_history_list($userid, $identifier, true);

                $schlist->insert_list($data);
                $data['success'] = 1;
                $data['finished'] = 1;

                $event = payment_confirmed::create([
                    'context' => context_system::instance(),
                    'userid' => $userid,
                    'relateduserid' => $USER->id,
                    'other' => [
                        'identifier' => $identifier ?? null,
                        'price' => $data['price'],
                        'cart' => json_encode($data),
                        'component' => 'mod_booking', // We want to use this event in mod booking rules.

                    ],
                ]);

                $event->trigger();
            }

            return [
                    'status' => 1,
                    'error' => '',
                    'credit' => (float)($data['remainingcredit'] ?? 0),
                    'identifier' => $identifier,

            ];
        } else {
            return [
                    'status' => 0,
                    'error' => implode('<br>', $error),
                    'credit' => (float)($data['remainingcredit'] ?? 0),
                    'identifier' => $identifier,
            ];
        }
    }

    /**
     * Cancel every successful purchase a user holds for one item, each one properly refunded.
     *
     * The "undo my booking" button on an item knows only the item, not the individual purchases -
     * but a user can have bought the same item several times. Cancelling just one of them leaves
     * the rest silently in place, so this walks all of them, oldest first, and cancels each through
     * the regular path (its own remaining value, cancellation fee and component callback).
     *
     * @param string $componentname
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @return array success (1 when every purchase was cancelled), error, credit (total granted),
     *               cancelled (number of purchases cancelled)
     */
    public static function cancel_all_purchases_for_item(
        string $componentname,
        string $area,
        int $itemid,
        int $userid
    ): array {

        global $DB;

        $purchases = $DB->get_records('local_shopping_cart_history', [
            'componentname' => $componentname,
            'area' => $area,
            'itemid' => $itemid,
            'userid' => $userid,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
        ], 'id ASC', 'id');

        if (empty($purchases)) {
            return [
                'success' => 0,
                'error' => get_string('nopurchasefound', 'local_shopping_cart'),
                'credit' => 0,
                'cancelled' => 0,
            ];
        }

        $cancelled = 0;
        $errors = [];
        $credit = 0.0;
        foreach ($purchases as $purchase) {
            $result = self::cancel_purchase($itemid, $area, $userid, $componentname, (int)$purchase->id);
            if (empty($result['success'])) {
                $errors[] = (string)($result['error'] ?? '');
                continue;
            }
            $cancelled++;
            // Cancel_purchase() reports the resulting balance, so the last successful one carries
            // The total. Reading it here keeps this method free of its own credit arithmetic.
            $credit = (float)($result['credit'] ?? $credit);
        }

        return [
            'success' => empty($errors) ? 1 : 0,
            'error' => implode(' ', array_filter(array_unique($errors))),
            'credit' => $credit,
            'cancelled' => $cancelled,
        ];
    }

    /**
     * Cancel one specific purchase, named by the identifier the component stored at checkout.
     *
     * cancel_purchase() falls back to the most recent purchase when it is given no history id,
     * which is wrong as soon as a user bought the same item more than once. A component that kept
     * the identifier handed to it in successful_checkout() can name the purchase exactly, without
     * having to know anything about this plugin's history table.
     *
     * @param string $componentname
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @param int $identifier the purchase reference from successful_checkout()
     * @return array same shape as cancel_purchase(): success, error, credit
     */
    public static function cancel_purchase_by_identifier(
        string $componentname,
        string $area,
        int $itemid,
        int $userid,
        int $identifier
    ): array {

        global $DB;

        $historyid = (int)$DB->get_field('local_shopping_cart_history', 'id', [
            'componentname' => $componentname,
            'area' => $area,
            'itemid' => $itemid,
            'userid' => $userid,
            'identifier' => $identifier,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
        ], IGNORE_MULTIPLE);

        if (empty($historyid)) {
            return [
                'success' => 0,
                'error' => get_string('nopurchasefound', 'local_shopping_cart'),
                'credit' => 0,
            ];
        }

        return self::cancel_purchase($itemid, $area, $userid, $componentname, $historyid);
    }

    /**
     * Function to cancel purchase of item. The price of the item will be handled as a credit for the next purchases.
     *
     * @param int $itemid
     * @param string $area
     * @param int $userid
     * @param string $componentname
     * @param int|null $historyid
     * @param float $customcredit
     * @param float $cancelationfee
     * @param int $applytocomponent
     * @param int $applygivenquota
     *
     * @return array
     */
    public static function cancel_purchase(
        int $itemid,
        string $area,
        int $userid,
        string $componentname,
        ?int $historyid = null,
        float $customcredit = 0.0,
        float $cancelationfee = 0.0,
        int $applytocomponent = 1,
        int $applygivenquota = 0
    ): array {

        global $USER, $DB;
        // A user can only cancel for herself, unless she is cashier.
        if ($USER->id != $userid) {
            $context = context_system::instance();
            if (!has_capability('local/shopping_cart:cashier', $context)) {
                return [
                    'success' => 0,
                    'error' => get_string('nopermission', 'local_shopping_cart'),
                    'credit' => 0,
                ];
            }
        }

        // At this point, we need a fallback when the historyid is empty.
        // This happens typically when the cancel comes from outside shopping.
        // We then just take the newest matching purchase.
        if (empty($historyid)) {
            $record = shopping_cart_history::get_most_recent_historyitem(
                $componentname,
                $area,
                $itemid,
                $userid
            );
            $historyid = empty($record) ? 0 : $record->id;
        }

        // Check if cancelation is still within the allowed period set in shopping_cart_history.
        if (!self::allowed_to_cancel($historyid, $itemid, $area, $userid)) {
            return [
                    'success' => 0,
                    'error' => get_string('nopermission', 'local_shopping_cart'),
                    'credit' => 0,
            ];
        }

        // A payment plugin may block it, e.g. while the payment is disputed at the bank (#2651).
        $history = $DB->get_record('local_shopping_cart_history', ['id' => $historyid], 'id, identifier');
        $blocked = $history ? hook\purchase_cancellable::blocked_reason($history) : null;
        if ($blocked !== null) {
            return [
                'success' => 0,
                'error' => $blocked,
                'credit' => 0,
            ];
        }

        // Sometimes, we don't want a callback to the compoonent.
        if ($applytocomponent == 1) {
            // Which purchase is being cancelled: the component may hold several for the same item
            // (bought separately) and can only keep the others alive if it is told which one goes.
            $identifier = (int)$DB->get_field('local_shopping_cart_history', 'identifier', ['id' => $historyid]);
            if (!self::cancel_purchase_for_component($componentname, $area, $itemid, $userid, $identifier)) {
                return [
                        'success' => 0,
                        'error' => get_string('canceldidntwork', 'local_shopping_cart'),
                        'credit' => 0,
                ];
            }
        }

        // The credit field can only be transmitted by authorized user.
        if (!empty($customcredit)) {
            $context = context_system::instance();
            if (!has_capability('local/shopping_cart:cashier', $context)) {
                $customcredit = 0.0;
            }
        }

        [$success, $error, $credit, $currency, $record]
            = shopping_cart_history::cancel_purchase(
                $itemid,
                $userid,
                $componentname,
                $area,
                $historyid
            );

        // Only the Cashier can override the credit. If she has done so, we use it.
        // Else, we use the normal credit.
        $context = context_system::instance();
        if (
            !has_capability('local/shopping_cart:cashier', $context)
            || $userid == $USER->id
        ) {
            // If the cashier is cancelling her own booking, she also gets normal credit.
            if (empty($customcredit)) {
                $customcredit = $credit;
            }
        }

        if ($success == 1) {
            /* If the user canceled herself and a cancelation fee is set in config settings
            we deduce the standard fee from the credit. */
            if ($userid == $USER->id) {
                if (
                    ($cancelationfee = get_config('local_shopping_cart', 'cancelationfee'))
                    && $cancelationfee > 0
                ) {
                    $customcredit -= $cancelationfee;
                }

                if (
                    get_config('local_shopping_cart', 'calculateconsumation')
                    || get_config('local_shopping_cart', 'calculateconsumationfixedpercentage') > 0
                ) {
                    $applygivenquota = 1;
                }
            }

            if (!empty($applygivenquota)) {
                // Reduction of credit because of cancelationfee is done in modal.
                $quota = self::get_quota_consumed(
                    $componentname,
                    $area,
                    $itemid,
                    $userid,
                    $historyid,
                    $customcredit
                );

                if (
                    isset($quota['remainingvalue'])
                    && isset($quota['quota'])
                    && $quota['quota'] > 0
                ) {
                    $customcredit = $quota['remainingvalue'];
                }
            }

            // Check if round the refund amount is enabled.
            if (get_config('local_shopping_cart', 'roundrefundamount')) {
                // Apply rounding to refund value.
                // We round to full int as we already know that roundrefundamount is turned on.
                $refundamountprecision = 0;
                if ($customcredit > 0) {
                    // We do not round if it's negative.
                    $customcredit = round($customcredit, $refundamountprecision);
                }
            }

            // Make sure customcredit is never negative due to cancelation fee.
            // For cashier as well as for self booking users.
            if ($customcredit < 0) {
                /* Example: Price was 2 EUR, but cancelation fee is 3 EUR.
                This would lead to a customcredit of -1 EUR.
                We then reduce the cancelation fee by this 1 EUR, so the user gets 0 credit
                and the cancelation fee is only 2 EUR. */
                $cancelationfee = $cancelationfee + $customcredit;
                $customcredit = 0;
            }
            $newcredit = self::book_cancellation(
                $record,
                $userid,
                (int)$historyid,
                $itemid,
                $componentname,
                $customcredit,
                $cancelationfee > 0 ? $cancelationfee : 0,
                $currency
            );
        }

        return [
            'success' => $success,
            'error' => $error,
            'credit' => $newcredit,
        ];
    }

    /**
     * Books a cancelled purchase: money back (credit, or refund when credits are off), ledger row, cancellation
     * invoice and event item_canceled. The history row must already be cancelled.
     *
     * @param stdClass $record Cancelled history row.
     * @param int $userid Buyer.
     * @param int $historyid
     * @param int $itemid
     * @param string $componentname
     * @param float $refund Amount the buyer gets back.
     * @param float $cancelationfee Fee kept.
     * @param string $currency
     * @return float The buyer's credit balance afterwards.
     */
    private static function book_cancellation(
        stdClass $record,
        int $userid,
        int $historyid,
        int $itemid,
        string $componentname,
        float $refund,
        float $cancelationfee,
        string $currency
    ): float {
        global $DB, $USER;
        $costcenter = $record->costcenter ?? "";
        if (shopping_cart_credits::credits_disabled()) {
            // No credit: the amount goes back to the original payment method (#2637), or to the admins (#2636).
            if ($refund > 0) {
                refund_manager::request(
                    $userid,
                    $refund,
                    $cancelationfee,
                    $currency,
                    $costcenter,
                    event\refund_required::REASON_CANCELLATION,
                    (array)$record
                );
            }
            $refund = 0.0;
            [$newcredit] = shopping_cart_credits::get_balance($userid, $costcenter);
        } else {
            [$newcredit] = shopping_cart_credits::add_credit($userid, $refund, $currency, $costcenter);
        }

        // We also need to insert a record into the ledger table.
        // GH-122 - Cancellations need their own identifier, so they can have their own receipts.
        $originalidentifier = (int)($record->identifier ?? 0);
        $record->identifier = shopping_cart_history::create_unique_cart_identifier($userid);
        // Add the prefix and annotation.
        $record->itemname = get_string('canceled', 'local_shopping_cart') . " - " . $record->itemname;
        $record->annotation = get_string('canceled', 'local_shopping_cart');
        $record->credits = $refund;
        $record->fee = $cancelationfee;
        $record->schistoryid = $historyid;
        self::add_record_to_ledger_table($record);

        // An invoiced purchase gets a cancellation invoice from the same sequence; the invoice stays (#2634).
        invoicenumber::assign_cancellation((int)$record->identifier, $originalidentifier);

        // Payment account (seller) of the cancelled purchase, for observers such as a marketplace (#2637).
        $saleaccountid = $DB->get_field_select(
            'local_shopping_cart_ledger',
            'accountid',
            'identifier = :identifier AND itemid = :itemid AND componentname = :component AND paymentstatus = :success',
            [
                'identifier' => $originalidentifier,
                'itemid' => $itemid,
                'component' => $componentname,
                'success' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
            ],
            IGNORE_MULTIPLE
        );
        item_canceled::create([
            'context' => context_system::instance(),
            'userid' => $USER->id,
            'relateduserid' => $userid,
            'other' => [
                'itemid' => $itemid,
                'component' => $componentname,
                'accountid' => $saleaccountid ? (int)$saleaccountid : null,
            ],
        ])->trigger();
        return (float)$newcredit;
    }

    /**
     * The seller called the item off: every successful purchase of it is cancelled and paid back in full.
     *
     * Server side and component initiated, so there is no permission or deadline check and no callback to the
     * component (it removes its bookings itself). Used by local_marketplace when a provider cancels a booking
     * option (#2650).
     *
     * @param string $componentname
     * @param string $area
     * @param int $itemid
     * @return int Number of purchases cancelled.
     */
    public static function cancel_purchases_of_item(string $componentname, string $area, int $itemid): int {
        global $DB;
        $rows = $DB->get_records('local_shopping_cart_history', [
            'componentname' => $componentname,
            'area' => $area,
            'itemid' => $itemid,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
        ], 'id', 'id, userid, identifier');
        $cancelled = 0;
        foreach ($rows as $row) {
            // A disputed payment is paid back by the bank, not here (#2651).
            if (hook\purchase_cancellable::blocked_reason($row) !== null) {
                continue;
            }
            $result = shopping_cart_history::cancel_purchase($itemid, (int)$row->userid, $componentname, $area, (int)$row->id);
            if (empty($result[0])) {
                continue;
            }
            [, , $refund, $currency, $record] = $result;
            self::book_cancellation(
                $record,
                (int)$row->userid,
                (int)$row->id,
                $itemid,
                $componentname,
                (float)$refund,
                0.0,
                (string)$currency
            );
            $cancelled++;
        }
        return $cancelled;
    }

    /**
     * Grant a partial refund for an already purchased item as credit, WITHOUT cancelling the
     * original purchase.
     *
     * Use case: a slot booking is moved to a cheaper slot. The booking stays active on the new
     * slots; only the price difference is refunded. Unlike {@see self::cancel_purchase()} this:
     *  - does NOT flip the original purchase to "cancelled" (the buyer keeps an active purchase),
     *  - does NOT require the cashier capability (it is server-side, component-initiated; the
     *    calling component is responsible for authorising the refund),
     *  - is NOT routed through the rebookingcredit machinery (that is reserved for option switches).
     *
     * The refund is booked as credit and recorded as its own ledger entry with payment method
     * {@see LOCAL_SHOPPING_CART_PAYMENT_METHOD_PARTIAL_REFUND} and the given description, so it
     * receives its own receipt via the existing extra-receipt template (no dedicated document
     * setting is required).
     *
     * @param string $component component the item belongs to (e.g. 'mod_booking')
     * @param string $area payment area within the component
     * @param int $itemid item id within the component/area
     * @param int $userid user receiving the refund
     * @param float $amount refund amount (gross, in the purchase currency); must be > 0 and is
     *                      capped at the originally paid price
     * @param string $description human readable description for ledger and receipt
     * @param string $costcenter optional cost center; defaults to the original purchase's
     * @return array ['success' => int, 'error' => string, 'credit' => float, 'identifier' => int]
     */
    public static function add_partial_refund(
        string $component,
        string $area,
        int $itemid,
        int $userid,
        float $amount,
        string $description,
        string $costcenter = ''
    ): array {

        global $USER;

        if ($amount <= 0) {
            return [
                'success' => 0,
                'error' => get_string('partialrefund:invalidamount', 'local_shopping_cart'),
                'credit' => 0.0,
                'identifier' => 0,
            ];
        }

        // A partial refund is only valid against an existing successful purchase of this item.
        // Note: get_most_recent_historyitem() returns an empty stdClass (not false) when nothing
        // is found, so we must check for a real record id rather than empty().
        $record = shopping_cart_history::get_most_recent_historyitem($component, $area, $itemid, $userid);
        if (empty($record) || empty($record->id)) {
            return [
                'success' => 0,
                'error' => get_string('partialrefund:nopurchase', 'local_shopping_cart'),
                'credit' => 0.0,
                'identifier' => 0,
            ];
        }

        // Never refund more than is still owed on the purchase: the price minus every partial
        // refund already granted against it. Capping against the bare price would let repeated
        // partial refunds add up past what was paid (three refunds of 45.00 on a 45.00 purchase
        // each pass the price check on their own), and the later full cancellation subtracts the
        // same sum, so both payouts stay inside the one purchase.
        $refundable = round(
            max(0.0, (float) $record->price - shopping_cart_history::get_partial_refunds_sum((int) $record->id)),
            2
        );
        if ($refundable <= 0) {
            return [
                'success' => 0,
                'error' => get_string('partialrefund:nothingleft', 'local_shopping_cart'),
                'credit' => 0.0,
                'identifier' => 0,
            ];
        }
        if ($amount > $refundable) {
            $amount = $refundable;
        }

        $currency = $record->currency ?? (get_config('local_shopping_cart', 'globalcurrency') ?: 'EUR');
        if ($costcenter === '') {
            $costcenter = $record->costcenter ?? '';
        }

        // Grant the refund as credit, or report it to the admins if credits are disabled (#2636).
        $credited = shopping_cart_credits::credit_or_report_refund(
            $userid,
            (float)$amount,
            $currency,
            $costcenter,
            event\refund_required::REASON_PARTIALREFUND,
            [
                'componentname' => $component,
                'area' => $area,
                'itemid' => $itemid,
                'identifier' => (int)($record->identifier ?? 0),
                'itemname' => $record->itemname ?? $description,
            ]
        );
        [$newcredit] = shopping_cart_credits::get_balance($userid, $costcenter);

        // Record the refund in the ledger with its own identifier so it can have its own receipt.
        // The purchase itself is left untouched (no cancellation, paymentstatus stays SUCCESS).
        $now = time();
        $ledgerrecord = new stdClass();
        $ledgerrecord->userid = $userid;
        $ledgerrecord->itemid = $itemid;
        $ledgerrecord->itemname = $description;
        $ledgerrecord->price = 0;
        $ledgerrecord->credits = $credited;
        $ledgerrecord->fee = 0;
        $ledgerrecord->currency = $currency;
        $ledgerrecord->componentname = $component;
        $ledgerrecord->area = $area;
        $ledgerrecord->identifier = shopping_cart_history::create_unique_cart_identifier($userid);
        $ledgerrecord->payment = LOCAL_SHOPPING_CART_PAYMENT_METHOD_PARTIAL_REFUND;
        $ledgerrecord->paymentstatus = LOCAL_SHOPPING_CART_PAYMENT_SUCCESS;
        $ledgerrecord->usermodified = $USER->id;
        $ledgerrecord->annotation = $description;
        $ledgerrecord->costcenter = $costcenter;
        $ledgerrecord->schistoryid = $record->id;
        $ledgerrecord->timecreated = $now;
        $ledgerrecord->timemodified = $now;

        self::add_record_to_ledger_table($ledgerrecord);

        return [
            'success' => 1,
            'error' => '',
            'credit' => $newcredit,
            'identifier' => $ledgerrecord->identifier,
        ];
    }

    /**
     * Sets credit to 0, because we get information about cash pay-back.
     *
     * @param int $userid
     * @param int $method
     * @param string $costcenter
     *
     * @return array
     */
    public static function credit_paid_back(
        int $userid,
        int $method = LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_CASH,
        string $costcenter = ''
    ): array {

        $context = context_system::instance();
        if (!has_capability('local/shopping_cart:cashier', $context)) {
            return [
                    'status' => 0,
                    'error' => get_string('nopermission', 'local_shopping_cart'),
            ];
        }

        if (!shopping_cart_credits::credit_paid_back($userid, $method, $costcenter)) {
            return [
                    'status' => 0,
                    'error' => 'couldntpayback',
            ];
        }

        return [
                'status' => 1,
                'error' => '',
        ];
    }

    /**
     * Check if we are allowed to cancel.
     * Can be when it's still within the defined cancelation periode, or the user has the right as cashier.
     *
     * @param int $historyid
     * @param int $itemid
     * @param string $area
     * @param int $userid
     * @param stdClass|null $historyitem the history record, if the caller already holds it
     * @return bool
     */
    public static function allowed_to_cancel(
        int $historyid,
        int $itemid,
        string $area,
        int $userid,
        ?stdClass $historyitem = null
    ): bool {

        /* Callers that render a whole list of history items already hold the record and would
        otherwise make us read the very same row again, once per item (GH-204). */
        $item = $historyitem;

        if (empty($item) && !$item = shopping_cart_history::return_item_from_history($historyid)) {
            return false;
        }

        // We can only cancel items that are successfully paid.
        if ($item->paymentstatus != LOCAL_SHOPPING_CART_PAYMENT_SUCCESS) {
            return false;
        }

        $cartstore = cartstore::instance($userid);
        if ($cartstore->is_rebooking()) {
            return false;
        }

        return self::allowed_to_cancel_for_item($item, $area);
    }

    /**
     * This function does not need the historyid but justs the component relevant settings.
     * @param stdClass $item
     * @param string $area
     * @return bool
     * @throws coding_exception
     * @throws dml_exception
     */
    public static function allowed_to_cancel_for_item(stdClass $item, string $area) {
        $context = context_system::instance();

        // Cashier can always cancel but if it's no cashier...
        if (!has_capability('local/shopping_cart:cashier', $context)) {
            // ...then we have to check, if the item itself allows cancellation.
            $providerclass = static::get_service_provider_classname($item->componentname);
            try {
                // For a history record we also hand over the user and the purchase identifier, so the
                // provider can check exactly this purchase (a user can buy the same item more than once).
                // Both are 0 when the item is not a history record. Providers that only take
                // ($area, $itemid) are not affected, PHP ignores the additional arguments.
                $itemallowedtocancel = component_class_callback($providerclass, 'allowed_to_cancel', [
                    $area,
                    $item->itemid,
                    (int)($item->userid ?? 0),
                    (int)($item->identifier ?? 0),
                ]);
            } catch (Exception $e) {
                $itemallowedtocancel = false;
            }

            if (!$itemallowedtocancel) {
                return false;
            }
        }

        $cancelationfee = get_config('local_shopping_cart', 'cancelationfee');

        // If the cancelationfee is < 0, or the time has expired, the user is not allowed to cancel.
        if (
            ($cancelationfee < 0) ||
            (!empty($item->canceluntil) &&
                ($item->canceluntil < time()))
        ) {
            // Cancelation after time has expired is only allowed for cashiers.
            if (!has_capability('local/shopping_cart:cashier', $context)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Helper function to add entries to local_shopping_cart_ledger table.
     * Do not update entries in the ledges. Only insert records.
     *
     * @param stdClass $record the record to add to the ledger table
     */
    public static function add_record_to_ledger_table(stdClass $record) {
        global $DB, $USER;
        $id = null;
        switch ($record->paymentstatus) {
            case LOCAL_SHOPPING_CART_PAYMENT_SUCCESS:
                // The seller of a sold item, so a marketplace can settle it (#2633, found in the sandbox test #2905).
                if (empty($record->accountid)) {
                    $record->accountid = seller_account::ledger_paymentaccountid($record);
                }
                // We add a check to make sure we prevent duplicates!
                // If itemid is 0, we cannot do this check, as we always want to write cash transfer, cash transaction, etc.
                if (
                    ($record->itemid === 0) || (!$DB->get_record('local_shopping_cart_ledger', [
                    'userid' => $record->userid, // Not nullable.
                    'itemid' => $record->itemid, // Not nullable.
                    'itemname' => $record->itemname ?? null,
                    'price' => $record->price ?? null,
                    'discount' => $record->discount ?? null,
                    'credits' => $record->credits ?? null,
                    'fee' => $record->fee ?? null,
                    'currency' => $record->currency ?? null,
                    'componentname' => $record->componentname ?? null,
                    'identifier' => $record->identifier ?? null,
                    'payment' => $record->payment ?? null,
                    'paymentstatus' => $record->paymentstatus, // Not nullable.
                    'accountid' => $record->accountid ?? null,
                    'usermodified' => $record->usermodified, // Not nullable.
                    'area' => $record->area ?? null,
                    'annotation' => $record->annotation ?? null,
                    'schistoryid' => $record->schistoryid ?? null,
                    'address_billing' => $record->address_billing ?? null,
                    'address_shipping' => $record->address_shipping ?? null,
                    ]))
                ) {
                    // We only insert if entry does not exist yet.

                    $record->timecreated = $record->timecreated ?? time();
                    $id = $DB->insert_record('local_shopping_cart_ledger', $record);
                    cache_helper::purge_by_event('setbackcachedcashreport');
                }
                break;
            case LOCAL_SHOPPING_CART_PAYMENT_CANCELED:
                $now = time();
                $record->price = null;
                $record->discount = null;
                $record->usermodified = $USER->id;
                $record->timecreated = $now;
                $record->timemodified = $now;
                $record->payment = LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS;
                $record->gateway = null;
                $record->orderid = null;
                $record->schistoryid = $record->schistoryid ?? null;
                $id = $DB->insert_record('local_shopping_cart_ledger', $record);
                cache_helper::purge_by_event('setbackcachedcashreport');
                break;
            // Aborted or pending payments will never be added to ledger.
            // We use the <gateway>_openorders tables to track open orders.
            case LOCAL_SHOPPING_CART_PAYMENT_ABORTED:
            case LOCAL_SHOPPING_CART_PAYMENT_PENDING:
            default:
                break;
        }
        // Trigger the checkout_completed event. Can be used by observers.
        if (!empty($id)) {
            $context = context_system::instance();

            // To send a good message, we need quite some information here.
            if (!empty($record->identifier)) {
                $cart = shopping_cart_history::return_data_via_identifier($record->identifier);
            } else {
                $cart = new stdClass();
            }

            $event = checkout_completed::create([
                    'context' => $context,
                    'userid' => $record->usermodified,
                    'relateduserid' => $record->userid,
                    'other' => [
                            'identifier' => $record->identifier ?? null,
                            'price' => $record->price ?? 0,
                            'cart' => json_encode($cart),
                            'orderid' => $record->orderid ?? 0,
                            'itemid' => $record->itemid ?? 0,
                            'componentname' => $record->componentname ?? null,
                            'area' => $record->area ?? null,
                            // Payment account (seller) of the purchase, for observers such as a marketplace.
                            'accountid' => isset($record->accountid) ? (int)$record->accountid : null,
                            // Ledger row just written, so observers can read the sold item (marketplace settlements).
                            'ledgerid' => (int)$id,
                    ],
            ]);
            $event->trigger();
        }
    }

    /**
     * Calculates the total price of all items
     *
     * @param array $items list of shopping cart items
     * @param bool $calculatenetprice true to calculate net price, false to calculate gross price
     * @return float the total price (net or gross) of all items rounded to two decimal places
     */
    public static function calculate_total_price(array $items, bool $calculatenetprice = false): float {

        $price = round(array_reduce($items, function ($sum, $item) use ($calculatenetprice) {
            if ($calculatenetprice) {
                // Calculate net price.
                if (key_exists('price_net', $item)) {
                    $sum += $item['price_net'];
                } else {
                    $sum += $item['price']; // This is the net price.
                }
            } else {
                // Calculate gross price.
                if (key_exists('price_gross', $item)) {
                    $sum += $item['price_gross'];
                } else {
                    $sum += $item['price']; // This is the gross price.
                }
            }
            return $sum;
        }, 0.0), 2);

        return $price >= 0 ? $price : 0;
    }

    /**
     * Get consumed quota of item via callback.
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @param int $historyid
     * @param float $price
     *
     * @return array
     */
    public static function get_quota_consumed(
        string $component,
        string $area,
        int $itemid,
        int $userid,
        int $historyid,
        float $price = 0
    ): array {

        $item = shopping_cart_history::return_item_from_history($historyid);

        self::add_quota_consumed_to_item($item, $userid);
        $quota = $item->quotaconsumed ?? -1;

        // Now get the historyitem in order to check the initial price and calculate the rest.
        if ($quota >= 0 && $item) {
            $initialprice = (float)$item->price;
            $price = empty($price) ? $initialprice : $price;
            $deducedvalue = $initialprice * $quota;
            $remainingvalue = $price - $deducedvalue;
            $currency = $item->currency;
            $cancelationfee = get_config('local_shopping_cart', 'cancelationfee');
            $success = $cancelationfee < 0 ? 0 : 1; // Cancelation not allowed.
        }

        return [
            'success' => $success ?? 0,
            'quota' => $quota ?? 0,
            'remainingvalue' => $remainingvalue ?? 0,
            'deducedvalue' => $deducedvalue ?? 0,
            'initialprice' => $initialprice ?? 0,
            'currency' => $currency ?? '',
            'cancelationfee' => $cancelationfee ?? 0,
        ];
    }

    /**
     * Function to lazyload userlist for autocomplete.
     *
     * @param string $query
     * @return array
     */
    public static function load_users(string $query): array {
        global $DB;
        $params = [];
        $values = explode(' ', $query);
        $fullsql = $DB->sql_concat(
            '\' \'',
            'u.id',
            '\' \'',
            'u.firstname',
            '\' \'',
            'u.lastname',
            '\' \'',
            'u.email',
            '\' \''
        );
        // We do not load any deleted, suspended or unconfirmed users.
        $sql = "SELECT * FROM (
                    SELECT u.id, u.firstname, u.lastname, u.email, $fullsql AS fulltextstring
                      FROM {user} u
                     WHERE u.deleted = 0
                       AND u.suspended = 0
                       AND u.confirmed = 1
                ) AS fulltexttable";

        if (!empty($query)) {
            // We search for every word extra to get better results.
            $firstrun = true;
            $counter = 1;
            foreach ($values as $value) {
                $sql .= $firstrun ? ' WHERE ' : ' AND ';
                $sql .= " " . $DB->sql_like('fulltextstring', ':param' . $counter, false) . " ";
                // If it's numeric, we search for the full number - so we need to add blanks.
                $params['param' . $counter] = is_numeric($value) ? "% $value %" : "%$value%";
                $firstrun = false;
                $counter++;
            }
        }

        // We don't return more than 100 records, so we don't need to fetch more from db.
        $sql .= " limit 102";
        $rs = $DB->get_recordset_sql($sql, $params);
        $count = 0;
        $list = [];

        foreach ($rs as $record) {
            $user = (object)[
                'id' => $record->id,
                'firstname' => $record->firstname,
                'lastname' => $record->lastname,
                'email' => $record->email,
            ];

            $count++;
            $list[$record->id] = $user;
        }

        $rs->close();

        return [
            'warnings' => count($list) > 100 ? get_string('toomanyuserstoshow', 'core', '> 100') : '',
            'list' => count($list) > 100 ? [] : $list,
        ];
    }

    /**
     * Check for ongoing payment.
     *
     * Asks every enabled gateway that supports it whether a pending payment of this user has been
     * completed meanwhile and finishes it. Does nothing when checkongoingpayments is switched off.
     *
     * @param int $userid
     * @return void
     */
    public static function check_for_ongoing_payment(int $userid) {

        global $DB, $CFG;

        /* Gateways that support it are asked whether a pending payment of this user has been
        completed meanwhile, which means a request to the payment provider per visit of the
        checkout page. Sites that want to spare their payment provider can switch this off; pending
        payments are then only completed through the return url and the purchase notification.
        The check is on by default, also on sites where the setting has never been saved. */
        $checkongoingpayments = get_config('local_shopping_cart', 'checkongoingpayments');
        if ($checkongoingpayments !== false && empty($checkongoingpayments)) {
            return;
        }

        $now = time();

        $params['paymentstatus'] = LOCAL_SHOPPING_CART_PAYMENT_PENDING;
        $params['userid'] = $userid;

        $dbman = $DB->get_manager();

        // We need the accounts to run through all the gateways.
        $accounts = \core_payment\helper::get_payment_accounts_to_manage(context_system::instance());
        foreach ($accounts as $account) {
            // Note: We currently never use this.
            $canmanage = has_capability('moodle/payment:manageaccounts', $account->get_context());

            foreach ($account->get_gateways() as $gateway) {
                if (empty($gateway->get('enabled'))) {
                    continue;
                }

                $name = $gateway->get('gateway');

                // First we check if there is an openorders table. If not, we have no business here.
                $table = "paygw_" . $name . "_openorders";
                if (!$dbman->table_exists($table)) {
                    continue;
                }

                $uniqueid = $DB->sql_concat("COALESCE(oo.tid, '')", "'-'", "sch.identifier");

                $sql = "SELECT DISTINCT $uniqueid as id, sch.identifier, sch.userid, oo.timecreated, COALESCE(oo.tid, '') as tid
                        FROM {local_shopping_cart_history} sch
                        JOIN {" . $table . "} oo
                        ON oo.itemid = sch.identifier AND oo.userid=sch.userid
                        WHERE sch.paymentstatus IN (0,1)
                        AND sch.userid=:userid
                        AND oo.status = 0
                        GROUP BY sch.identifier, sch.userid, oo.timecreated, tid";

                // Filtern records.
                // Only payments started within the last 24 hours are completed automatically,
                // older ones are left to the payment provider's own notification.
                $now = time();
                $past = strtotime('-24 hours', $now);

                $records = $DB->get_records_sql($sql, $params);

                // If we don't have any entries, we just continue.
                if (count($records) == 0) {
                    continue;
                }

                $transactioncompletestring = 'paygw_' . $name . '\external\transaction_complete';
                if (class_exists($transactioncompletestring)) {
                    // Now, we run through all pending payments we found above.
                    foreach ($records as $record) {
                        if ($record->timecreated <= $past) {
                            continue;
                        }

                        try {
                            $transactioncomplete = new $transactioncompletestring();
                            if ($transactioncomplete instanceof interface_transaction_complete) {
                                $response = $transactioncomplete::execute(
                                    'local_shopping_cart',
                                    '',
                                    $record->identifier,
                                    $record->tid,
                                    '',
                                    '',
                                    true,
                                    '',
                                    $userid,
                                );
                            } else {
                                throw new moodle_exception(
                                    'ERROR: transaction_complete does not implement transaction_complete interface!'
                                );
                            }
                        } catch (\Throwable $e) {
                            if ($CFG->debug > 0) {
                                echo "ERROR: " . $e;
                            }
                        }

                        // Whenever we find a pending payment and we could complete it, we redirect to the success url.
                        if (isset($response['success']) && $response['success']) {
                            // At this point, we need to do one more check.
                            // If, for some reason, the payment was successful...
                            // ...  but the shopping car history is not updated, we might run in a loop.

                            if (
                                $paymentid = $DB->get_field('payments', 'id', [
                                'component' => 'local_shopping_cart',
                                'itemid' => $record->identifier,
                                'userid' => $record->userid,
                                'gateway' => $name,
                                ])
                            ) {
                                service_provider::deliver_order('', $record->identifier, $paymentid, $record->userid);
                            }

                            if (!empty($response['url'])) {
                                redirect($response['url']);
                            }
                        }
                    }
                }
            }
        }

        /*
            - run through installed gateways
            - check if _openorders table exists for any of them.
            - check if any identfier record is present and return the tid
            - contact the paymentprovider to check status of the current tid.
            - Depending on the returned status, => complete payment.
        */
    }

    /**
     * Returns the list of currencies that the payment subsystem supports and therefore we can work with.
     *
     * @return array[currencycode => currencyname]
     */
    public static function get_possible_currencies(): array {
        // Fix bug with Moodle versions older than 3.11.
        $currencies = [];
        if (class_exists('core_payment\helper')) {
            $codes = \core_payment\helper::get_supported_currencies();

            foreach ($codes as $c) {
                $currencies[$c] = new lang_string($c, 'core_currencies');
            }

            uasort($currencies, function ($a, $b) {
                return strcmp($a, $b);
            });
        } else {
            $currencies['EUR'] = 'Euro';
            $currencies['USD'] = 'US Dollar';
        }

        return $currencies;
    }

    /**
     * Helper function to convert a price value to a float.
     * Accepts raw numbers as well as strings that were already localized
     * with format_float (e.g. "42,50" in languages using a decimal comma),
     * so that convert_prices_to_number_format stays idempotent.
     *
     * @param mixed $value raw or localized price value.
     * @return float
     */
    public static function price_to_float($value): float {
        if (is_string($value)) {
            return (float) unformat_float($value);
        }
        return (float) $value;
    }

    /**
     * Helper function to convert all prices in provided array
     * into strings with 2 fixed decimals.
     *
     * @param array $data reference to the data array.
     */
    public static function convert_prices_to_number_format(array &$data) {
        // Render all prices to 2 fixed decimals.
        if (!empty($data['price'])) {
            $data['price'] = format_float(round(self::price_to_float($data['price']), 2), 2);
        }
        if (!empty($data['initialtotal'])) {
            $data['initialtotal'] = format_float(round(self::price_to_float($data['initialtotal']), 2), 2);
        }
        if (!empty($data['initialtotal_net'])) {
            $data['initialtotal_net'] = format_float(round(self::price_to_float($data['initialtotal_net']), 2), 2);
        }
        if (!empty($data['discount'])) {
            $data['discount'] = format_float(round(self::price_to_float($data['discount']), 2), 2);
        }
        if (!empty($data['deductible'])) {
            $data['deductible'] = format_float(round(self::price_to_float($data['deductible']), 2), 2);
        }
        if (!empty($data['credit'])) {
            $data['credit'] = format_float(round(self::price_to_float($data['credit']), 2), 2);
        }
        if (!empty($data['remainingcredit'])) {
            $data['remainingcredit'] = format_float(round(self::price_to_float($data['remainingcredit']), 2), 2);
        }
        if (!empty($data['price_net'])) {
            $data['price_net'] = format_float(round(self::price_to_float($data['price_net']), 2), 2);
        }
        if (!empty($data['price_gross'])) {
            $data['price_gross'] = format_float(round(self::price_to_float($data['price_gross']), 2), 2);
        }
        // Also convert prices for each item.
        if (!empty($data['items'])) {
            foreach ($data['items'] as &$item) {
                $item['price'] = format_float(round(self::price_to_float($item['price']), 2), 2);
                if (!empty($item['price_net'])) {
                    $item['price_net'] = format_float(round(self::price_to_float($item['price_net']), 2), 2);
                }
                if (!empty($item['price_gross'])) {
                    $item['price_gross'] = format_float(round(self::price_to_float($item['price_gross']), 2), 2);
                }
            }
            $data['items'] = array_values($data['items']);
        }
        // Also convert prices for each history item.
        if (!empty($data['historyitems'])) {
            foreach ($data['historyitems'] as &$hitem) {
                $hitem['price'] = format_float(round(self::price_to_float($hitem['price']), 2), 2);
                if (!empty($hitem['price_net'])) {
                    $hitem['price_net'] = format_float(round(self::price_to_float($hitem['price_net']), 2), 2);
                }
                if (!empty($hitem['price_gross'])) {
                    $hitem['price_gross'] = format_float(round(self::price_to_float($hitem['price_gross']), 2), 2);
                }
            }
            $data['historyitems'] = array_values($data['historyitems']);
        }
    }

    /**
     * Receive quota consumed via callback to component.
     *
     * @param stdClass $item
     * @param int $userid
     * @return [type]
     */
    public static function add_quota_consumed_to_item(stdClass &$item, int $userid) {

        global $DB;

        if (empty($item->componentname) || empty($item->area)) {
            return;
        }

        // If we have set a fixed percentage in settings, we use this one!
        if (
            get_config('local_shopping_cart', 'calculateconsumationfixedpercentage') > 0
        ) {
            // We also check if the setting to only apply fixed percentage within service period is turned on.
            if (get_config('local_shopping_cart', 'fixedpercentageafterserviceperiodstart')) {
                if (empty($item->serviceperiodstart)) {
                    $serviceperiodstart = $DB->get_field(
                        'local_shopping_cart_history',
                        'serviceperiodstart',
                        [
                            'componentname' => $item->componentname,
                            'itemid' => $item->itemid,
                            'userid' => $item->userid,
                            'identifier' => $item->identifier,
                        ]
                    );
                    $item->serviceperiodstart = $serviceperiodstart ?? 0;
                }
                if (time() >= $item->serviceperiodstart) {
                    $item->quotaconsumed = (float) 0.01 * get_config('local_shopping_cart', 'calculateconsumationfixedpercentage');
                    return;
                } else {
                    $item->quotaconsumed = 0.0;
                    return;
                }
            } else {
                $item->quotaconsumed = (float) 0.01 * get_config('local_shopping_cart', 'calculateconsumationfixedpercentage');
                return;
            }
        } else if (get_config('local_shopping_cart', 'calculateconsumation')) {
            // Fetch consumed quota.
            $providerclass = self::get_service_provider_classname($item->componentname);
            $item->quotaconsumed = component_class_callback(
                $providerclass,
                'quota_consumed',
                [
                            'area' => $item->area,
                            'itemid' => $item->itemid,
                            'userid' => $userid,
                ]
            );
        } else {
            $item->quotaconsumed = 0.0;
            return;
        }
    }

    /**
     * The last second of the minute the timestamp lies in.
     *
     * The period of the daily sums is chosen with minute precision; its end is meant inclusive,
     * so a period ending at 23:59 covers the whole day.
     *
     * @param int $timestamp
     * @return int
     */
    public static function end_of_minute(int $timestamp): int {
        return $timestamp - ($timestamp % 60) + 59;
    }

    /**
     * Formats the period of the daily sums for display.
     *
     * A period that covers exactly one day (00:00 - 23:59) is shown as the date only, as before;
     * any other period as "from - to" with the time of day. The timezone of the server is used.
     *
     * @param int $from start of the period (timestamp)
     * @param int $to end of the period (timestamp, minute inclusive)
     * @return string
     */
    public static function format_daily_sums_period(int $from, int $to): string {
        switch (current_language()) {
            case 'de':
                $dateformat = '%d.%m.%Y';
                $datetimeformat = '%d.%m.%Y %H:%M';
                break;
            default:
                $dateformat = '%b %d, %Y';
                $datetimeformat = '%b %d, %Y %H:%M';
                break;
        }

        $timezone = core_date::get_server_timezone();
        if (self::daily_sums_period_is_whole_day($from, $to)) {
            return userdate($from, $dateformat, $timezone);
        }
        return userdate($from, $datetimeformat, $timezone) . ' - ' . userdate($to, $datetimeformat, $timezone);
    }

    /**
     * Whether the period of the daily sums covers exactly one day (00:00 - 23:59, timezone of the server).
     *
     * @param int $from start of the period (timestamp)
     * @param int $to end of the period (timestamp, minute inclusive)
     * @return bool
     */
    public static function daily_sums_period_is_whole_day(int $from, int $to): bool {
        $timezone = core_date::get_server_timezone();
        $fromdate = usergetdate($from, $timezone);
        $todate = usergetdate($to, $timezone);
        $sameday = $fromdate['year'] == $todate['year']
            && $fromdate['mon'] == $todate['mon']
            && $fromdate['mday'] == $todate['mday'];
        return $sameday
            && $fromdate['hours'] == 0 && $fromdate['minutes'] == 0
            && $todate['hours'] == 23 && $todate['minutes'] == 59;
    }

    /**
     * Helper function to create daily sums for a period.
     *
     * @param int $from start of the period (timestamp)
     * @param int $to end of the period (timestamp, the selected minute is included)
     * @param string $selectorformoutput the HTML of the period selector form
     * @param bool $fromform submitted by form
     * @return array array containing the data needed to render daily sums
     */
    public static function get_daily_sums_data(int $from, int $to, string $selectorformoutput = '', bool $fromform = false): array {
        global $DB, $USER;

        // Get the current date and the period of the daily sums.
        $now = time();
        $to = self::end_of_minute($to);
        switch (current_language()) {
            case 'de':
                $currentdate = date('d.m.Y', $now);
                break;
            default:
                $currentdate = date('M d, Y', $now);
                break;
        }
        $dailysumsdate = self::format_daily_sums_period($from, $to);

        $dailysumsdata['date'] = $dailysumsdate; // Date or period.
        // The PDF heading notes that the selected end minute is included up to its 59th
        // second (end_of_minute()): "up to and including 23:59:59" for a whole day.
        $dailysumsdata['periodhint'] = self::daily_sums_period_is_whole_day($from, $to)
            ? get_string('dailysums:wholedayhint', 'local_shopping_cart')
            : get_string('dailysums:periodhint', 'local_shopping_cart');
        $dailysumsdata['printdate'] = $currentdate; // Actual date of today, might be needed in PDF.
        $dailysumsdata['currency'] = get_config('local_shopping_cart', 'globalcurrency') ?? 'EUR';
        $dailysumsdata['title'] = get_string('titledailysums', 'local_shopping_cart');

        // SQL to get daily sums.
        $dailysumssql = "SELECT payment, sum(price) dailysum, sum(credits) dailycredits
            FROM {local_shopping_cart_ledger}
            WHERE timecreated BETWEEN :startofday AND :endofday
            AND paymentstatus = :paymentsuccess
            GROUP BY payment";

        // SQL params.
        $dailysumsparams = [
            'startofday' => $from,
            'endofday' => $to,
            'paymentsuccess' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
        ];

        $dailysumsfromdb = $DB->get_records_sql($dailysumssql, $dailysumsparams);
        // We also calculate the total daily sum.
        $total = 0.0;
        // Additionallly, we keep track of cash.
        $totalcash = 0.0;

        foreach ($dailysumsfromdb as $dailysumrecord) {
            $add = true;
            $dailysumrecord->dailysumformatted = format_float((float)$dailysumrecord->dailysum, 2);
            switch ($dailysumrecord->payment) {
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_ONLINE:
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodonline', 'local_shopping_cart');
                    $dailysumsdata['online'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER:
                    $total += (float)$dailysumrecord->dailysum;
                    // Do not increment totalcash here, as we cannot be sure at this point that it's really cash.
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcashier', 'local_shopping_cart');
                    $dailysumsdata['cashier'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_CASH:
                    // Will be a negative number, so we can still use "+=".
                    $total += (float)$dailysumrecord->dailysum;
                    $totalcash += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcreditspaidbackcash', 'local_shopping_cart');
                    $dailysumsdata['creditspaidbackcash'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_TRANSFER:
                    // Will be a negative number, so we can still use "+=".
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcreditspaidbacktransfer', 'local_shopping_cart');
                    $dailysumsdata['creditspaidbacktransfer'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_PARTIAL_REFUND:
                    // A partial refund carries its amount in the credits column, not in price, so
                    // the summed price is always 0 here and has to be replaced. It gives money
                    // back, so it lowers the day's total - like the paid-back methods above, it
                    // contributes a negative number. It is credit, not cash, so totalcash stays.
                    $dailysumrecord->dailysum = -1 * (float)$dailysumrecord->dailycredits;
                    $dailysumrecord->dailysumformatted = format_float((float)$dailysumrecord->dailysum, 2);
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodpartialrefund', 'local_shopping_cart');
                    $dailysumsdata['partialrefund'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_GATEWAY_REFUND:
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_REFUNDED_EXTERNALLY:
                    // Paid back (#2637): the price is negative, so it lowers the day's total; not cash of the cashier.
                    $total += (float)$dailysumrecord->dailysum;
                    $key = $dailysumrecord->payment == LOCAL_SHOPPING_CART_PAYMENT_METHOD_GATEWAY_REFUND
                        ? 'gatewayrefund' : 'refundedexternally';
                    $dailysumrecord->paymentmethod = get_string('paymentmethod' . $key, 'local_shopping_cart');
                    $dailysumsdata[$key] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_SUBSCRIPTION_RENEWAL:
                    // Collected online by the provider: it raises the day's total but is not cash.
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodsubscriptionrenewal', 'local_shopping_cart');
                    $dailysumsdata['subscriptionrenewal'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH:
                    $total += (float)$dailysumrecord->dailysum;
                    $totalcash += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:cash', 'local_shopping_cart');
                    $dailysumsdata['cash'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CREDITCARD:
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:creditcard', 'local_shopping_cart');
                    $dailysumsdata['creditcard'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_DEBITCARD:
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:debitcard', 'local_shopping_cart');
                    $dailysumsdata['debitcard'] = $dailysumrecord->dailysumformatted;
                    break;
                case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_MANUAL:
                    $total += (float)$dailysumrecord->dailysum;
                    $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:manual', 'local_shopping_cart');
                    $dailysumsdata['manual'] = $dailysumrecord->dailysumformatted;
                    break;
                default:
                    $add = false;
                    break;
            }
            if ($add) {
                $dailysumsdata['dailysums'][] = (array)$dailysumrecord;
            }
            $dailysumsdata['totalsum'] = format_float((float)$total, 2);
            $dailysumsdata['totalcash'] = format_float((float)$totalcash, 2);
        }

        if (get_config('local_shopping_cart', 'showdailysumscurrentcashier')) {
            // Now get data for current cashier.
            // SQL to get daily sums.
            $dailysumssqlcurrent = "SELECT payment, sum(price) dailysum, sum(credits) dailycredits
                FROM {local_shopping_cart_ledger}
                WHERE timecreated BETWEEN :startofday AND :endofday
                AND paymentstatus = :paymentsuccess
                AND usermodified = :userid
                GROUP BY payment";

            // SQL params.
            $dailysumsparamscurrent = [
                'startofday' => $from,
                'endofday' => $to,
                'paymentsuccess' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
                'userid' => $USER->id,
            ];

            $dailysumsfromdbcurrentcashier = $DB->get_records_sql($dailysumssqlcurrent, $dailysumsparamscurrent);
            foreach ($dailysumsfromdbcurrentcashier as $dailysumrecord) {
                $add = true;
                $dailysumrecord->dailysumformatted = format_float((float)$dailysumrecord->dailysum, 2);
                switch ($dailysumrecord->payment) {
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_ONLINE:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodonline', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:online'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcashier', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:cashier'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_CASH:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcreditspaidbackcash', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:creditspaidbackcash'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_TRANSFER:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcreditspaidbacktransfer', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:creditspaidbacktransfer'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_PARTIAL_REFUND:
                        // See the comment on the same case above: the amount lives in credits.
                        $dailysumrecord->dailysum = -1 * (float)$dailysumrecord->dailycredits;
                        $dailysumrecord->dailysumformatted = format_float((float)$dailysumrecord->dailysum, 2);
                        $dailysumrecord->paymentmethod = get_string('paymentmethodpartialrefund', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:partialrefund'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_GATEWAY_REFUND:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodgatewayrefund', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:gatewayrefund'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_REFUNDED_EXTERNALLY:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodrefundedexternally', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:refundedexternally'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_SUBSCRIPTION_RENEWAL:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodsubscriptionrenewal', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:subscriptionrenewal'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:cash', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:cash'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CREDITCARD:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:creditcard', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:creditcard'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_DEBITCARD:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:debitcard', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:debitcard'] = $dailysumrecord->dailysumformatted;
                        break;
                    case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_MANUAL:
                        $dailysumrecord->paymentmethod = get_string('paymentmethodcashier:manual', 'local_shopping_cart');
                        $dailysumsdata['currentcashier:manual'] = $dailysumrecord->dailysumformatted;
                        break;
                    default:
                        $add = false;
                        break;
                }
                if ($add) {
                    $dailysumsdata['dailysumscurrentcashier'][] = (array)$dailysumrecord;
                }
            }

            if (!empty($dailysumsdata['dailysumscurrentcashier'])) {
                $dailysumsdata['dailysumscurrentcashier:exist'] = true;
            }

            $dailysumsdata['currentcashier:fullname'] = "$USER->firstname $USER->lastname";
        }

        if (!empty($dailysumsdata['dailysums'])) {
            $dailysumsdata['dailysums:exist'] = true;
        }

        if (!empty($selectorformoutput)) {
            $dailysumsdata['selectorform'] = $selectorformoutput;
        }

        // Add download URL.
        $dailysumsdata['dailysumspdfurl'] = new moodle_url(
            '/local/shopping_cart/daily_sums_pdf.php',
            ['from' => $from, 'to' => $to]
        );
        if ($fromform) {
            $dailysumsdata['open'] = true;
        }

        return $dailysumsdata;
    }

    /**
     * Is rebooking credit.
     *
     * @param string $component
     * @param string $area
     * @return bool
     */
    public static function is_rebookingcredit(string $component, string $area): bool {

        if (
            ($component === 'local_shopping_cart')
            && ($area === 'rebookingcredit')
        ) {
            return true;
        }

        return false;
    }
}
