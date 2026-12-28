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
 * Plugin strings are defined here.
 *
 * @package     local_shopping_cart
 * @category    string
 * @copyright   2021 Wunderbyte GmbH<info@wunderbyte.at>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['absolute'] = "Absolute";
$string['acceptadditionalconditions'] = "Require acceptance of additional conditions";
$string['acceptadditionalconditions:description'] = "Without accepting additional conditions, buying is not possible.";
$string['accepttermsandconditions'] = "Require acceptance of terms and conditions";
$string['accepttermsandconditions:description'] = "Without accepting terms and conditions, buying is not possible.";
$string['accessdenied'] = 'Access denied';
$string['accountid'] = 'Payment account';
$string['accountid:description'] = 'Choose your preferred payment account.';
$string['action'] = 'Action';
$string['addcoupon'] = 'Add coupon code';
$string['adddiscounttoitem'] = 'You can reduce the price of this item either by a fixed sum or a percentage of the initial price.
    You can\'t apply both at the same time. If you enter a negative amount, this amout will added to the price that will therefore increase.';
$string['addedtocart'] = '{$a} was added to your cart.';
$string['additionalconditions'] = "Additional Conditions";
$string['additionalconditions:description'] = "You can link to your PDF. For localization of this field, use
 <a href='https://docs.moodle.org/402/en/Multi-language_content_filter' target='_blank'>Moodle multi-language filters</a>.";
$string['additonalcashiersection'] = 'Add text for cashier section';
$string['additonalcashiersection:description'] = 'Add HTML shortcodes or items to buy for the cashier shopping tab. The value has to contain at least one valid shortcode, e.g. [allbookingoptions search=1 sort=1 filter=1 all=1] or [courselist]. Otherwise the default is shown at the cashier\'s desk, together with a warning.';
$string['additonalcashiersection:filterdisabled'] = 'The plugin "Shortcodes" (filter_shortcodes) is installed, but not enabled. The setting "local_shopping_cart | additonalcashiersection" needs it to show the list of the items that can be sold here.';
$string['additonalcashiersection:filterenable'] = '<a href="{$a}">Set the filter "Shortcodes" to "On" in "Manage filters"</a>.';
$string['additonalcashiersection:invalid'] = 'The setting "local_shopping_cart | additonalcashiersection" contains no valid shortcode, so the default <code>{$a->default}</code> is shown instead. Please <a href="{$a->url}">change the value of the setting</a>.';
$string['additonalcashiersection:nofilter'] = 'The plugin "Shortcodes" (filter_shortcodes) is not installed. The setting "local_shopping_cart | additonalcashiersection" needs it to show the list of the items that can be sold here.';
$string['additonalcashiersection:nofilterinstall'] = '<a href="{$a}" target="_blank" rel="noopener noreferrer">Install the plugin filter_shortcodes</a>.';
$string['addon'] = 'Set addon time';
$string['addon:description'] = 'Addition to the expiration time after checkout process is initiated';
$string['addresses:addnew'] = 'Enter new address';
$string['addresses:billing'] = 'billing address';
$string['addresses:button'] = 'Continue to address';
$string['addresses:change'] = 'Change Address';
$string['addresses:confirm:multiple'] = 'Choose selected addresses';
$string['addresses:confirm:single'] = 'Choose selected address';
$string['addresses:delete:description'] = 'Are you sure you want to delete the selected address?';
$string['addresses:delete:error'] = 'Error occured deleting the address';
$string['addresses:delete:noaddressselected'] = 'No address selected to delete';
$string['addresses:delete:selected'] = 'Delete selected address';
$string['addresses:delete:submit'] = 'Submit deletion';
$string['addresses:delete:success'] = 'Successfully deleted address';
$string['addresses:edit:selected'] = 'Edit selected address';
$string['addresses:feedback'] = 'Please select the required addresses: {$a}';
$string['addresses:heading'] = 'Address';
$string['addresses:newaddress'] = 'Add new address';
$string['addresses:newaddress:address2:label'] = 'Additional address details';
$string['addresses:newaddress:address2:placeholder'] = 'Additional address (optional)';
$string['addresses:newaddress:address:error'] = 'Address is required';
$string['addresses:newaddress:address:label'] = 'Address';
$string['addresses:newaddress:address:placeholder'] = 'Street and house number / floor (optional) / studio (optional)';
$string['addresses:newaddress:checkasdefault'] = 'Set as my primary address';
$string['addresses:newaddress:city:error'] = 'Please enter your city';
$string['addresses:newaddress:city:label'] = 'City';
$string['addresses:newaddress:city:placeholder'] = 'City';
$string['addresses:newaddress:company:error'] = 'Please enter your company name';
$string['addresses:newaddress:company:label'] = 'Company Name';
$string['addresses:newaddress:name:error'] = 'Please enter your name';
$string['addresses:newaddress:name:label'] = 'Name';
$string['addresses:newaddress:name:placeholder'] = 'Full Name (First- and Lastname)';
$string['addresses:newaddress:saved'] = 'Address created';
$string['addresses:newaddress:state:choose'] = 'Choose...';
$string['addresses:newaddress:state:error'] = 'Please select a country';
$string['addresses:newaddress:state:label'] = 'Country';
$string['addresses:newaddress:state:placeholder'] = 'Select a country';
$string['addresses:newaddress:submit'] = 'Add address';
$string['addresses:newaddress:updated'] = 'Address updated';
$string['addresses:newaddress:zip:error'] = 'Invalid zip code';
$string['addresses:newaddress:zip:label'] = 'Zip';
$string['addresses:newaddress:zip:placeholder'] = '1234';
$string['addresses:pagetitle'] = 'Address';
$string['addresses:saveaddress:submit'] = 'Save address';
$string['addresses:select'] = 'Select {$a}';
$string['addresses:selectionrequired'] = 'Please choose a valid address to continue';
$string['addresses:shipping'] = 'Shipping address';
$string['addresses_required:desc'] = 'Ask for address during checkout';
$string['addresses_required:title'] = 'Address processing enabled';
$string['addtocart'] = 'Add to cart';
$string['addtocartitem'] = 'Add to cart: {$a}';
$string['allowchooseaccount'] = 'Allow different payment account';
$string['allowchooseaccount_desc'] = 'For each article, different payment accounts can be chosen.';
$string['allowcustombookingfee'] = 'Allow item-specific booking fee';
$string['allowcustombookingfee_desc'] = 'Items (e.g. booking options) can define their own booking fee in their settings form. It overrides the global and the costcenter-specific booking fee; empty means the global fee logic applies, 0 means explicitly no fee. With several items in the cart, the highest item-specific fee is charged.';
$string['allowinstallment'] = 'Allow installments';
$string['allowinstallment_help'] = 'With installments, only a part of the total amount needs to be paid initially.';
$string['allowrebooking'] = 'Allow rebooking';
$string['allowrebooking_desc'] = 'Allow users to rebook already bought items.
They can be marked for rebooking and will be added to the shopping cart with a negative price.
When rebooking, they will be cancelled and another item will be bought at the same time.
The overall price of the rebooking must not be negative.';
$string['allowrebookingcredit'] = 'Rebooking credit';
$string['allowrebookingcredit_desc'] = 'If you activate rebooking credit, a user will get refunded the cancelation and booking fee
if (s)he cancels an item within the cancelation period and books another item.';
$string['alreadyincart'] = 'The item is already in your cart.';
$string['alreadyrefunded'] = 'Already refunded: {$a}';
$string['alwaysanswerwithsuccessinverifypurchase'] = 'Always answer with success in verify purchase webservice.';
$string['alwaysanswerwithsuccessinverifypurchase_desc'] = 'This feature can normally be ignored, as it\'s only used by some payment providers.';
$string['amount'] = 'Amount';
$string['annotation'] = 'Annotation';
$string['annotation_rebook_desc'] = 'Enter an annotation or the OrderID of the payment transaction you want to rebook.';
$string['appliedtoallitemsincart'] = 'The time of reservation selected, will be applied to all items currently in the shopping cart of this user.';
$string['applydiscount'] = 'Apply discount';
$string['applydiscountitem'] = 'Apply discount to {$a}';
$string['applytocomponent'] = 'Cancel without callback to plugin';
$string['applytocomponent_desc'] = 'With this setting unchecked, you can cancel eg a double booking without unenroling a buyer from the bought course.';
$string['area'] = "Area";
$string['at'] = "Austria";
$string['backtohome'] = 'Back to home';
$string['baseurl'] = 'Base URL';
$string['baseurldesc'] = 'Enter the base URL for your invoicing platform.';
$string['be'] = "Belgium";
$string['bg'] = "Bulgaria";
$string['bocoursestarttime'] = "Course start";
$string['booked'] = 'Booked';
$string['bookingfee'] = 'Booking fee';
$string['bookingfee_desc'] = 'Booking fee for every checkout.';
$string['bookingfeeonlyonce'] = 'Charge booking fee only once';
$string['bookingfeeonlyonce_desc'] = 'Every user pays the booking fee only once, no matter how many checkouts she makes.';
$string['bookingfeevariable'] = 'Variable Booking Fee';
$string['bookingfeevariable_desc'] = 'Depending on the costcenter, different booking fees can be specified.';
$string['cachedef_cachebookingpreprocess'] = 'Booking preprocessing cache';
$string['cachedef_cachedcashreport'] = 'Cash report cache';
$string['cachedef_cachedcouponstable'] = 'Coupon Cache';
$string['cachedef_cacherebooking'] = 'Rebooking cache';
$string['cachedef_cacheshopping'] = 'Shopping cache';
$string['cachedef_cashier'] = 'Cashier cache';
$string['cachedef_schistory'] = 'Shopping cart items cache (shopping cart history cache)';
$string['calculateconsumation'] = 'Credit on cancelation minus already consumed value';
$string['calculateconsumation_desc'] = 'On cancelation, the credit is calculated depending on the already consumed share of a bought article.';
$string['calculateconsumationfixedpercentage'] = 'Use a FIXED percentage instead of calculating consumation by already passed time';
$string['calculateconsumationfixedpercentage_desc'] = 'If you choose a percentage here, the consumation won\'t be calculated with the
 time that has passed sind start of the booking option. Instead the FIXED percentage will ALWAYS be used.';
