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
 * Checkout page for Cashiers
 *
 * @package         local_shopping_cart
 * @author          Thomas Winkler
 * @copyright       2021 Wunderbyte GmbH
 * @license         http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

use local_shopping_cart\form\dynamic_select_users;
use local_shopping_cart\local\cashier_section;
use local_shopping_cart\output\cashier;
use local_shopping_cart\output\shoppingcart_history_list;
use local_shopping_cart\shopping_cart;

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

require_login();
$context = context_system::instance();
// Only cashiers can visit this page.
require_capability('local/shopping_cart:cashier', $context);

// Get the id of the page to be displayed.
$userid = optional_param('userid', null, PARAM_INT);

// If there is no user, we unset the buy for user variable and delete the cart for active user.
if (!$userid) {
    shopping_cart::buy_for_user(0);
    shopping_cart::delete_all_items_from_cart($USER->id);
} else {
    shopping_cart::buy_for_user($userid);
}

// Setup the page.
$PAGE->set_context($context);
$PAGE->set_url("{$CFG->wwwroot}/local/shopping_cart/cashier.php");
$PAGE->set_title(get_string('cashier', 'local_shopping_cart'));
$PAGE->set_heading(get_string('cashier', 'local_shopping_cart'));

// Set the page layout.
$PAGE->set_pagelayout('base');

// Output the header.
echo $OUTPUT->header();

// We use our output class, but only need the generated array.
$cashier = new cashier($userid, true);
$data = $cashier->returnaslist();

if (
    has_capability('local/shopping_cart:cashier', $context)
    && !empty($userid)
) {
    // A value without a valid shortcode is replaced by the default, with a warning that names the setting.
    $data['additonalcashiersection'] = format_text(cashier_section::get_text());
    $data['additonalcashiersectionwarning'] = cashier_section::get_warning();
}

$data['userid'] = $userid;
$data['wwwroot'] = $CFG->wwwroot;

$selectuserform = new dynamic_select_users();
$data['selectuserform'] = html_writer::div($selectuserform->render(), '', ['data-id' => 'sc-selectuserformcontainer']);

// We only allow manual booking, if the user has the capability to do this.
if (
    has_capability('local/shopping_cart:cashiermanualrebook', $context)
    && get_config('local_shopping_cart', 'manualrebookingisallowed')
) {
    $data['allowmanualrebooking'] = true;
}

// We only allow cash transfer if the user has the capability to do this.
if (has_capability('local/shopping_cart:cashtransfer', $context)) {
    $data['allowcashtransfer'] = true;
}

// Convert numbers to strings with 2 fixed decimals right before rendering.
shopping_cart::convert_prices_to_number_format($data);

// Here, we want to sort by the timemodified timestamp.
// Newest items should come first.
if (!empty($data['historyitems'])) {
    usort($data['historyitems'], function ($a, $b) {
        return (int)($b['timemodified'] ?? 0) <=> (int)($a['timemodified'] ?? 0);
    });
}

// Just one step before output, we organize the structure.
// Organize return array into collapsible sections (if setting is active).
if (get_config('local_shopping_cart', 'schistorysections')) {
    shoppingcart_history_list::organize_returnarray_into_collapsible_sections($data);
}

// Make sure the cart item buttons (delete, increase, decrease) work on this page,
// even when the navbar popover (which also calls init) is not shown.
$PAGE->requires->js_call_amd(
    'local_shopping_cart/cart',
    'init',
    [$data['expirationtime'] ?? 0, $data['nowdate'] ?? 0]
);

echo $OUTPUT->render_from_template('local_shopping_cart/cashier', $data);

// Now output the footer.
echo $OUTPUT->footer();
