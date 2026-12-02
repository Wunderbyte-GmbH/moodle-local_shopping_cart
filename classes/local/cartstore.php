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
 * The cartstore class handles the in and out of the cache.
 *
 * @package local_shopping_cart
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart\local;

use coding_exception;
use local_shopping_cart\form\dynamicvatnrchecker;
use local_shopping_cart\local\checkout_process\items_helper\address_operations;
use local_shopping_cart\local\checkout_process\items_helper\vatnumberhelper;
use local_shopping_cart\local\entities\cartitem;
use local_shopping_cart\local\pricemodifier\modifier_info;
use local_shopping_cart\output\shoppingcart_history_list;
use local_shopping_cart\local\pricemodifier\modifiers\installments;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\shopping_cart_history;
use moodle_exception;
use context_system;
use local_shopping_cart\addresses;
use local_shopping_cart\local\pricemodifier\modifiers\checkout;
use local_shopping_cart\shopping_cart_credits;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Class cartstore
 *
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cartstore {
    /** @var array */
    protected static $instance = [];

    /** @var int */
    protected $userid = 0;

    /** @var mixed */
    private $cachedata = null;

    /**
     * Cartstore constructor.
     * @param int $userid
     * @return void
     */
    private function __construct(int $userid) {
        $this->userid = $userid;
    }

    /**
     * Singleton provider.
     * @param int $userid
     * @return cartstore
     */
    public static function instance(int $userid) {
        if (empty(self::$instance[$userid])) {
            self::$instance[$userid] = new cartstore($userid);
        }
        return self::$instance[$userid];
    }

    /**
     * Adds an item to the shopping cart cache store.
     * @param cartitem $item
     * @return array
     * @throws coding_exception
     */
    public function add_item(cartitem $item) {

        $data = $this->get_cache();
        $expirationtime = shopping_cart::get_expirationtime();
        $expirationtime = $this->set_expiration($expirationtime);

        $itemdata = $item->as_array();
        $itemdata['expirationtime'] = $expirationtime;
        $itemdata['userid'] = $this->userid;

        $cacheitemkey = $item->itemkey();
        $data['items'][$cacheitemkey] = $itemdata;
        $data['expirationtime'] = $expirationtime;

        // Use ot item ot default costcenter.
        if (empty($data['costcenter'])) {
            $defaultcostcenter = get_config('local_shopping_cart', 'defaultcostcenterforcredits');
            $data['costcenter'] = !empty($item->costcenter) ? $item->costcenter : ($defaultcostcenter ?? '');
        }
        // When we add the first item, we need to reset credit...
        // ... because we can only use the one from the correct cost center.
        [$credit, $currency] = shopping_cart_credits::get_balance($this->userid, $data['costcenter']);
        if (shopping_cart_credits::credits_disabled()) {
            // Old balances are not shown in the cart while credits are disabled (#2636).
            $credit = 0;
        }
        $data['credit'] = $credit;
        $data['remainingcredit'] = $credit;
        $data['currency'] = $currency;

        $this->set_cache($data);

        return $itemdata;
    }

    /**
     * Delete items.
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @return void
     * @throws coding_exception
     */
    public function delete_item(
        string $component,
        string $area,
        int $itemid
    ) {

        $data = $this->get_cache();

        if ($data) {
            $cacheitemkey = $component . '-' . $area . '-' . $itemid;
            if (isset($data['items'][$cacheitemkey])) {
                unset($data['items'][$cacheitemkey]);
                unset($data['newdownpayments'][$component][$area][$itemid]);
                unset($data['openinstallments']);

                if (empty($data['items'])) {
                    $data['expirationtime'] = 0;
                    unset($data['paymentaccountid']);
                    unset($data['costcenter']);
                    $this->delete_saved_items_from_db();
                }
                $this->set_cache($data);
            }
        }
    }

    /**
     *
     * Add discount to item.
     * - First we check if the item is here.
     * - Now we add the discount to the cart.
     * - For any fail, we return success 0.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param float $percent
     * @param float $absolute
     * @param float $downpayment
     * @param string $couponcode
     * @return array
     */
    public function add_discount_to_item(
        string $component,
        string $area,
        int $itemid,
        float $percent,
        float $absolute,
        float $downpayment = -1,
        string $couponcode = ''
    ): array {

        $context = context_system::instance();
        if (!has_capability('local/shopping_cart:cashier', $context)) {
            throw new moodle_exception('norighttoaccess', 'local_shopping_cart');
        }

        if (!empty($couponcode)) {
            // We store that we have already applied the coupon code in this cartstore.
            $data = $this->get_cache();

            // If a coupon code is already applied, we do not allow to apply another one.
            if (!empty($data['coupon']) && $data['coupon'] !== $couponcode) {
                return ['success' => 0];
            }
            if (empty($data['coupon'])) {
                $data['coupon'] = $couponcode;
                $this->set_cache($data);
            }
        }

        $item = $this->get_item($component, $area, $itemid);

        // Item has to be there.
        if (empty($item)) {
            throw new moodle_exception('itemnotfound', 'local_shopping_cart');
        }

        // The undiscounted price of the item is price + discount.
        $initialdiscount = $item['discount'] ?? 0;

        // If setting to round discounts is turned on, we round to full int.
        $discountprecision = get_config('local_shopping_cart', 'rounddiscounts') ? 0 : 2;
        $initialdiscount = round($initialdiscount, $discountprecision);

        $initialprice = $item['price'] + $initialdiscount;

        if (!empty($percent)) {
            // Validation of percent value.
            if ($percent < 0 || $percent > 100) {
                throw new moodle_exception('percentvalueinvalid', 'local_shopping_cart');
            }
            $item['discount'] = $initialprice / 100 * $percent;

            // If setting to round discounts is turned on, we round to full int.
            $item['discount'] = round(
                $item['discount'],
                $discountprecision
            );
            // We keep the raw value provided by the user for each percentage type.
            // We reuse it when setting the data for the add_discount form.
            $item['discountpercentage'] = $percent;
            $item['discountabsolute'] = 0;

            $item['price'] =
                    $initialprice - $item['discount'];
        } else if (!empty($absolute)) {
            // Validation of absolute value.
            if ($absolute > $initialprice) {
                throw new moodle_exception('absolutevalueinvalid', 'local_shopping_cart');
            }
            $item['discount'] = $absolute;
            // If setting to round discounts is turned on, we round to full int.
            $item['discount'] = round(
                $item['discount'],
                $discountprecision
            );
            // We keep the raw value provided by the user for each percentage type.
            // We reuse it when setting the data for the add_discount form.
            $item['discountpercentage'] = 0;
            $item['discountabsolute'] = $absolute;

            $item['price'] =
                    $initialprice - $item['discount'];
        } else {
            // If both are empty, we unset discount.
            $item['price'] = $initialprice;
            unset($item['discount']);
        }
        if ($downpayment >= 0) {
            installments::set_downpayment_for_user_and_option(
                $this->userid,
                $component,
                $area,
                $itemid,
                $downpayment
            );
        }

        $this->save_item($item);

        return ['success' => 1];
    }

    /**
     * Returns one specific item.
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @return array
     * @throws coding_exception
     */
    public function get_item(
        string $component,
        string $area,
        int $itemid
    ) {

        $data = $this->get_cache();

        if ($data) {
            $cacheitemkey = $component . '-' . $area . '-' . $itemid;
            if (isset($data['items'][$cacheitemkey])) {
                return $data['items'][$cacheitemkey];
            }
        }
        return [];
    }

    /**
     * This changes the number of items we have of a specific item.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $numberofitems
     *
     * @return array
     *
     */
    public function multiply_item(
        string $component,
        string $area,
        int $itemid,
        int $numberofitems
    ) {
        $item = $this->get_item($component, $area, $itemid);

        $nritems = $item['nritems'];
        $price = $item['price'];
        $singleitemprice = $price / $nritems;

        $item['nritems'] = $numberofitems;
        $item['price'] = $singleitemprice * $numberofitems;

        $this->save_item($item);

        return ['success' => 1];
    }

    /**
     * Returns the current number of items.
     * If item is not found, returns 0.
     * If nritems key not set, it returns 1.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     *
     * @return [type]
     *
     */
    public function get_number_of_items_for_item(
        string $component,
        string $area,
        int $itemid
    ) {
        $item = $this->get_item($component, $area, $itemid);
        if (empty($item)) {
            return 0;
        }
        return $item['nritems'] ?? 1;
    }

    /**
     * This increases the number of items we have of a specific item.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     *
     * @return array
     *
     */
    public function decrease_number_of_item(
        string $component,
        string $area,
        int $itemid
    ) {
        $item = $this->get_item($component, $area, $itemid);
        $nritems = $item['nritems'] - 1;

        if (empty($nritems)) {
            $this->delete_item($component, $area, $itemid);
        }

        return $this->multiply_item($component, $area, $itemid, $nritems);
    }

    /**
     * This increases the number of items we have of a specific item.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     *
     * @return array
     *
     */
    public function increase_number_of_item(
        string $component,
        string $area,
        int $itemid
    ) {
        $item = $this->get_item($component, $area, $itemid);
        $nritems = $item['nritems'] + 1;

        return $this->multiply_item($component, $area, $itemid, $nritems);
    }

    /**
     * Returns all items.
     * @return array
     * @throws coding_exception
     */
    public function get_all_items() {

        $data = $this->get_cache();

        if ($data) {
            if (isset($data['items'])) {
                return $data['items'];
            }
        }
        return [];
    }

    /**
     * Saves one specific item (not add!).
     * @param array $item
     * @return bool
     * @throws coding_exception
     */
    public function save_item(
        array $item
    ) {

        $data = $this->get_cache();

        if ($data) {
            $cacheitemkey = $item['componentname'] . '-' . $item['area'] . '-' . $item['itemid'];
            if (isset($data['items'][$cacheitemkey])) {
                $data['items'][$cacheitemkey] = $item;
                $this->set_cache($data);
                return true;
            }
        }
        return false;
    }

    /**
     * This function saves items in DB.
     *
     * @return [type]
     *
     */
    public function save_cart_to_db() {

        global $DB, $USER;

        $data = $this->get_cache();

        reservations::save_reservation($data);
    }

    /**
     * Is called when cart is empty to make sure that there is no saved item either.
     *
     * @param int $identifier
     * @return bool
     *
     */
    public function delete_saved_items_from_db($identifier = null) {

        return reservations::delete_reservation($this->userid, $identifier);
    }

    /**
     * This function saves items in DB.
     *
     * @param int $identifier
     *
     * @return bool
     *
     */
    public function restore_cart_from_db($identifier = null) {
        global $DB, $USER;

        $now = time();

        $data = reservations::get_json_from_db($this->userid, $identifier);

        if (empty($data) && $identifier === null) {
            // A checkout that is still running stores its cart under its own identifier.
            $data = reservations::get_open_reservation($this->userid);
        }

        if (!empty($data)) {
            $data['nowdate'] = $now;
            unset($data['identifier']);
            $this->set_cache($data);
            return true;
        } else {
            return false;
        }
    }

    /**
     * Delete items.
     * @return void
     * @throws coding_exception
     */
    public function delete_all_items() {

        // We check if we were already on checkout page.
        $cache = \cache::make('local_shopping_cart', 'schistory');
        $cache->delete('schistorycache');

        $data = $this->get_cache();

        if ($data) {
            if (isset($data['items'])) {
                $data['items'] = [];
                unset($data['openinstallments']);
                unset($data['newdownpayments']);
                // When there are no items anymore, there is no expiration date.
                $data['expirationtime'] = 0;
                unset($data['costcenter']);
                unset($data['coupon']);
                unset($data['coupondiscount']);
                $this->set_cache($data);
                $this->delete_saved_items_from_db();
            }
        }
    }

    /**
     * Set new balance in cache.
     * @param float $newbalance
     * @param string $currency
     * @param string $costcenter
     * @return void
     * @throws coding_exception
     */
    public function set_credit(float $newbalance, string $currency, string $costcenter = "") {

        $data = $this->get_cache();

        if (shopping_cart_credits::credits_disabled()) {
            // Old balances are not shown in the cart while credits are disabled (#2636).
            $newbalance = 0;
        }
        $data['credit'] = round($newbalance, 2);
        $data['remainingcredit'] = round($newbalance, 2);
        $data['currency'] = $currency;
        $data['costcenter'] = $costcenter;

        $this->set_cache($data);
    }

    /**
     * Payment account (seller) of the items in the cart, or null if the cart has none yet.
     *
     * @return int|null
     */
    public function get_paymentaccountid(): ?int {
        $data = $this->get_cache();
        if (empty($data['items']) || empty($data['paymentaccountid'])) {
            return null;
        }
        return (int)$data['paymentaccountid'];
    }

    /**
     * Set new paymentaccountid.
     * @param int $paymentaccountid
     * @return bool
     * @throws coding_exception
     */
    public function set_paymentaccountid(int $paymentaccountid): bool {

        $data = $this->get_cache();

        // If the paymentaccountid is not set yet, we just use the one we transmitted here.
        $storedpaymentaccountid = $data['paymentaccountid'] ?? $paymentaccountid;
        if (
            !empty($data['items'])
            && ($storedpaymentaccountid != $paymentaccountid)
        ) {
            return false;
        }
        $data['paymentaccountid'] = $paymentaccountid;

        $this->set_cache($data);
        return true;
    }

    /**
     * Expirationtime.
     * @param int $expirationtime
     * @return int
     * @throws coding_exception
     */
    public function set_expiration(int $expirationtime) {

        $data = $this->get_cache();

        if (($data['expirationtime'] ?? 0) > $expirationtime) {
            $expirationtime = $data['expirationtime'];
        } else {
            $data['expirationtime'] = $expirationtime;
        }

        foreach ($data['items'] ?? [] as $key => $item) {
            $data['items'][$key]['expirationtime'] = $expirationtime;
        }

        $this->set_cache($data);

        // The cache can be lost or rebuilt from the database at any time, so a prolonged
        // expiration time only holds the cart when it is stored as well.
        reservations::update_expiration($this->userid, $expirationtime);

        return $expirationtime;
    }

    /**
     * Gets the currently cached items.
     * @return void
     * @throws coding_exception
     */
    public function delete_bookingfee() {

        $data = $this->get_cache();

        $regexkey = '/^local_shopping_cart-bookingfee-/';

        // Before we add the other forms, we need to add the nosubmit in case of we just deleted an optiondate.
        $itemstodelete = preg_grep($regexkey, array_keys((array)$data['items']));
        foreach ($itemstodelete as $todelete) {
            unset($data['items'][$todelete]);
        }
        $this->set_cache($data);
    }

    /**
     * Gets the currently cached items.
     * @return void
     * @throws coding_exception
     */
    public function delete_rebookingfee() {

        $data = $this->get_cache();

        $regexkey = '/^local_shopping_cart-rebookingfee-/';

        // Before we add the other forms, we need to add the nosubmit in case of we just deleted an optiondate.
        $itemstodelete = preg_grep($regexkey, array_keys((array)$data['items']));
        foreach ($itemstodelete as $todelete) {
            unset($data['items'][$todelete]);
        }
        $this->set_cache($data);
    }

    /**
     * Saves the current use credit state.
     * @param int $usecredit
     * @return void
     * @throws coding_exception
     */
    public function save_usecredit_state(int $usecredit) {
        $data = self::get_cache();
        $data['usecredit'] = $usecredit;
        $this->set_cache($data);
    }

    /**
     * Saves the current use credit state.
     * @param int $useinstallments
     * @return void
     * @throws coding_exception
     */
    public function save_useinstallments_state(int $useinstallments) {
        $data = self::get_cache();
        $data['useinstallments'] = $useinstallments;
        $this->set_cache($data);
    }

    /**
     * This function checks if there is a schistory cache. If so, we replace it with newly calculated values.
     * We need this after eg. having called set_cache.
     * @return void
     */
    private function renew_schistory_cache_if_necessary() {
        // We check if we were already on checkout page.
        $cache = \cache::make('local_shopping_cart', 'schistory');
        // If there is a schistory cache...
        if ($data = $cache->get('schistorycache')) {
            $identifier = $data['identifier'];
            // We need to replace it.
            $data = $this->get_data();

            // In prepare checkout, schistory cache is set.
            checkout::prepare_checkout($data, $identifier);
        }
    }

    /**
     * Gets the current entries of the cache.
     * @param mixed $cachedata
     * @return void
     * @throws coding_exception
     */
    public function set_cache($cachedata) {

        $this->cachedata = $cachedata;

        $cache = \cache::make('local_shopping_cart', 'cacheshopping');
        $cachekey = $this->get_cachekey();

        $cache->set($cachekey, $cachedata);

        $this->renew_schistory_cache_if_necessary();
    }

    /**
     * Returns data and applies modifiers.
     * @return mixed cachedata
     */
    public function get_data() {
        $data = self::get_cache();

        // If we have cachedrawdata, we need to check the expiration date.
        if (
            isset($data['expirationtime'])
            && !is_null($data['expirationtime'])
            && $data['expirationtime'] < time()
            // While the provider says the payment is still running, the reservation is kept:
            // the money may still be on its way. Asked live, see openorders.
            && !openorders::is_payment_ongoing($this->userid)
        ) {
                self::delete_all_items();
                $data = self::get_cache();
        }

        $data['nowdate'] = time();

        modifier_info::apply_modfiers($data);
        return $data;
    }

    /**
     * Return the data with localized strings.
     *
     * @return mixed
     */
    public function get_localized_data() {
        $data = self::get_data();

        if (!empty($data['items'])) {
            foreach ($data['items'] as $key => $item) {
                $data['items'][$key]['itemname'] = format_string($item['itemname']);
            }
        }
        return $data;
    }

    /**
     * Return the data with localized strings.
     *
     * @param mixed $data
     * @param bool $withhistory whether the purchase history is rendered into the data as well
     *
     * @return void
     *
     */
    public function get_expanded_checkout_data(&$data, bool $withhistory = true): void {
        global $USER;
        $data["mail"] = $USER->email;
        $data["name"] = $USER->firstname . $USER->lastname;
        $data["userid"] = $USER->id;

        /* This creates just our list of boght items. Callers that load the history separately
        (the checkout page fetches it when the user opens the tab, GH-204) skip it here. */
        if ($withhistory) {
            $historylist = new shoppingcart_history_list($USER->id);
            $historylist->insert_list($data);
        }

        // The modifier "checkout" prepares our data for the checkout page.
        // During this process,the new identifier is created, if necessary.
        $data = checkout::prepare_checkout($data);

        // We add the vatnrcheckerform here, if necessary.
        if (
            get_config('local_shopping_cart', 'showvatnrchecker')
            && !empty(get_config('local_shopping_cart', 'owncountrycode')
            && !empty(get_config('local_shopping_cart', 'onlywithvatnrnumber')))
        ) {
            $vatnrchecker = new dynamicvatnrchecker();
            $vatnrchecker->set_data_for_dynamic_submission();
            // phpcs:ignore
            //$data['showvatnrchecker'] = $vatnrchecker->render();
        }
        $data['usecreditvalue'] = $data['usecredit'] == 1 ? 'checked' : '';
    }

    /**
     * Reset the singleton to force new build from cache and price modifiers.
     * @param int $userid
     *
     * @return void
     */
    public function reset_instance(int $userid): void {

        self::$instance[$userid] = null;
    }

    /**
     * Determine wether there are currently items stored in cache.
     * @return bool
     * @throws coding_exception
     */
    public function has_items(): bool {

        if ($items = $this->get_items()) {
            if (count($items) > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Checks if this item is already booked.
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @return bool
     * @throws coding_exception
     */
    public function already_in_cart(
        string $component,
        string $area,
        int $itemid
    ): bool {

        $data = $this->get_cache();

        if ($data) {
            $cacheitemkey = $component . '-' . $area . '-' . $itemid;
            if (isset($data['items'][$cacheitemkey])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns the total price of all currently stored items.
     * @return int
     * @throws coding_exception
     */
    public function get_total_price_of_items() {

        $items = $this->get_items();

        if (count($items) == 0) {
            return 0;
        }

        return array_reduce($items, fn($a, $b) => $a += $b['price']);
    }

    /**
     * Returns true when all the booked items have the same constcenter.
     * @param string $currentcostcenter
     * @return bool
     * @throws coding_exception
     */
    public function same_costcenter(string $currentcostcenter) {
        $costcenterincart = '';

        $escapeitems = ['bookingfee', 'rebookingcredit', 'rebookingfee'];
        $items = $this->get_items();
        foreach ($items as $itemincart) {
            if (in_array($itemincart['area'], $escapeitems)) {
                // We only need to check for "real" items, booking fee does not apply.
                continue;
            } else {
                $costcenterincart = $itemincart['costcenter'] ?? '';
                if ($currentcostcenter != $costcenterincart) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Returns true when all the booked items have the same constcenter.
     *
     * @return $string
     * @throws coding_exception
     */
    public function get_costcenter(): string {
        $costcenterincart = '';
        $defaultcostcenter = get_config('local_shopping_cart', 'defaultcostcenterforcredits');

        $items = $this->get_items();
        foreach ($items as $itemincart) {
            if ($itemincart['area'] == 'bookingfee' || $itemincart['area'] == 'rebookingcredit') {
                // We only need to check for "real" items, booking fee does not apply.
                continue;
            } else {
                // Use ot item ot default costcenter.
                $costcenterincart = !empty($itemincart['costcenter']) ? $itemincart['costcenter'] : ($defaultcostcenter ?? '');
                break;
            }
        }
        return $costcenterincart;
    }

    /**
     * Returns the value for use credit from cache.
     * @return mixed
     * @throws coding_exception
     */
    public function get_usecredit_state() {

        $data = $this->get_cache();

        if ($data && isset($data['usecredit'])) {
            return $data['usecredit'];
        } else {
            return null;
        }
    }

    /**
     * Check if there is a rebookingitem currently in the cart.
     * @return bool
     * @throws coding_exception
     */
    public function is_rebooking() {

        $items = $this->get_items();
        foreach ($items as $item) {
            if (
                ($item['area'] === 'rebookitem')
                && ($item['componentname'] === 'local_shopping_cart')
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Gets the current entries of the cache.
     * @return mixed
     * @throws coding_exception
     */
    public function get_cache() {

        global $CFG;

        // To improve performance we keep the cache alive.
        if ($this->cachedata !== null) {
            return $this->cachedata;
        }
        $cache = \cache::make('local_shopping_cart', 'cacheshopping');
        $cachekey = $this->get_cachekey();

        $cachedata = $cache->get($cachekey);

        if (empty($cachedata)) {
            if (!$this->restore_cart_from_db()) {
                $taxesenabled = get_config('local_shopping_cart', 'enabletax') == 1;
                $usecredit = 1;

                [$credit, $currency] = shopping_cart_credits::get_balance($this->userid);
                if (shopping_cart_credits::credits_disabled()) {
                    // Old balances are not shown in the cart while credits are disabled (#2636).
                    $credit = 0;
                }

                $cachedata = [
                    'userid' => $this->userid,
                    'credit' => $credit,
                    'remainingcredit' => $credit,
                    'currency' => $currency,
                    'count' => 0,
                    'maxitems' => get_config('local_shopping_cart', 'maxitems'),
                    'items' => [],
                    'price' => 0.00,
                    'taxesenabled' => $taxesenabled,
                    'initialtotal' => 0.00,
                    'deductible' => 0.00,
                    'checkboxid' => bin2hex(random_bytes(3)),
                    'usecredit' => $usecredit,
                    'useinstallments' => 0,
                    'expirationtime' => 0,
                    'nowdate' => time(),
                    'checkouturl' => $CFG->wwwroot . "/local/shopping_cart/checkout.php",
                ];
                $this->set_cache($cachedata);
            } else {
                $cachedata = $this->get_cache();
            }
        }
        $this->cachedata = $cachedata;
        return $cachedata;
    }

    /**
     * Gets the currently cached items.
     * @return array
     * @throws coding_exception
     */
    public function get_items(): array {

        $data = $this->get_cache();

        return $data['items'] ?? [];
    }

    /**
     * Gets the openinstallments.
     * @return array
     * @throws coding_exception
     */
    public function get_open_installments() {

        $data = $this->get_cache();

        return $data['openinstallments'] ?? [];
    }

    /**
     * Gets the openinstallments.
     * @return array
     * @throws coding_exception
     */
    public function get_due_installments() {

        $openinstallements = $this->get_open_installments();

        $returnarray = [];
        if (!empty($openinstallements)) {
            $now = time();

            foreach ($openinstallements as $openinstallment) {
                if (strpos($openinstallment['area'], 'installment') === false) {
                    continue;
                }

                $duedate = $openinstallment['installment'];
                $warningperiod = get_config('local_shopping_cart', 'reminderdaysbefore') ?: 3;

                // If the duedate minus warning period is bigger than time, we do nothing.
                if (($duedate - $warningperiod * 86400) < $now) {
                    $returnarray[] = $openinstallment;
                }
            }
        }
        return $returnarray;
    }

    /**
     * Gets the openinstallments.
     * @param array|bool $openinstallments
     * @return bool
     * @throws coding_exception
     */
    public function set_open_installments($openinstallments) {

        $data = $this->get_cache();

        $data['openinstallments'] = $openinstallments;
        $this->set_cache($data);

        return true;
    }

    /**
     * Items can be linked via a key which is part of the cartitem class.
     * The linkage is used eg to calculate the installpayments with subbookings.
     *
     * @param int $itemid
     * @param string $component
     * @param string $area
     *
     * @return array
     *
     */
    public function get_linked_items(int $itemid, string $component, string $area): array {

        $returnarray = [];
        $data = $this->get_cache();

        foreach ($data['items'] as $item) {
            if ($item['componentname'] !== $component) {
                continue;
            }

            $identifierarray = explode('_', $item['linkeditem'] ?? '');

            if (
                ($area != $identifierarray[0] ?? '')
                || ($itemid != $identifierarray[1] ?? 0)
            ) {
                continue;
            }
            $returnarray[] = $item;
        }

        return $returnarray;
    }

    /**
     * Gets the openinstallments.
     * @param string $country
     * @param string $vatnrnumber
     * @param string $companyname
     * @param string $street
     * @param string $place
     * @return bool
     * @throws coding_exception
     */
    public function set_vatnr_data($country, $vatnrnumber, $companyname, $street, $place) {

        $data = $this->get_cache();

        $data['vatnrcountry'] = $country;
        $data['vatnrnumber'] = $vatnrnumber;
        $data['companyname'] = $companyname;
        $data['street'] = $street;
        $data['place'] = $place;

        $this->set_cache($data);

        return true;
    }

    /**
     * Gets the openinstallments.
     * @return bool
     * @throws coding_exception
     */
    public function unset_vatnr_data() {

        $data = $this->get_cache();

        $data['vatnrcountry'] = null;
        $data['vatnrnumber'] = null;
        $data['companyname'] = null;
        $data['street'] = null;
        $data['place'] = null;

        $this->set_cache($data);

        return true;
    }

    /**
     * Returns cached data only if vatnr is set.
     * VATNR data has the keys vatnrcountry, vatnrnumber, companyname, street & place.
     * @return array
     * @throws coding_exception
     */
    public function get_vatnr_data() {

        $data = $this->get_cache();

        if (!$this->has_vatnr_data()) {
            return [];
        }

        return $data;
    }

    /**
     * Check if vatnr data is there.
     * @return bool
     * @throws coding_exception
     */
    public function has_vatnr_data() {

        $data = $this->get_cache();

        if (!empty($data['vatnrnumber'])) {
            return true;
        }

        return false;
    }

    /**
     * Gets the openinstallments.
     * @return bool
     * @throws coding_exception
     */
    public function delete_vatnr_data() {

        $data = $this->get_cache();

        unset($data['vatnrcountry']);
        unset($data['vatnrnumber']);
        unset($data['companyname']);
        unset($data['street']);
        unset($data['place']);

        $this->set_cache($data);

        return true;
    }

    /**
     * Saves the selected addres ids ($selectedaddressesdbids) in the shopping cart cache.
     *
     * @param array $selectedaddressesdbids the addresses the user selected for this shopping cart
     * @return void
     */
    public function local_shopping_cart_save_address_in_cache(array $selectedaddressesdbids) {

        $data = $this->get_cache();

        $taxcountrycode = null; // Most probable tax country.
        $billingaddressid = null; // Most probable billing address.

        foreach ($selectedaddressesdbids as $addreskey => $addressdbid) {
            $data["address_" . $addreskey] = intval($addressdbid);
        }
        if (isset($data["address_billing"])) {
            // Override guessed billing address id if there is a dedicated billing address set.
            $billingaddressid = $data["address_billing"];
        }

        if ($billingaddressid != null) {
            $billingaddress = address_operations::get_specific_user_address($billingaddressid);
            if ($billingaddress) {
                $taxcountrycode = $billingaddress->state;
            }
        }
        $data["taxcountrycode"] = $taxcountrycode;

        $this->set_cache($data);
    }

    /**
     * Returns the cachekey for this user as string.
     * @return string
     */
    private function get_cachekey() {
        return $this->userid . '_shopping_cart';
    }

    /**
     * Returns the cachekey under which we note whether a user has bought anything at all.
     *
     * @param int $userid
     * @return string
     */
    private static function get_hashistorykey(int $userid) {
        return $userid . '_hashistory';
    }

    /**
     * Tells whether the user has any purchase in her history.
     *
     * The checkout page asks this on every single request, only to decide whether it has to offer
     * the history at all. The answer changes exactly once in a user's life, namely with her first
     * purchase, so it is kept in the cache and written by the purchase itself (GH-204).
     *
     * @return bool
     */
    public function has_history(): bool {

        $cache = \cache::make('local_shopping_cart', 'cacheshopping');
        $cachekey = self::get_hashistorykey($this->userid);

        /* An unset key gives false, a user without purchases gives the integer 0, so the two are
        told apart by the strict comparison. */
        $hashistory = $cache->get($cachekey);

        if ($hashistory === false) {
            $hashistory = (int) shopping_cart_history::user_has_history($this->userid);
            $cache->set($cachekey, $hashistory);
        }

        return (bool) $hashistory;
    }

    /**
     * Note that a user has a purchase history, called when a history record is written.
     *
     * @param int $userid
     * @return void
     */
    public static function set_has_history(int $userid): void {

        if (empty($userid)) {
            return;
        }

        $cache = \cache::make('local_shopping_cart', 'cacheshopping');
        $cache->set(self::get_hashistorykey($userid), 1);
    }

    /**
     * Forget what we know about the purchase history of a user.
     *
     * Only needed where history records disappear, which is the privacy API.
     *
     * @param int $userid
     * @return void
     */
    public static function purge_has_history(int $userid): void {

        $cache = \cache::make('local_shopping_cart', 'cacheshopping');
        $cache->delete(self::get_hashistorykey($userid));
    }

    /**
     * Returns cached countrycode.
     * @return string
     * @throws coding_exception
     */
    public function get_countrycode() {
        $data = $this->get_cache();

        // The explicit non-European selection is not a tax country: fall back to the
        // billing-address country so the per-country tax matrix stays authoritative.
        if (($data['vatnrcountry'] ?? '') === vatnumberhelper::COUNTRY_NONEU) {
            return $data['taxcountrycode'] ?? '';
        }
        return $data['vatnrcountry'] ?? $data['taxcountrycode'] ?? '';
    }

    /**
     * Set cached countrycode.
     * @param string $taxcountrycode
     * @return void
     */
    public function set_countrycode($taxcountrycode) {
        $data = $this->get_cache();

        $data["taxcountrycode"] = $taxcountrycode;

        $this->set_cache($data);
    }

    /**
     * Resets everything, for unit tests.
     *
     * @return void
     *
     */
    public static function reset() {
        self::$instance = [];
    }

    /**
     * Sets (saves) down payment of installements into cart store instance.
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param array $data
     * @return array
     */
    public function set_installment_downpayment(
        string $component,
        string $area,
        int $itemid,
        array $data
    ): array {
        // Get data from cache.
        $cachedata = self::get_cache();
        // Set new data.
        $cachedata['newdownpayments'][$component][$area][$itemid] = $data;
        // Save to cache.
        $this->set_cache($cachedata);

        return $cachedata['newdownpayments'];
    }

    /**
     * Fetches the down payment of an installement from cart store instance and returns it.
     * Returns null when nothing found.
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @return array|null
     */
    public function get_installment_downpayment(
        string $component,
        string $area,
        int $itemid
    ): array|null {
        // Get data from cache.
        $cachedata = self::get_cache();
        // Check if requested down payment exists.
        if (isset($cachedata['newdownpayments'][$component][$area][$itemid])) {
            return $cachedata['newdownpayments'][$component][$area][$itemid];
        }

        return null;
    }
}