$string['cancelationfee'] = 'Cancelation fee';
$string['cancelationfee:description'] = 'Automatically deducted fee for cancelation by user.
                                        -1 means that cancelation by user is not possible.';
$string['cancelconfirmation'] = 'Cancellation confirmation';
$string['cancelconfirmationshtml'] = 'HTML template for cancellation confirmations';
$string['cancelconfirmationshtmldesc'] = 'Leave this empty, if you want to use the same template as for the extra receipts.
You can use the same placeholders as for the default receipts.';
$string['canceldidntwork'] = 'Cancel didn\'t work';
$string['canceled'] = 'Canceled';
$string['cancellationsettings'] = 'Cancellation settings';
$string['cancelpurchase'] = 'Cancel purchase';
$string['cancelsuccess'] = 'Successfully canceled';
$string['canceluntil'] = 'Cancellable until';
$string['canceluntilchanged'] = 'Cancellation deadline of a purchase changed';
$string['canceluntilchanged_desc'] = 'The user with id {$a->userid} changed the cancellation deadline of the purchase with id {$a->historyid} (item {$a->itemid}, {$a->component}, {$a->area}) of the user with id {$a->relateduserid} from "{$a->old}" to "{$a->new}".';
$string['canceluntilnodeadline'] = 'no deadline';
$string['cart'] = 'Shopping cart';
$string['cartbadge'] = 'Cart badge (embeddable)';
$string['cartcheckout'] = 'Cart checkout (embeddable)';
$string['cartexpired'] = 'The time for your shopping cart has expired. The items were removed from the cart.';
$string['cartexpiresinminutes'] = 'Your shopping cart expires in {$a} minutes.';
$string['cartexpiresinoneminute'] = 'Your shopping cart expires in 1 minute.';
$string['cartisempty'] = 'Your shopping cart is empty.';
$string['cartisfull'] = 'Your shopping cart is full.';
$string['cartitemcount'] = '{$a} item(s) in the shopping cart';
$string['cash'] = 'Cash';
$string['cashier'] = 'Cashier';
$string['cashier_manualrebook'] = 'Manual rebooking';
$string['cashier_manualrebook_desc'] = 'Someone made a manual rebooking of a payment transaction.';
$string['cashiermanualrebook'] = 'Rebook manually with annotation or TransactionID';
$string['cashout'] = 'Cash transactions';
$string['cashoutamount'] = 'Amount of cash transation';
$string['cashoutamount_desc'] = 'Negative amount is cashout, positive amount is a deposit.';
$string['cashoutnoamountgiven'] = 'Enter a positive (deposit) or negative amount (cashout), but not 0.';
$string['cashoutreason'] = 'Reason for the transaction';
$string['cashoutreason_desc'] = 'Possible reasons are change money, bank deposit etc.';
$string['cashoutreasonnecessary'] = 'You need to give a reason';
$string['cashoutsuccess'] = 'Cash transaction successful';
$string['cashreport'] = 'Cash report';
$string['cashreport:showcustomorderid'] = 'Show custom OrderID instead of normal OrderID';
$string['cashreport:showcustomorderid_desc'] = 'Be careful: Only activate this setting if your payment gateway supports custom order ids.';
$string['cashreport_desc'] = 'Here you get an overview over all accounting transactions.
You also can export the report in your preferred file format.';
$string['cashreportsettings'] = 'Cash report settings';
$string['cashtransfer'] = 'Cash transfer';
$string['cashtransferamount'] = 'Amount of cash transfer';
$string['cashtransferamount_help'] = 'Enter a positive amount. The amount will be removed from the first cashier and added to the second cashier.';
$string['cashtransfercashierfrom'] = 'From cashier';
$string['cashtransfercashierfrom_help'] = 'Cashier from whom the amount is taken';
$string['cashtransfercashierto'] = 'To cashier';
$string['cashtransfercashierto_help'] = 'Cashier to whom the amount is given';
$string['cashtransfernopositiveamount'] = 'No positive amount!';
$string['cashtransferreason'] = 'Reason for the cash transfer';
$string['cashtransferreason_help'] = 'Enter a reason why cash was transferred.';
$string['cashtransferreasonnecessary'] = 'You need to give a reason why cash was transferred.';
$string['cashtransfersuccess'] = 'Cash transfer successful';
$string['checkongoingpayments'] = 'Complete ongoing payments automatically';
$string['checkongoingpayments_desc'] = 'When the checkout page is opened, every payment gateway that supports it is asked whether a pending payment of this user has been completed meanwhile, and that payment is then finished. Switch this off to spare the payment provider these requests. Pending payments are then only completed when the user returns from the payment provider or when it notifies the site.';
$string['checkout'] = '<i class="fa fa-shopping-cart" aria-hidden="true"></i> Proceed to checkout';
$string['checkout_completed'] = 'Checkout Completed';
$string['checkout_completed_desc'] = 'The user with userid {$a->userid} successfully completed the checkout with identifier {$a->identifier}';
$string['checkouterrormodaltitle'] = "There is a problem with your order:";
$string['checkvatnrcountrycode'] = "Select your country";
$string['checkvatnrnumber'] = "Enter your VAT number";
$string['choose'] = 'Choose';
$string['choose...'] = 'Choose...';
$string['choosedefaultcountry'] = 'Choose Default Country for Customers';
$string['choosedefaultcountrydesc'] = 'Select the default country for your customers. If user does not provide invoice data, this
 country is selected for the invoice.';
$string['choosehighertimestamp'] = 'Choose a later time';
$string['chooseplatform'] = 'Choose Platform';
$string['chooseplatformdesc'] = 'Select your invoicing platform.';
$string['completeshoppingcartprecheckout'] = 'Before continuing with the payment process, submit the mandatory fields: ';
$string['component'] = 'Component';
$string['confirmadditionalconditions'] = "I accept the additional conditions";
$string['confirmcancelallbody'] = 'Do you really want to cancel this purchase for all users?
 The following users will get their money back as credit:
 {$a->userlist}
 You can specify the cancelation fee below. It will be deduced from the original purchase price.';
$string['confirmcancelallbodyfull'] = 'Do you really want to cancel this booking option for all buyers?
 The following users will get the full price back:
 {$a->userlist}';
$string['confirmcancelbody'] = 'Do you really want to cancel this purchase? It can\'t be undone.
 The user who purchased will get his money back of which the cancellation fee will be subtracted.';
$string['confirmcancelbodyconsumption'] = 'Do you really want to cancel this purchase? It can\'t be undone.
 The user who purchased will get the costs of {$a->price} {$a->currency} minus the already consumed share of {$a->percentage} minus a cancelation fee ({$a->cancelationfee} {$a->currency})
 as credit for your next purchase: <b>{$a->credit} {$a->currency}</b>
 <br><br>
 <div class="progress">
  <div class="progress-bar progress-bar-striped bg-$bootrapstyle" role="progressbar"
  style="width: {$a->percentage}" aria-valuenow="{$a->percentage}"
  aria-valuemin="0" aria-valuemax="100">{$a->percentage}</div>
 </div>';
$string['confirmcancelbodynocredit'] = 'Do you really want to cancel this purchase?<br>
 The user has already consumed the whole article and won\'t get any refund of the price paid: {$a->price} {$a->currency}';
$string['confirmcancelbodyuser'] = 'Do you really want to cancel this purchase?<br>
 You\'ll get the costs of your purchase ({$a->price} {$a->currency}) minus a cancelation fee ({$a->cancelationfee} {$a->currency}) as credit for your next purchase: <b>{$a->credit} {$a->currency}{$a->rounded}</b>';
$string['confirmcancelbodyuserconsumption'] = '<p><b>Do you really want to cancel this purchase?</b></p>
 <p>
 You will receive <b>{$a->credit} {$a->currency}{$a->rounded}</b> as credit.<br>
 <table class="table table-light table-sm">
 <tbody>
     <tr>
       <th scope="row">Original price</th>
       <td align="right"> {$a->price} {$a->currency}</td>
     </tr>
     <tr>
       <th scope="row">Percentage cancellation fee ({$a->percentage})</th>
       <td align="right"> - {$a->deducedvalue} {$a->currency}</td>
     </tr>
     <tr>
       <th scope="row">Cancellation fee</th>
       <td align="right"> - {$a->cancelationfee} {$a->currency}</td>
     </tr>
     <tr>
       <th scope="row">Credit</th>
       <td align="right"> = {$a->credit} {$a->currency}{$a->rounded}</td>
     </tr>
   </tbody>
 </table>
 </p>
 <div class="progress">
   <div class="progress-bar progress-bar-striped bg-$bootrapstyle" role="progressbar"
     style="width: {$a->percentage}" aria-valuenow="{$a->percentage}"
     aria-valuemin="0" aria-valuemax="100">{$a->percentage}
   </div>
 </div>';
$string['confirmcancelbodyusernocredit'] = 'Do you really want to cancel this purchase?<br>
 You have already consumed the whole article and won\'t get any refund of the price paid: {$a->price} {$a->currency}';
$string['confirmcanceltitle'] = 'Confirm cancellation';
$string['confirmpaidback'] = 'Confirm';
$string['confirmpaidbackbody'] =
 'Do you really want to confirm that you have paid back the user her credit? This will set her credit to 0.';
$string['confirmpaidbacktitle'] = 'Confirm Payback';
$string['confirmpayment'] = 'Confirm payment';
$string['confirmsellerterms'] = 'I accept the terms and conditions of {$a}';
$string['confirmterms'] = "I accept the terms and conditions";
$string['confirmvatnumbervoluntarily'] = 'Confirm';
$string['confirmzeropricecheckout'] = 'Confirm';
$string['confirmzeropricecheckoutbody'] = 'You do not have to pay anything. Do you want to proceed and book?';
$string['confirmzeropricecheckouttitle'] = 'Book now';
$string['costcenterstrings'] = 'Translations for costcenters';
$string['costcenterstrings_desc'] = 'Translations for costcenters. One line per costcenter in this format: <br>costcenter1,Readable string for costcenter 1<br>costcenter2,Readable string for costcenter 2';
$string['countmode'] = 'Count usages per';
$string['countmode_help'] = 'Checkout: one checkout counts as one usage, no matter how many items in it were discounted. Item: every discounted item counts as one usage, so a checkout with four discounted items uses the coupon four times. Items the coupon does not apply to never count.';
$string['countmodecheckout'] = 'Checkout';
$string['countmodeitem'] = 'Item';
$string['coupon'] = 'Coupon code';
$string['coupon:apply'] = 'Apply coupon';
$string['coupon:entercode'] = 'Enter coupon code';
$string['couponappliedsuccessfully'] = 'Coupon code "{$a}" applied successfully.';
$string['couponcodeexists'] = 'A coupon with this code already exists.';
$string['couponcostcenter'] = 'Cost center (seller)';
$string['couponcostcenter_help'] = 'Cost center of the seller the coupon belongs to. The coupon then only discounts items of this cost center, and the same code can be used by other sellers. Leave empty for a coupon valid for all items of the site.';
$string['couponcouldnotbeapplied'] = 'Coupon code "{$a}" could not be applied.';
$string['coupondiscount'] = 'Coupon discount';
$string['couponenabled'] = 'Coupon code enabled';
$string['couponenableddescription'] = 'You can give out coupon codes to reduce prices.';
$string['couponexpired'] = 'Coupon code expired';
$string['couponmaxusesperuserreached'] = 'You have already used this coupon code the maximum number of times.';
$string['couponmaxusesreached'] = 'This coupon code has already been used the maximum number of times.';
$string['couponnotactive'] = 'This coupon code is not active.';
$string['couponnotforitems'] = 'This coupon is not valid for the offers in your cart.';
$string['couponnotvalidyet'] = 'Coupon code not valid yet';
$string['couponoptin'] = 'Opt-in';
$string['couponoptout'] = 'Opt-out';
$string['couponoptoutitemsnotice'] = 'Only items who have been saved after this feature will appear even though the coupon might be valid for other items.';
$string['couponremovedsuccessfully'] = 'Coupon code "{$a}" removed successfully.';
$string['couponsheading'] = 'Coupons settings';
$string['couponsheadingdescription'] = 'Coupon codes can be managed on the <a href="{$a}">coupons page</a>.';
$string['couponsprofeaturenotice'] = 'Coupons are a PRO feature. Please activate a valid Shopping Cart PRO license key to use them.';
$string['coupontype'] = 'Coupon type';
$string['coupontype_help'] = 'Opt-out: the coupon applies to every item in the cart unless an item explicitly excludes it in its item configuration. Opt-in: the coupon only applies to items that explicitly enable it in their item configuration — without any assigned items it has no effect.';
$string['couponusedfororder'] = 'Coupon code "{$a}" was used for this order.';
$string['credit'] = 'Credit:';
$string['creditnotmatchbalance'] = 'Sum of credits in table local_shopping_cart_credits does not match with latest balance!
                                    There might be duplicate entries or corrupted records in the credits table for userid {$a}';
$string['creditpaidback'] = 'Credit paid back.';
$string['credits'] = "Credits";
$string['creditsmanager'] = 'Credits manager';
$string['creditsmanager:correctcredits'] = 'Correct credits';
$string['creditsmanager:infotext'] = 'Add or remove credits for <b>{$a->username} (ID: {$a->userid})</b>.';
$string['creditsmanager:payback'] = 'Pay back credits';
$string['creditsmanagercredits'] = 'Correction value or credits to pay back';
$string['creditsmanagercredits_help'] = 'If you have chosen "Correct credits" then enter the correction value here.
Example: A user has 110 EUR in credits but should actually have 100 EUR in credits. In this case the correction value is -10.
If you have chosen "Pay back credits" then enter the Add credit and choose if you want to pay back via cash or bank transfer.';
$string['creditsmanagercreditscostcenter'] = 'Costcenter to which the credit is assigned to';
$string['creditsmanagercreditscostcenter_help'] = 'Select the costcenter for which the credit can be redeemed in the future. If you leave this field empty, it depends on your plugin-settings whether it can be redeemed for all or only for a specific costcenter.';
$string['creditsmanagermode'] = 'What do you want to do?';
$string['creditsmanagerreason'] = 'Reason';
$string['creditsmanagersuccess'] = 'Credits have been booked successfully';
$string['creditsused'] = 'Credits used';
$string['creditsusedannotation'] = 'Extra row because credits were used';
$string['credittopayback'] = 'Credits (before cancelation fee)';
$string['currency'] = 'Currency';
$string['cy'] = "Cyprus";
$string['cz'] = "Czech Republic";
$string['dailysums:downloadpdf'] = 'Download daily sums as PDF';
$string['dailysums:from'] = 'From';
$string['dailysums:periodhint'] = 'selected minutes each up to the 59th second';
$string['dailysums:to'] = 'To';
$string['dailysums:to_help'] = 'The selected minute is always included completely, i.e. up to its 59th second. A query until 14:30 therefore covers all bookings up to and including 14:30:59.';
$string['dailysums:wholedayhint'] = 'up to and including 23:59:59';
$string['dailysumspdfhtml'] = 'HTML template for the daily sums PDF';
$string['dailysumspdfhtml:description'] = 'Enter HTML to create the daily sums PDF. You can use the following placeholders:
[[title]], [[date]] (the day or the selected period, including the note that the selected minutes count up to the 59th second, e.g. "up to and including 23:59:59"), [[totalsum]], [[totalcash]], [[printdate]], [[currency]], [[online]], [[cash]], [[creditcard]], [[debitcard]],
[[manual]], [[creditspaidbackcash]], [[creditspaidbacktransfer]].<br>
Leave this empty to use the default template.';
$string['de'] = "Germany";
$string['decreaseamount'] = 'Decrease amount of {$a}';
$string['deductible'] = 'Deductible:';
$string['defaultcostcenterforcredits'] = 'Default costcenter to redeem credits';
$string['defaultcostcenterforcredits_desc'] = 'If no cost center is specified, credits can be redeemed for items from this cost center. If no value is entered here, credits without defined costcenters can be used for any item.';
$string['defaultcurrency'] = 'Default invoice currency';
$string['defaultcurrency_desc'] = 'Transaction currency for ERPNext invoices. EUR keeps the existing behaviour; other currencies are used when a caller injects one (e.g. USD from the marketplace).';
$string['defaulttaxcategory'] = 'Default tax category';
$string['defaulttaxcategory_desc'] = 'Default tax category to be used when not explicitly declared by cart item (i.e. "A")';
$string['definefeesforcostcenters'] = 'Specify prices according to cost centers.';
$string['definefeesforcostcenters_desc'] = 'Please enter in the following format:<br>
  CostCenter1:3.5 <br>
  CostCenter2:5 <br>
  CostCenter3:0 ';
$string['delete'] = 'Delete';
$string['deletecreditcash'] = 'Refunded with cash';
$string['deletecredittransfer'] = 'Refunded via transfer';
$string['deleteitem'] = 'Remove {$a} from the cart';
$string['deleteledger'] = "Delete ledger on deletion request of user";
$string['deleteledgerdescription'] = "The ledger will hold payment information which you might need to keep for legal reasons, even when a user is deleted.";
$string['disablecredits'] = 'Disable customer credits';
$string['disablecredits_desc'] = 'No credit is created any more (cancellations, partial refunds, items that could not be delivered). Customers see no credit balance and cannot pay with credit. Money to be paid back is reported to the site administrators instead. Cashiers still see existing balances.';
$string['discount'] = 'Discount';
$string['discountabsolute'] = 'Amount';
$string['discountabsolute_help'] = 'Reduce price by this amount, like "15". No currency.';
$string['discountpercent'] = 'Percentage';
$string['discountpercent_help'] = 'Reduce price by this percentage, like "10". Don\'t enter %-symbol';
$string['discounttype'] = 'Discount type';
$string['dk'] = "Denmark";
$string['downloadcashreportlimit'] = 'Download limit';
$string['downloadcashreportlimitdesc'] = 'Enter the max. number of rows for cash report download.
By limiting, you can fix troubles with too large amounts of data.';
$string['downpayment'] = "Down payment";
$string['downpayment_help'] = 'This amount must be paid initially. The remaining sum can be paid later.';
$string['duedate'] = 'Final payment date';
$string['duedate_help'] = 'The full amount must be paid by this date. If the date is 100 days in the future
and two installment payments are set, half of the remaining amount must be paid after 50 days following the
first payment, and the rest after 100 days.';
$string['duedatevariable'] = 'Due nr. of days after initial purchase';
$string['duedatevariable_help'] = 'Enter the number of days after initial purchase when last payment is due. Caution: Coursestart can also be the start of semester, depending on the plugin-setting "canceldependenton".';
$string['duedaysbeforecoursestart'] = 'Due nr. of days before coursestart';
$string['duedaysbeforecoursestart_help'] = 'Enter the number of days before course start when last payment is due';
$string['duplicate_purchase'] = 'Duplicate purchase';
$string['editcoupon'] = 'Edit coupon';
$string['ee'] = "Estonia";
$string['el'] = "Greece";
$string['email'] = 'E-Mail';
$string['embedheading'] = 'Embedding (iframe)';
$string['embedheadingdescription'] = 'Settings for cart views (badge, checkout) shown in iframes on external websites through a seller plugin\'s embed endpoint.';
$string['embedredirectallowlist'] = 'Allowed redirect targets';
$string['embedredirectallowlist_desc'] = 'One URL prefix per line. When an embedded cart view carries a checkout or success redirect override, it is only honoured if it starts with one of these prefixes; otherwise the Moodle default is used. Leave empty to disallow all overrides. Example: https://www.example.com/';
$string['enableinstallments'] = 'Enable Installments';
$string['enableinstallments_desc'] = 'For each item sold, it can be set whether installments are possible and under what conditions.';
$string['enablesubscriptioncancelobserver'] = 'Enable processing of subscription_cancelled payment events';
$string['enablesubscriptioncancelobserver_desc'] = 'When enabled, shopping cart listens to payment-provider events named "subscription_cancelled" and cancels matching shopping cart purchases. Disabled by default.';
$string['enablesubscriptionrenewals'] = 'Record recurring subscription payments';
$string['enablesubscriptionrenewals_desc'] = 'When enabled, the shopping cart accepts invoice events from the payment provider on its own webhook endpoint (local/shopping_cart/webhooks/stripe.php?accountid=ID) and records every recurring payment of a subscription bought through the cart: a ledger entry per item, an event, and an invoice at the configured invoicing platform. Register the endpoint per payment account with cli/register_stripe_webhook.php. Disabled by default.';
$string['enabletax'] = 'Enable Tax processing';
$string['enabletax_desc'] = 'Should tax information processing be enabled for this module';
$string['endbeforestart'] = 'The end date must be after the start date.';
$string['enddate'] = 'End date';
$string['entervatnr'] = 'You can enter you VAT number if you are buying for a company';
$string['erpnext'] = 'ERPNext';
$string['erpnext_content'] = 'Dear Customer,<br><br>Please find attached your invoice.<br><br>Best regards,<br>Wunderbyte Support Team';
$string['erpnext_reference_doctype'] = 'Sales Invoice';
$string['erpnext_subject'] = 'Your Invoice';
$string['erpnextpaymentaccount'] = 'ERPNext payment account';
$string['erpnextpaymentaccount_desc'] = 'Account in ERPNext that the payment of each shop invoice is booked to, so the invoice is marked as paid, e.g. "2820 - Stripe - WB". Use the account where the payment provider pays out. Leave empty to use the default bank account of the ERPNext company.';
$string['erpnextrequestfailed'] = 'Request to ERPNext failed: {$a}';
$string['error:alreadybooked'] = 'You have already booked this item.';
$string['error:alreadybookedtitle'] = 'Already booked';
$string['error:cancelationfeetoohigh'] = 'Cancelation fee cannot be bigger than amount to be paid back!';
$string['error:capabilitymissing'] = 'ERROR: You do not have a necessary capability.';
$string['error:cashiercapabilitymissing'] = 'ERROR: You are missing the cashier capability needed to create receipts.';
$string['error:choosevalue'] = 'Please enter a value.';
$string['error:costcentersdonotmatch'] = 'You already have an item with a different cost center in your cart.
You have to buy this item separately!';
$string['error:costcentertitle'] = 'Different cost center';
$string['error:creditsdisabled'] = 'Customer credits are disabled on this site.';
$string['error:dailysums:rangeinvalid'] = 'The end of the period must not lie before its start.';
$string['error:fullybooked'] = 'You cannot book this item anymore because it is already fully booked.';
$string['error:fullybookedtitle'] = 'Fully booked';
$string['error:gatewaymissingornotsupported'] = 'Note: Your current payment gateway is either not supported or you still need
to set up a payment gateway.';
$string['error:generalcarterror'] = 'You cannot add this item to your shopping cart because there was an error.
Please contact an administrator.';
$string['error:invoicenumberlocked'] = 'No invoice number could be issued, because another invoice is being numbered. Please try again.';
$string['error:mustnotbeempty'] = 'Must not be empty.';
$string['error:negativevaluenotallowed'] = 'Please enter a positive value.';
$string['error:nofieldchosen'] = 'You have to choose a field.';
$string['error:nopaymentaccount'] = 'The offer "{$a}" cannot be bought at the moment because it has no valid payment account. Please contact the provider.';
$string['error:nopaymentaccounttitle'] = 'Offer not available';
$string['error:noreason'] = 'Please enter a reason.';
$string['error:notpositive'] = 'Please enter a positive number.';
$string['error:paymentaccountsdonotmatch'] = 'You already have an item with a different payment account in your cart.
You have to buy this item separately!';
$string['error:paymentaccountsdonotmatchseller'] = 'Your cart contains offers from {$a}. Please check out first or empty the cart.';
$string['error:paymentaccounttitle'] = 'Different payment account';
$string['error:sellertermsnotaccepted'] = 'Please accept the terms and conditions of the seller before you pay.';
$string['error:useonlyonefield'] = 'Can you use only one of these fields at the time';
$string['errorcopyingfiles'] = 'Error copying files';
$string['errorcreatingdirectory'] = 'Error creating directory';
$string['errorinvalidvatdatadescription'] = 'Both fields must have input values to be valid';
$string['errorinvalidvatdatatitle'] = 'Invalid data';
$string['errorinvalidvatnr'] = 'The given VAT number {$a} is invalid';
$string['errorselectcountry'] = 'Please choose a country';
$string['errorvatnrrequestlimit'] = 'VAT validation is temporarily unavailable because the request limit has been reached. Please try again in a few minutes.';
$string['errorvatnrserviceunavailable'] = 'VAT validation service is currently unavailable. Please try again later.';
$string['es'] = "Spain";
$string['eu'] = "European Union";
$string['expirationtime'] = 'Set expiration time in minutes';
$string['expirationtime:description'] = 'How long should the item be in the cart?';
$string['extrareceipt'] = 'Extra receipt';
$string['extrareceipts'] = 'Also create receipts for special rows (like "Credits paid back").';
$string['extrareceiptshtml'] = 'HTML template for extra rows';
$string['extrareceiptshtmldesc'] = 'Leave this empty, if you want to use the same template as for normal receipts.
You can use the same placeholders as for the default receipts.';
$string['failure'] = 'Failure';
$string['fi'] = "Finland";
$string['firstname'] = 'First name';
$string['fixedpercentageafterserviceperiodstart'] = 'Only apply fixed percentage after service period start';
$string['fixedpercentageafterserviceperiodstart_desc'] = 'Activate this if you want to apply the fixed percentage only
 after the service period has started which is provided by the plugin providing the items (e.g. course start or semester start).';
$string['floatonly'] = 'Only numeric values (decimals) are accepted. The correct separator depends on your system.';
$string['foo'] = 'foo';
$string['for'] = "for";
$string['fr'] = "France";
$string['furtherpayments'] = 'Further payments';
$string['gateway'] = 'Gateway';
$string['gb'] = "United Kingdom";
$string['generalsettingspagetitle'] = 'General Shopping Cart Settings';
$string['getrefundforcredit'] = 'You can use your credits to buy a new item.';
$string['globalcurrency'] = 'Currency';
$string['globalcurrencydesc'] = 'Choose the currency for prices.';
$string['guestautocreatepatterns'] = 'Auto-create page patterns (optional)';
$string['guestautocreatepatterns:description'] = 'Optional. One local path per line, e.g. /, /my, /course/view.php. Use * as a suffix for prefix matching, e.g. /course/*. Append query parameters to target one concrete page, e.g. /mod/page/view.php?id=5. When at least one pattern is set, a guest user is created as soon as an anonymous visitor (including a site guest session) opens a matching page — before they add anything to the cart. Leave empty to only create guest users when something is added to the cart. The catch-all pattern * (or /*) is deliberately limited: it only triggers on the front page, the dashboard (/my) and activity pages below /mod. All other pages never create a guest user through the catch-all; list them as explicit patterns (e.g. /course/*) if needed.';
$string['guestcheckout:alreadyregistered'] = 'Already registered? Log in';
$string['guestcheckout:email'] = 'E-mail address';
$string['guestcheckout:emailexists'] = 'An account with this e-mail address already exists.
 Please <a href="{$a->loginurl}">log in</a> to continue.';
$string['guestcheckout:emailplaceholder'] = 'your@email.com';
$string['guestcheckout:errorinvalidemail'] = 'Please enter a valid e-mail address.';
$string['guestcheckout:errormissingfields'] = 'Please fill in first name, last name and e-mail address.';
$string['guestcheckout:feedbackregister'] = 'Please complete the registration or log in with your existing account.';
$string['guestcheckout:firstname'] = 'First name';
$string['guestcheckout:firstnameplaceholder'] = 'First name';
$string['guestcheckout:lastname'] = 'Last name';
$string['guestcheckout:lastnameplaceholder'] = 'Last name';
$string['guestcheckout:passwordresetemail'] = 'Hello {$a->firstname},

 Your purchase was completed successfully.  We have created a Moodle account for you.

 To set your password and log in for the first time, please follow the link below:
 {$a->reseturl}

 Your username is the e-mail address you provided during checkout.';
$string['guestcheckout:passwordresetemailsubject'] = 'Your new account';
$string['guestcheckout:registertab'] = 'Register & check out';
$string['guestcheckout:registrationdesc'] = 'Please enter your name and e-mail address to complete your registration.
 After purchase you will receive an e-mail to set your password.';
$string['guestcheckout:registrationtitle'] = 'Your contact details';
$string['guestcheckoutrole'] = 'Role for guest checkout users';
$string['guestcheckoutrole:description'] = 'The system role assigned to every temporary user created for guest checkout. The default is the built-in "Authenticated user" role, which gives a guest the same baseline permissions as any logged-in user. If that is too permissive, create a dedicated role (Site administration → Users → Define roles) that only grants what a guest needs to browse and buy — for example just local/shopping_cart:canbuy plus the capabilities required to reach the checkout — and select it here. The chosen role is assigned at system level while the temporary account exists and is carried over when the account is converted into a permanent user after purchase.';
$string['guestoncheckout'] = 'Enable guest checkout';
$string['guestoncheckout:description'] = 'Master switch for guest checkout. When enabled, unauthenticated visitors can add items to the cart and go through checkout without logging in first — a single, unified behaviour (there is no separate "create guest user" switch).
 Concretely, enabling this means: (1) when an anonymous visitor adds an item to the cart, a temporary Moodle user account is created automatically and the visitor is logged in as that user; (2) the temporary account is granted the role configured under "Role for guest checkout users"; (3) if the visitor completes the purchase, their real first name, last name and e-mail are collected during checkout, the account is converted into a permanent one and a "set your password" e-mail is sent; (4) if no purchase is made, the temporary account is deleted automatically after 24 hours.
 Optionally, you can also have guest users created up front on specific pages via "Auto-create page patterns" below.';
$string['history'] = "Purchases";
$string['hr'] = "Croatia";
$string['hu'] = "Hungary";
$string['id'] = 'ID';
$string['identifier'] = 'TransactionID';
$string['ie'] = "Ireland";
$string['incart'] = 'In cart';
$string['incartitem'] = 'In cart: {$a}';
$string['incorrectnumberofpayments'] = 'Price needs to be divisble by number of payments without a remainder';
$string['increaseamount'] = 'Increase amount of {$a}';
$string['initialtotal'] = 'Price: ';
$string['installment'] = "Installment";
$string['installmentpaymentisdue'] = 'Don\'t forget: {$a->itemname}, {$a->price} {$a->currency}. <a href="/local/shopping_cart/installments.php">Click here to pay</a>';
$string['installmentpaymentwasdue'] = 'Don\'t forget: {$a->itemname}, {$a->price} {$a->currency}. <a href="/local/shopping_cart/installments.php">Click here to pay</a>';
$string['installments'] = "Installments";
$string['installmentsettings'] = 'Installments settings';
$string['insteadof'] = "instead of";
$string['invalidabsolute'] = 'The absolute discount cannot be negative.';
$string['invalidcountmode'] = 'Invalid counting mode for coupon usages.';
$string['invalidcouponcode'] = 'The coupon code you entered is invalid.';
$string['invalidmaxnumber'] = 'The maximum number of uses must not be negative. Enter 0 for unlimited.';
$string['invalidpercentage'] = 'Please enter a value between 0 and 100.';
$string['invoicecreationfailed'] = 'Invoice creation failed';
$string['invoicecreationfailed_desc'] = 'Creating, submitting or paying the invoice for the purchase with identifier {$a->identifier} of user {$a->userid} failed (invoice: {$a->invoiceid}, attempts left: {$a->attemptsleft}): {$a->error}';
$string['invoicenumbercostcenters'] = 'Invoice number sequence per cost center';
$string['invoicenumbercostcenters_desc'] = 'One line per cost center with its own gapless invoice numbers: <code>cost center|prefix|first number</code>, e.g. <code>Yoga Anna|YA-|1</code>. Cancellation invoices use the same sequence. Cost centers without a line use the site sequence above, unless a plugin defines one.';
$string['invoicingplatformdescription'] = 'Select your preferred invoicing platform from the options below.';
$string['invoicingplatformheading'] = 'Please choose your invoicing platform';
$string['it'] = "Italy";
$string['item_added'] = 'Item added';
$string['item_bought'] = 'Item bought';
$string['item_canceled'] = 'Item canceled';
$string['item_deleted'] = 'Item deleted';
$string['item_expired'] = 'Item expired';
$string['item_notbought'] = 'Item could not be bought';
$string['item_refunded'] = 'Item refunded';
$string['item_refunded_desc'] = '{$a->amount} {$a->currency} were paid back to the user with id {$a->userid} ({$a->status}).';
$string['itemalreadyowned'] = 'Duplicate purchase, credited';
$string['itemalreadyownedannotation'] = 'The item "{$a->itemname}" of order {$a->identifier} was paid a second time. The user already owned it, so nothing was delivered and the amount was credited.';
$string['itemcanceled'] = 'User with the userid {$a->userid} canceled item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid}';
$string['itemcouldntbebought'] = 'Item {$a} couldn\'t be bought';
$string['itemexpired'] = 'Item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid} expired';
$string['itemid'] = 'ItemID';
$string['itemname'] = 'Item name';
$string['itemnotdelivered'] = 'Item not delivered, credited';
$string['itemnotdeliveredannotation'] = 'The item "{$a->itemname}" of order {$a->identifier} was paid but could not be delivered. The amount was credited to the user.';
$string['itempriceisnet'] = 'Prices for items are net prices: Add the tax';
$string['itempriceisnet_desc'] = 'If the prices passed to the shopping cart are net prices, then check this checkbox in order
to add the taxes on top of the item prices. If the items already include the tax and thus are gross prices uncheck this checkbox
in order to calculate the tax based on the gross value of the item';
$string['lastname'] = 'Last name';
$string['ledger'] = "Ledger";
$string['ledgerinstallment'] = 'The following installment payment was registered: Number {$a->id}, due date {$a->date}';
$string['legacycheckout'] = 'Legacy checkout';
$string['legacycheckout_desc'] = 'Renders the checkout the way it is rendered on the USI release line: the address, VAT number and terms steps use the former templates, the page shows the flat layout with the purchase history included instead of tabs, and the checkout has no coupon field. This is a frozen state, so the guest checkout, the non-European option in the VAT step and the export handling for Great Britain are not available while it is switched on.';
$string['licenseactivated'] = 'PRO version activated. License valid until {$a}.';
$string['licenseexpired'] = 'License key has expired on {$a}.';
$string['licenseheading'] = 'PRO license';
$string['licenseheadingdescription'] = 'Some features of Shopping Cart, such as coupons, require a valid PRO license key.';
$string['licenseinvalid'] = 'License key is invalid.';
$string['licensekey'] = 'License key';
$string['licensekeydesc'] = 'Enter your Shopping Cart PRO license key here to activate PRO features such as coupons.';
$string['licensewrongproduct'] = 'This license key is not valid for Shopping Cart PRO.';
$string['lt'] = "Lithuania";
$string['lu'] = "Luxembourg";
$string['lv'] = "Latvia";
$string['managecoupons'] = 'Manage coupons';
$string['manualrebookingisallowed'] = 'Allow manual rebooking at cashier\'s desk';
$string['manualrebookingisallowed_desc'] = 'With this setting activated, the cashier can manually
 rebook payments that were already paid online but are missing in the cash report.
 (<span class="text-danger">Be careful: Only activate this feature if you are sure that you really need it.
 Incorrect use might compromise your database integrity!</span>)';
$string['markedforrebooking'] = 'Marked for rebooking';
$string['markforrebooking'] = 'Rebook to another course';
$string['maxitems'] = 'Max. items in the shopping cart';
$string['maxitems:description'] = 'Set the maximum number of items for the user shopping cart';
$string['maxnumber'] = 'Maximum number of uses';
$string['maxnumber_help'] = 'Maximum number of uses across all users. 0 means unlimited. Uses are counted from the ledger according to the counting mode.';
$string['maxnumberperuser'] = 'Maximum number of uses per user';
$string['maxnumberperuser_help'] = 'Maximum number of uses for a single user. 0 means unlimited. Uses are counted from the ledger according to the counting mode.';
$string['messageprovider:refundrequired'] = 'Refund required because customer credits are disabled';
$string['modifyreservationtimeitem'] = 'Change the reservation time of {$a}';
$string['modifytimeofdeletiontask'] = 'Until when should the items remain reserved in the shopping cart?';
$string['modifytimeofdeletiontaskconfirmation'] = 'Items will be preserved reserved until {$a}';
$string['modulename'] = 'Shopping Cart';
$string['mt'] = "Malta";
$string['mycart'] = 'My Cart';
$string['nextbutton'] = "Next Step";
$string['nl'] = "Netherlands";
$string['nobillingaddress'] = 'No billing address exists for the user.';
$string['nocostcenter'] = 'No costcenter';
$string['nofixedpercentage'] = 'No fixed percentage';
$string['noinstallments'] = "Currently there are no open installment payments";
$string['noitemsaffected'] = 'No items are linked to this coupon.';
$string['noitemsincart'] = 'There are no items in the cart';
$string['nolimit'] = 'No limit';
$string['nomulticurrencysupportyet'] = 'Credits in more than one currency are not supported yet. Please contact the site administration.';
$string['noneu'] = "Non-European (outside the EU)";
$string['nopaymentaccounts'] = '<div class="text-danger font-weight-bold">No payment account exists!</div>';
$string['nopaymentaccountsdesc'] = '<p><a href="{$a->link}" target="_blank">Click here to create a payment account.</a></p> <p>In a second step, select the created payment account in your <a href="/admin/category.php?category=local_shopping_cart">Shopping Cart settings</a></p>';
$string['nopermission'] = "No permission to cancel";
$string['nopermissiontoaccesspage'] =
        '<div class="alert alert-danger" role="alert">You have no permission to access this page.</div>';
$string['nopurchasefound'] = 'No matching purchase found.';
$string['notenoughcredits'] = 'Not enough credits available.';
$string['nouserselected'] = 'No user selected';
$string['nousersfound'] = 'No users found';
$string['novatnr'] = "No VAT number";
$string['nritems'] = 'Number of items';
$string['numberofpayments'] = 'Number of Payments';
$string['numberofpayments_help'] = "This number refers to the required payments AFTER the first payment. Please note that installments will not be possible if there isn't enough time until coursestart, considering number of payments and time between payments (admin plugin setting).";
$string['numbersinitemname'] = "Numbers in item name";
$string['on'] = "on";
$string['onlyone'] = 'Only one of these values can be more than 0';
$string['onlywithvatnrnumber'] = "VAT number is mandatory";
$string['onlywithvatnrnumber_desc'] = "Only allow booking if a valid VAT number is provided.";
$string['optioncancelled'] = 'Booking option cancelled';
$string['orderdetails'] = 'Order details';
$string['orderid'] = 'OrderID';
$string['orderwithobligationtopay'] = 'Order with obligation to pay';
$string['owncountrycode'] = "Country of own company";
$string['owncountrycode_desc'] = "Choose the country where your own company is located.";
$string['owncountrytax'] = 'Use own tax template';
$string['owncountrytax_desc'] = 'Use home country tax template for all european customers.';
$string['ownvatnrnumber'] = "VAT number of own company";
$string['ownvatnrnumber_desc'] = "Enter the VAT number of your own company.";
$string['paid'] = 'Paid';
$string['paidby'] = 'Paid by';
$string['paidby:americanexpress'] = 'American Express';
$string['paidby:applepay'] = 'Apple Pay';
$string['paidby:dinersclub'] = 'Diners Club';
$string['paidby:eps'] = 'EPS';
$string['paidby:googlepay'] = 'Google Pay';
$string['paidby:mastercard'] = 'Mastercard';
$string['paidby:unknown'] = 'Unknown';
$string['paidby:visa'] = 'VISA';
$string['paidwithcash'] = 'Confirm cash payment';
$string['paidwithcreditcard'] = 'Confirm credit card payment';
$string['paidwithdebitcard'] = 'Confirm debit card payment';
$string['partialrefund:invalidamount'] = 'A partial refund requires a positive amount.';
$string['partialrefund:nopurchase'] = 'No matching purchase found to refund.';
$string['partialrefund:nothingleft'] = 'This purchase has already been refunded in full.';
$string['pathtoinvoices'] = 'Path to the invoices';
$string['pathtoinvoices_desc'] = 'Path within the Moodle data root. Can be directed to a repository, to have direct access to the invoices.';
$string['payment'] = 'Payment method';
$string['payment_added'] = 'User has started a payment transaction';
$string['payment_added_log'] = 'User with the userid {$a->userid} has started a payment with the identifier {$a->identifier} for item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid}';
$string['paymentaborted'] = 'Aborted';
$string['paymentbrand'] = 'Brand';
$string['paymentcanceled'] = 'Canceled';
$string['paymentcashier'] = 'at cashier\'s office';
$string['paymentcashier:cash'] = 'with cash at cashier\'s office';
$string['paymentcashier:creditcard'] = 'with credit card at cashier\'s office';
$string['paymentcashier:debitcard'] = 'with debit card at cashier\'s office';
$string['paymentcashier:manual'] = 'with error - manually rebooked';
$string['paymentconfirmed'] = 'Payment confirmed';
$string['paymentconfirmed_desc'] = 'User with the userid {$a->userid} has successfully completed a payment with the identifier {$a->identifier} for the user with the id {$a->relateduserid}';
$string['paymentcredits'] = 'with credits';
$string['paymentdenied'] = 'Payment denied!';
$string['paymentfailed'] = 'Payment not successful';
$string['paymentfaileddescription'] = 'Something went wrong with your payment. Please try again.';
$string['paymentmethod'] = 'Payment method';
$string['paymentmethodcashier'] = 'Cashier';
$string['paymentmethodcashier:cash'] = 'Cashier (Cash)';
$string['paymentmethodcashier:creditcard'] = 'Cashier (Credit card)';
$string['paymentmethodcashier:debitcard'] = 'Cashier (Debit card)';
$string['paymentmethodcashier:manual'] = 'Manually rebooked';
$string['paymentmethodcredits'] = 'Credits';
$string['paymentmethodcreditscorrection'] = 'Credits correction';
$string['paymentmethodcreditspaidbackcash'] = 'Credits paid back by cash';
$string['paymentmethodcreditspaidbacktransfer'] = 'Credits paid back by transfer';
$string['paymentmethodgatewayrefund'] = 'Refund to the original payment method';
$string['paymentmethodonline'] = 'Online';
$string['paymentmethodpartialrefund'] = 'Partial refund';
$string['paymentmethodrebookingcreditscorrection'] = 'Credits via Rebooking';
$string['paymentmethodrefundedexternally'] = 'Refunded outside the cart';
$string['paymentmethodsubscriptionrenewal'] = 'Subscription renewal';
$string['paymentonline'] = 'online';
$string['paymentpending'] = 'Pending';
$string['paymentstatus'] = 'Status';
$string['paymentsuccess'] = 'Success';
$string['paymentsuccessful'] = 'Payment successful!';
$string['paymentsuccessfultext'] = 'Your payment provider has confirmed the payment. Thank you for your purchase.';
$string['pdfahint'] = 'If "Create PDF/A-2b compliant PDFs" is enabled in the settings of the Wunderbyte Table plugin (local_wunderbyte_table), this template is rendered as PDF/A-2b: use the fonts FreeSans / FreeSerif / FreeMono (Helvetica, Arial → FreeSans; Times → FreeSerif; Courier → FreeMono) and RGB images (PNG or JPEG, no CMYK).';
$string['pending'] = 'Pending';
$string['pl'] = "Poland";
$string['placeholderlabeldate'] = "";
$string['placeholderlabelitemname'] = "";
$string['placeholderlabelprice'] = "";
$string['pluginname'] = 'Shopping Cart';
$string['previousbutton'] = 'Previous step';
$string['previouspurchases'] = 'Previous purchases';
$string['price'] = 'Price';
$string['print'] = 'Print';
$string['privacy:metadata:local_shopping_cart_credits'] = 'Shopping Cart Credits';
$string['privacy:metadata:local_shopping_cart_credits:balance'] = 'Balance after this booking.';
$string['privacy:metadata:local_shopping_cart_credits:credits'] = 'Credits.';
$string['privacy:metadata:local_shopping_cart_credits:currency'] = 'Currency in which it was paid.';
$string['privacy:metadata:local_shopping_cart_credits:timecreated'] = 'Time this entry was created.';
$string['privacy:metadata:local_shopping_cart_credits:timemodified'] = 'Time this entry was modified.';
$string['privacy:metadata:local_shopping_cart_credits:userid'] = 'Userid of the concerned user.';
$string['privacy:metadata:local_shopping_cart_credits:usermodified'] = 'The user who effected the transaction.';
$string['privacy:metadata:local_shopping_cart_guestusers'] = 'Tracks temporary guest checkout users until they are converted or deleted';
$string['privacy:metadata:local_shopping_cart_guestusers:timecreated'] = 'Timestamp when the guest user was created';
$string['privacy:metadata:local_shopping_cart_guestusers:userid'] = 'The ID of the temporary guest user';
$string['privacy:metadata:local_shopping_cart_history'] = 'Shopping Cart History';
$string['privacy:metadata:local_shopping_cart_history:annotiation'] = 'Annotation or OrderID.';
$string['privacy:metadata:local_shopping_cart_history:area'] = 'One component can provide different areas with independent ids.';
$string['privacy:metadata:local_shopping_cart_history:balance'] = 'Balance after this booking.';
$string['privacy:metadata:local_shopping_cart_history:canceluntil'] = 'Time until cancel.';
$string['privacy:metadata:local_shopping_cart_history:componentname'] = 'Component which provided the item.';
$string['privacy:metadata:local_shopping_cart_history:costcenter'] = 'The cost center of the bought item if provided by the item plugin.';
$string['privacy:metadata:local_shopping_cart_history:credits'] = 'Credits used for payment.';
$string['privacy:metadata:local_shopping_cart_history:currency'] = 'Currency in which it was paid.';
$string['privacy:metadata:local_shopping_cart_history:discount'] = 'Applied discount.';
$string['privacy:metadata:local_shopping_cart_history:fee'] = 'Fees are only saved during cancelation';
$string['privacy:metadata:local_shopping_cart_history:identifier'] = 'Identifier of the cart checkout process.';
$string['privacy:metadata:local_shopping_cart_history:invoiceid'] = 'Invoice ID from the invoicing platform';
$string['privacy:metadata:local_shopping_cart_history:itemid'] = 'Id of the item bought.';
$string['privacy:metadata:local_shopping_cart_history:itemname'] = 'Name of the item bought';
$string['privacy:metadata:local_shopping_cart_history:payment'] = 'Type of payment.';
$string['privacy:metadata:local_shopping_cart_history:paymentstatus'] = 'Was the transaction successful or not?';
$string['privacy:metadata:local_shopping_cart_history:price'] = 'Item price.';
$string['privacy:metadata:local_shopping_cart_history:serviceperiodend'] = 'The period over which an item is consumed';
$string['privacy:metadata:local_shopping_cart_history:serviceperiodstart'] = 'The period over which an item is consumed';
$string['privacy:metadata:local_shopping_cart_history:tax'] = 'Tax applied to this item';
$string['privacy:metadata:local_shopping_cart_history:taxcategory'] = 'Tax category defined for this item.';
$string['privacy:metadata:local_shopping_cart_history:taxpercentage'] = 'Tax applied to this item price in percent float';
$string['privacy:metadata:local_shopping_cart_history:timecreated'] = 'Time this entry was created.';
$string['privacy:metadata:local_shopping_cart_history:timemodified'] = 'Time this entry was modified.';
$string['privacy:metadata:local_shopping_cart_history:usecredit'] = 'Store if credits have been used for the payment of this item.';
$string['privacy:metadata:local_shopping_cart_history:userid'] = 'Userid of the user who optained something.';
$string['privacy:metadata:local_shopping_cart_history:usermodified'] = 'The user who effected the transaction.';
$string['privacy:metadata:local_shopping_cart_invoices'] = 'Table for issued invoices';
$string['privacy:metadata:local_shopping_cart_invoices:identifier'] = 'Reference to local_shopping_cart_ledger';
$string['privacy:metadata:local_shopping_cart_invoices:invoiceid'] = 'Invoice ID from the invoicing platform';
$string['privacy:metadata:local_shopping_cart_invoices:timecreated'] = 'Timestamp when the record was created';
$string['privacy:metadata:local_shopping_cart_ledger'] = 'This ledger only supports insert and works as a reliable record of all payments.';
$string['privacy:metadata:local_shopping_cart_ledger:accountid'] = 'Id of the moodle payment account used.';
$string['privacy:metadata:local_shopping_cart_ledger:annotation'] = 'Annotation or OrderID.';
$string['privacy:metadata:local_shopping_cart_ledger:area'] = 'One component can provide different areas with independent ids.';
$string['privacy:metadata:local_shopping_cart_ledger:canceluntil'] = 'The cancel until time';
$string['privacy:metadata:local_shopping_cart_ledger:componentname'] = 'Name of the component which provided the item, like mod_booking.';
$string['privacy:metadata:local_shopping_cart_ledger:costcenter'] = 'The cost center of the bought item if provided by the item plugin.';
$string['privacy:metadata:local_shopping_cart_ledger:credits'] = 'Credits used for payment.';
$string['privacy:metadata:local_shopping_cart_ledger:currency'] = 'Currency which was used to pay this item.';
$string['privacy:metadata:local_shopping_cart_ledger:discount'] = 'Given discount in absolute amount.';
$string['privacy:metadata:local_shopping_cart_ledger:fee'] = 'Fees are only saved during cancelation, when price goes back to the user, but a cancelation fee is kept.';
$string['privacy:metadata:local_shopping_cart_ledger:identifier'] = 'The identifier is used during checkout to identify a whole cart.';
$string['privacy:metadata:local_shopping_cart_ledger:itemid'] = 'Id of the bought item.';
$string['privacy:metadata:local_shopping_cart_ledger:itemname'] = 'Name of the item bought';
$string['privacy:metadata:local_shopping_cart_ledger:payment'] = 'The type of payment.';
$string['privacy:metadata:local_shopping_cart_ledger:paymentstatus'] = 'Was the transaction successful or not?';
$string['privacy:metadata:local_shopping_cart_ledger:price'] = 'The actually paid price of the item';
$string['privacy:metadata:local_shopping_cart_ledger:tax'] = 'Tax applied to this item';
$string['privacy:metadata:local_shopping_cart_ledger:taxcategory'] = 'Tax category defined for this item.';
$string['privacy:metadata:local_shopping_cart_ledger:taxpercentage'] = 'Tax applied to this item price in percent float';
$string['privacy:metadata:local_shopping_cart_ledger:timecreated'] = 'The time created';
$string['privacy:metadata:local_shopping_cart_ledger:timemodified'] = 'The time modified';
$string['privacy:metadata:local_shopping_cart_ledger:userid'] = 'Id of the user who bought the item.';
$string['privacy:metadata:local_shopping_cart_ledger:usermodified'] = 'Which user actually effectuated the transaction';
$string['privacy:metadata:local_shopping_cart_renewals'] = 'Recurring subscription payments collected by the payment provider.';
$string['privacy:metadata:local_shopping_cart_renewals:amount'] = 'The amount collected.';
$string['privacy:metadata:local_shopping_cart_renewals:identifier'] = 'The cart identifier of the original purchase.';
$string['privacy:metadata:local_shopping_cart_renewals:timecreated'] = 'When the payment was recorded.';
$string['privacy:metadata:local_shopping_cart_renewals:userid'] = 'The user whose subscription was renewed.';
$string['privacyheading'] = "Privacy settings";
$string['privacyheadingdescription'] = "Set behaviour related to the privacy settings in Moodle";
$string['prolongedpaymenttime'] = 'Extend reservation time after beginning of payment process';
$string['prolongedpaymenttime_desc'] = 'Do you want the items to remain in the cart and reserved for a certain duration when the payment process starts? Specify this reservation duration in minutes.';
$string['pt'] = "Portugal";
$string['purchasenamemore'] = '{$a->name} + {$a->more} more';
$string['rebooking'] = 'Rebooking';
$string['rebookingalert'] = "To rebook, add another course to your cart";
$string['rebookingcredit'] = 'Rebooking credit';
$string['rebookingfee'] = 'Rebooking fee';
$string['rebookingfee_desc'] = 'Rebooking fee for every rebooking.';
$string['rebookingheading'] = "Rebookings";
$string['rebookingheadingdescription'] = "Purchases can be rebooked under certain circumstances. This means that, for example, a purchased course is canceled. Instead of a credit, it is immediately rebooked to another course. No additional booking fee is charged. Any overpayments will be forfeited.";
$string['rebookingidentifier'] = 'Credit for rebooking with identifer {$a}';
$string['rebookingmaxnumber'] = "Maximum Number of Rebookings";
$string['rebookingmaxnumberdesc'] = "For example, only 3 rebookings are allowed within 100 days";
$string['rebookingnonewitemselected'] = "You have to choose at least one new item to allow rebooking.";
$string['rebookingperiod'] = "Rebooking Period";
$string['rebookingperioddesc'] = "The time during which the maximum number of rebookings can be restricted. Typically the duration of a semester. Value in days.";
$string['receipt'] = 'Receipt';
$string['receipt:bookingconfirmation'] = 'Booking confirmation';
$string['receipt:dayofweektime'] = 'Day & Time';
$string['receipt:location'] = 'Location';
$string['receipt:name'] = 'Name';
$string['receipt:price'] = 'Price';
$string['receipt:total'] = 'Total sum';
$string['receipt:transactionno'] = 'Transaction number';
$string['receipthtml'] = 'Put in template for receipt';
$string['receipthtml:description'] = 'You can use the following placeholders:
[[price]], [[credits]], [[fee]], [[discount]], [[pos]], [[name]], [[nritems]], [[location]], [[dayofweektime]], [[originalprice]], [[outstandingprice]] between [[items]] and [[/items]].
Before and afterwards you can also use [[sum]], [[semester]], [[semestername]], [[semestershort]], [[firstname]], [[lastname]], [[mail]], [[address]] (address in one line), [[addressbreaks]] (address in multiple lines)
[[date]], [[datetime]], [[invoice_number]] and [[order_number]] (outside of [[items]] tag).
Seller of the sale (empty without seller data): [[seller_name]], [[seller_address]], [[seller_vatid]], [[seller_vatnote]], [[seller_logo]], [[seller_color]], [[platform_note]], [[tax_note]] (small business or reverse charge note); cancellation invoices: [[original_invoice_number]].
Only use basic HTML supported by TCPDF';
$string['receipts'] = 'Receipts';
$string['refund_required'] = 'Refund required';
$string['refund_required_desc'] = 'The user with id {$a->userid} has to be paid back {$a->amount} {$a->currency} ({$a->reason}), because customer credits are disabled.';
$string['refunded'] = 'Refunded';
$string['refunds:amount'] = 'Amount';
$string['refunds:confirm'] = 'Refunded externally';
$string['refunds:intro'] = 'Money customers get back while customer credits are disabled. Online payments are refunded automatically to the original payment method; failed attempts are retried every hour. Payments the cart cannot refund (cash, cashier, other providers) or disputed payments have to be paid back outside the cart, e.g. by bank transfer: confirm them here once the money is sent.';
$string['refunds:item'] = 'Item';
$string['refunds:none'] = 'There are no open refunds.';
$string['refunds:notconfirmable'] = 'This refund cannot be confirmed: it is completed or still waiting for the payment provider.';
$string['refunds:note'] = 'Note';
$string['refunds:noteplaceholder'] = 'e.g. bank transfer reference';
$string['refunds:notretryable'] = 'Only failed refunds can be retried.';
$string['refunds:retry'] = 'Retry';
$string['refunds:status_external_confirmed'] = 'Refunded externally';
$string['refunds:status_external_pending'] = 'To be refunded externally';
$string['refunds:status_failed'] = 'Failed';
$string['refunds:status_pending'] = 'Waiting for the payment provider';
$string['refunds:status_requested'] = 'Requested';
$string['refunds:status_succeeded'] = 'Refunded';
$string['refunds:title'] = 'Open refunds';
$string['remainingcredit'] = 'Remaining credit:';
$string['remainingtotal'] = 'Price:';
$string['reminderdaysbefore'] = "Reminder x days before";
$string['reminderdaysbefore_desc'] = "X days before a payment is due, a reminder is shown to the concerned user on your site";
$string['reports'] = 'Reports';
$string['requireitemaccount'] = 'Require a payment account per item';
$string['requireitemaccount_desc'] = 'Items can only be added to the cart if they have their own, valid payment account. Without it they are refused instead of being paid through the default payment account. Use it when every item belongs to a seller with its own payment account (marketplace). Requires "Allow different payment account".';
$string['reservationuntil'] = 'Reservation until:';
$string['restart'] = 'Next customer';
$string['ro'] = "Romania";
$string['rounddiscounts'] = 'Round discounts';
$string['rounddiscounts_desc'] = 'Round discounts to full numbers (no decimals)';
$string['rounded'] = ' (Rounded)';
$string['roundrefundamount'] = 'Round the refund amount';
$string['roundrefundamount_desc'] = 'This option enables rounding the refund amount.';
$string['roundrefundamountenabledhint'] = 'The rounding of the refund amount is enabled. The refund amount will be rounded to the nearest integer value.';
$string['saveinvoicenumber'] = 'Just save invoice number';
$string['sch_bookingfee'] = 'Item-specific booking fee';
$string['sch_bookingfee_error'] = 'Enter a number greater than or equal to 0, or leave the field empty.';
$string['sch_bookingfee_help'] = 'Booking fee charged when this item is purchased. Leave empty to use the global booking fee settings. Enter 0 to charge no booking fee for this item. Note: If the booking fee is configured to be charged only once per user, users who already paid a booking fee will not be charged again.';
$string['sch_couponoptincodes'] = 'Opt-in coupons';
$string['sch_couponoptoutcodes'] = 'Opt-out coupons';
$string['sch_paymentaccountid'] = "Change the payment account";
$string['schistorysections'] = 'Use collapsible sections in shopping cart history';
$string['schistorysections_desc'] = 'Use this setting to structure your shopping cart history
(Shortcode [shoppingcarthistory]) into collapsoible sections. Select a starting month and an interval.
Example: Starting month: March, Interval: semi-annually => ... 03/2025-08/2025, 09/2025-02/2026 ...<br>
<span class="text-danger">Note: After activation, you need to <b>save and reload this page</b> so you can
set starting month and interval.</span>';
$string['schistorysectionsinterval'] = 'Interval';
$string['schistorysectionsintervalannually'] = 'Annually';
$string['schistorysectionsintervalmonthly'] = 'Monthly';
$string['schistorysectionsintervalquarterly'] = 'Quarterly';
$string['schistorysectionsintervalsemiannually'] = 'Semi-annually';
$string['schistorysectionssortbybookingcoursestarttime'] = 'Sorting dependent on actual start time of booking options';
$string['schistorysectionssortbybookingcoursestarttime_desc'] = 'As you have installed the Booking plugin,
you can make the sorting dependent on the actual start of booking options instead of the time when the item was booked.
This makes sense - for example - if you have structured your courses into semesters.';
$string['schistorysectionsstartingmonth'] = 'Starting month';
$string['schistoryshowcanceluntil'] = 'Show "cancel until" date';
$string['schistoryshowcanceluntil_desc'] = 'If enabled, the "cancel until" date will be displayed.';
$string['schistoryshowserviceperiod'] = 'Show service period in history';
$string['schistoryshowserviceperiod_desc'] = 'If enabled, the service period will be displayed.';
$string['se'] = "Sweden";
$string['searchforitem'] = 'Search for item...';
$string['selectuser'] = 'Select a user...';
$string['selectuserfirst'] = 'Select user first';
$string['sellerterms:open'] = 'Open on a separate page';
$string['sellerterms:read'] = 'Read the terms and conditions of {$a}';
$string['sendpaymentbutton'] = 'Checkout';
$string['serviceperiod'] = 'Service period';
$string['serviceperiodend'] = 'End of service period';
$string['serviceperiodstart'] = 'Start of service period';
$string['shopping_cart:canbuy'] = 'Can buy';
$string['shopping_cart:cansearchusers'] = 'Can search other users';
$string['shopping_cart:canseecartnavitem'] = 'See shopping cart navigation item';
$string['shopping_cart:canverifypayments'] = 'Can verify payments';
$string['shopping_cart:cashier'] = 'Is a cashier';
$string['shopping_cart:cashiermanualrebook'] = 'Can manually rebook users';
$string['shopping_cart:cashtransfer'] = 'Can transfer cash from one cashier to another';
$string['shopping_cart:changepaymentaccount'] = 'Can change the payment account of articles';
$string['shopping_cart:editcoupons'] = 'User has rights to manage coupons';
$string['shopping_cart:history'] = 'See History';
$string['shoppingcarthistory'] = 'All purchases of a given user';
$string['shortcode_warning_invalid_securitytoken'] = 'The shopping cart shortcode security token is invalid.';
$string['shortcode_warning_missing_securitytoken'] = 'This shopping cart shortcode requires a securitytoken parameter.';
$string['shortcodeschistorysettings'] = 'Shopping cart history settings';
$string['shortcodetoken'] = 'Shortcode security token';
$string['shortcodetoken_desc'] = 'Security token required for the embeddable cart shortcodes (cartbadge, cartcheckout). A random 8-character token is generated by default. Only shortcodes that pass the same token in the securitytoken parameter will render.';
$string['showcart'] = 'Show shopping cart';
$string['showcartwithcount'] = 'Show shopping cart, {$a} item(s)';
$string['showdailysums'] = '&sum; Show daily sums';
$string['showdailysumscurrentcashier'] = '&sum; Show daily sums of current cashier';
$string['showdescription'] = 'Show description';
$string['showdisabledcheckoutbutton'] = 'Show disabled checkout button';
$string['showextrareceiptstousers'] = "Show receipts for credit changes to users in their order history";
$string['showorderid'] = 'Show Order-ID...';
$string['showuseditems'] = "Show items that use that couppon code";
$string['showvatnrchecker'] = "Use VAT number";
$string['showvatnrcheckerdescription'] = "Activates input and verification of a VAT number before payment.";
$string['showwhereactive'] = 'Show where coupon can be used';
$string['si'] = "Slovenia";
$string['sk'] = "Slovakia";
$string['startdate'] = "Start date";
$string['startinvoicenumber'] = "Number to start the invoice numbers";
$string['startinvoicenumber_desc'] = "You can use prefixes, but there needs to be at number, which then will be increased";
$string['startinvoicingdate'] = 'Enter a date from which you want to start generating invoices';
$string['startinvoicingdatedesc'] = 'In order to prevent invoice creation from invoices in the past
 enter a UNIX timestamp for starting date to issue invoices. Get it from there: https://www.unixtimestamp.com/';
$string['subscriptionpaymentfailed'] = 'Subscription payment failed';
$string['subscriptionpaymentfailed_desc'] = 'The payment provider could not collect {$a->amount} {$a->currency} for the subscription of user {$a->userid} bought with identifier {$a->identifier}.';
$string['subscriptionrenewals:nogateway'] = 'Payment account {$a} has no enabled Stripe gateway with a secret key.';
$string['subscriptionrenewals:registerfailed'] = 'Stripe did not create the webhook endpoint: {$a}';
$string['subscriptionrenewed'] = 'Subscription payment collected';
$string['subscriptionrenewed_desc'] = 'The payment provider collected {$a->amount} {$a->currency} for the subscription of user {$a->userid} bought with identifier {$a->identifier}.';
$string['success'] = 'Success';
$string['task:createinvoice'] = 'Create invoice Task';
$string['task:createrenewalinvoice'] = 'Create invoice for a subscription renewal';
$string['task:deleteguestuser'] = 'Delete unconverted guest checkout user';
$string['task:deleteitem'] = 'Delete item from cart Task';
$string['taskprocessrefunds'] = 'Process open refunds';
$string['taxcategories'] = 'Tax categories and their tax percentage';
$string['taxcategories_desc'] = 'Tax categories per user-country and their tax percentage.';
$string['taxcategories_examples_button'] = '(Examples)';
$string['taxcategories_invalid'] = 'The given tax categories can not be parsed!';
$string['taxcategorieslocation'] = 'Tax categories of services on site';
$string['taxcategorieslocation_desc'] = 'Comma separated tax categories (e.g. <code>A,B</code>) of courses and events taking place on site. For sellers with an own tax profile they are always taxed with the rate of the seller country, also for businesses. Other sites are not affected.';
$string['taxcategoriesonline'] = 'Tax categories of online services';
$string['taxcategoriesonline_desc'] = 'Comma separated tax categories (e.g. <code>E</code>) of electronically supplied services. For sellers with an own tax profile, consumers in the EU pay the rate of their country (OSS); businesses in another EU country get reverse charge. Other sites are not affected.';
$string['taxnote:reversecharge'] = 'Reverse charge: the VAT is owed by the recipient of the service.';
$string['taxsettings'] = 'Shopping Cart Taxes';
$string['termsandconditions'] = "Terms & Conditions";
$string['termsandconditions:description'] = "You can link to your PDF. For localization of this field, use
 <a href='https://docs.moodle.org/402/en/Multi-language_content_filter' target='_blank'>Moodle multi-language filters</a>.";
$string['testing:description'] = 'Here you can test your shopping cart by adding test items to the cart.';
$string['testing:item'] = 'Test item';
$string['testing:title'] = 'Shopping cart demo';
$string['timebetweenpayments'] = 'Time Between Payments';
$string['timebetweenpayments_desc'] = 'The time between payments, usually 30 days.';
$string['timecreated'] = 'Created';
$string['timeleft'] = 'Shopping cart remaining time';
$string['timemodified'] = 'Completed';
$string['timesitem'] = ' x {$a}';
$string['titledailysums'] = 'Daily revenue';
$string['titledailysums:all'] = 'All revenues';
$string['titledailysums:current'] = 'Current cashier';
$string['titledailysums:total'] = 'Total revenue';
$string['titledailysums:totalcash'] = 'Total cash revenue';
$string['tocheckout'] = 'To checkout';
$string['tocheckoutitem'] = 'To checkout, {$a} is in the shopping cart';
$string['token'] = 'Token';
$string['tokendesc'] = 'Enter your authentication token. For ERPNext use &lt;api_key&gt;:&lt;api_secret&gt;';
$string['total'] = 'Total:';
$string['total_gross'] = 'Total Gross:';
$string['total_net'] = 'Total Net:';
$string['uniqueidentifier'] = 'Unique id';
$string['uniqueidentifier_desc'] = 'Define the starting id, if you want. If you set this value to 10000000 the first purchase will have the id 10000001. If you set the value, the max number of digits will be defined as well. If you set it to 1, you can only have 9 purchases.';
$string['unknown'] = ' - method unknown';
$string['usecredit'] = 'Use credit:';
$string['useinstallments'] = "Use installment payments";
$string['user'] = 'User...';
$string['useraddeditem'] = 'User with the userid {$a->userid} added item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid}';
$string['userboughtitem'] = 'User with the userid {$a->userid} bought item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid}';
$string['userdeleteditem'] = 'User with the userid {$a->userid} deleted item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid}';
$string['userduplicatepurchase'] = 'User with the userid {$a->userid} paid for item {$a->itemid} {$a->component} of order {$a->identifier} for the user with the id {$a->relateduserid}, who already owns it. The amount was credited.';
$string['userid'] = 'Userid';
$string['userinfocard'] = 'Show user information';
$string['usermodified'] = 'Modified by';
$string['usernotboughtitem'] = 'User with the userid {$a->userid} could not buy item {$a->itemid} {$a->component} for the user with the id {$a->relateduserid}';
$string['usevatnr'] = "Enter VAT number";
$string['vatnrcheckerheading'] = "Check VAT number";
$string['vatnrcheckerheadingdescription'] = "A VAT number can be entered and checked before payment";
$string['vatnrerrorfeedback'] = 'VAT number is invalid!';
$string['vatnrerrorownvatnr'] = 'You cannot use the VAT number of this site\'s operator.';
$string['vatnrfeedbackmandatory'] = 'VAT number is mandatory!';
$string['vatnrfeedbackoptional'] = 'VAT number is optional';
$string['vatnrnoneufeedback'] = 'Non-European selected — no VAT number check is performed.';
$string['vatnrvalidationfeedback'] = 'VAT number was successfully validated';
$string['vatnrverificationinprogress'] = 'Checking VAT number...';
$string['vatnumbervoluntarily'] = 'I have a valid VAT number.';
$string['verify'] = "Verify validity of VAT number";
$string['wronginputvalue'] = 'The provided input value is invalid.';
$string['xi'] = "Northern Ireland";
$string['youcancanceluntil'] = 'You can cancel until {$a}.';
$string['youcannotcancelanymore'] = 'No cancelation possible.';
$string['yourcart'] = 'Your shopping cart';
