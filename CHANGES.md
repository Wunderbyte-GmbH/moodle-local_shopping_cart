* New feature: Terms and conditions of the seller in the checkout. The new hook seller_terms lets another plugin (e.g. a marketplace) give the terms of the seller of the cart. The checkout shows them with their own checkbox, also when the terms of the site are switched off, and an order cannot be paid before the box is ticked; this is checked on the server too. The tick is void when the seller changes the text or the cart gets another seller. The payment button then reads "Order with obligation to pay" if there is something to pay. The new hook seller_terms_accepted tells which terms were accepted for which order. Without a plugin that answers the hook nothing changes.
* Bugfix: Guest checkout: converting a temporary guest account failed with "The given username contains invalid characters" when the e-mail address held capital letters or characters that are not allowed in a username (for example "+"). The username is now built from the cleaned, lower-case address; the e-mail address itself is stored unchanged.
* Test: The new PHPUnit test upgrade_schema_test compares db/install.xml with db/upgrade.php: every table and every field that is not part of the last release (the git tag with the highest plugin version) has to appear in an upgrade step that is not part of that release either. A table that is only added to install.xml exists on new installations, but not on upgraded sites. The check against the release needs the git tags and is skipped without them.
* Test: The upgrade from version 2.2.3 is tested (upgrade_marketplace_steps_test). The test puts the tables back to the state of 2.2.3, runs the upgrade steps 2026122200, 2026122201 and 2026122202 and compares the result with db/install.xml: tables, fields and indexes have to be the same as on a new installation. A second case runs the steps on a site that already has the new tables and fields, as sites that used a development version do.

## Version 2.3.0 (2026122202)
* New feature: Selling for several sellers on one site (marketplace). Hooks let another plugin fix the payment account and the cost center of an item, check the payment account of an item, give seller name, legal data and tax profile for receipts, number invoices per cost center, decide whether a purchase can be cancelled and whether a booking fee applies, and refund through the payment gateway. Without a plugin that answers the hooks nothing changes.
* New feature: Setting "requireitemaccount": an item without a payment account cannot be put into the cart. Off by default.
* New feature: Setting "disablecredits": cancellations are paid back to the original payment method through the gateway instead of as credit; the page "Open refunds" (refunds.php) lists refunds to confirm or retry. Off by default.
* New feature: Invoice numbers per cost center with their own prefix and sequence, and cancellation invoices that name the original invoice. Setting "invoicenumbercostcenters".
* New feature: Coupons of a seller: a coupon can belong to a cost center and then only reduces items of this cost center; the same code can exist once per cost center.
* New feature: Tax per seller: tax categories for on-site and online items and the tax profile of the seller.
* Improvement: Stripe Checkout shows the name of the first item of the cart (and how many more follow) instead of a technical reference. Needs paygw_stripe with the hook purchase_description (2026122200).
* Improvement: Receipt placeholders [[seller_name]], [[seller_address]], [[tax_note]] and [[original_invoice_number]].
* Improvement: Cashier's desk (cashier.php): a warning says when the plugin filter_shortcodes is installed, but not enabled. The section "Add text for cashier section" then shows its shortcode as text instead of the list of the items to sell. The filter has to be "On" in "Manage filters" ("Off, but available" is not enough, as the cashier's desk is no course); admins get a link to this page in the warning.
* Improvement: Cashier's desk (cashier.php): the setting "Add text for cashier section" (additonalcashiersection) has the default "[allbookingoptions search=1 sort=1 filter=1 all=1]" instead of "..", and a value without a valid shortcode falls back to it. The section lists what a cashier can sell, and this list is made by a shortcode (e.g. [allbookingoptions ...], [courselist ...]). When the stored value contains no shortcode that is known on the site (empty, text only, mistyped, also the former default ".."), the cashier's desk shows the default and a warning that the value of the setting is invalid, with a link to the setting. When the plugin filter_shortcodes is not installed, a warning says so, for admins with a link to the plugin at marketplace.moodle.com. The setting was also defined twice in the settings page, it is defined once now.
* Bugfix: The upgrade steps of the marketplace payments run on sites that already have version 2.2.3 (they were numbered below it).
* Bugfix: Cashier's desk (cashier.php): the blue title line shows the name of the selected user above the e-mail address. It only showed the e-mail address: the heading used a value that was never filled, so it stayed empty. The name follows the site setting "Full name format".
* Test: Cashier's desk: with the filter filter_shortcodes disabled or "Off, but available" the warning names the filter that is not enabled, links to "Manage filters" for admins only and comes before the warning of an invalid value (cashier_section_test).
* Test: Cashier's desk: the data of the page contains the full name of the selected user and the template shows it as heading above the e-mail address (cashier_title_test).
* Test: Cashier's desk: a value of additonalcashiersection without a valid shortcode (empty, text only, unknown shortcode, the former default) falls back to the default with a warning that links to the setting, a value with a known shortcode is kept; without filter_shortcodes the warning names the missing plugin and links to it for admins only (cashier_section_test).

## Version 2.2.3 (2026120900)
* Improvement: The callback allowed_to_cancel of the service provider interface also receives the buyer (userid) and the purchase identifier of a history record, so a plugin can decide for exactly this purchase; a user can buy the same item more than once. Both are 0 when the item is not a history record. Providers with the old two parameters keep working, because PHP ignores the extra arguments. Needed by mod_booking, where a client must not cancel a slot purchase with a locked slot. (Wunderbyte-GmbH/moodle-mod_booking#1686)
* Improvement: The shortcodes name the cashier capability to the helper of local_wunderbyte_table that reads the id of another user from the url, so only cashiers can open the cart or the history of another user through the url parameter.
* Improvement: Code style for moodle-cs 3.9 (PHP_CodeSniffer 4); no change in behaviour.
* Improvement: Requires local_wunderbyte_table 3.4.0 (2026120900).
* Bugfix: Security: the web services of the cart work on the cart and the history of another user only for a cashier. Several AJAX web services took a user id from the client and treated only 0 (own cart) and negative ids (cashier) specially, so any positive id was used as it was: a logged-in user without the cashier capability could read, fill and empty the cart of another user (get_shopping_cart_items, add_item, delete_item, delete_all_items_from_cart), pay it with the credit of that user (confirm_cash_payment) and read their purchases (get_history_item, get_quota_consumed). The new shopping_cart::get_userid_for_webservice() resolves the user id of every web service of the cart: 0 or the own id is the logged-in user, a negative id is the user the cashier buys for, and the id of another user needs the cashier capability, otherwise a required_capability_exception is thrown. The web services which already had a check use the same function; delete_all_items_from_cart, get_history_items and get_price refuse another id instead of silently using the own one. Reported by an external security researcher through the coordinated vulnerability disclosure program of VulnCheck (VC-CVD-02524).
* Bugfix: The clean-up task of an expired cart item (delete_item_task) unloads this item, whatever its area. It was planned with the area "option" for every item, so for an item of another area it removed nothing and unloaded the item "option" with the same id instead. In mod_booking, a subbooking alone in the cart (e.g. paid additional persons of a free booking option) was never unloaded after the cart expired without payment, so the persons stayed reserved and kept their places.
* Bugfix: The shopping cart tells screen readers how much time is left. A new polite status region says when 5 minutes and 1 minute are left and when the time has run out and the items were removed; before, the countdown was not announced and the items disappeared without a message. The visible countdown is unchanged. New strings cartexpiresinminutes, cartexpiresinoneminute and cartexpired. (accessibility re-audit, point 83)
* Bugfix: The "Previous purchases" tab on the cart page no longer fails with "Invalid response value detected". The web service reload_history returned moodle_url objects for the cancel confirmation link and the installment receipt links instead of strings, the rounding flags as false instead of 0 or 1 with "Round discounts" off, and no currency when no global currency is configured. (Wunderbyte-GmbH/moodle-mod_booking#1686)
* Bugfix: The "Previous purchases" tab on the cart page shows the same details as My bookings: purchase date, service period, the "cancel until" hint, partial refunds and openable sections. Moodle drops every value of a web service answer that is not declared, and reload_history did not declare these values; with sections on, all sections had the same id and could not be opened. get_history_items declares the values as optional, so its own answer does not change. (Wunderbyte-GmbH/moodle-mod_booking#1686)
* Bugfix: The cancel dialog of a purchase no longer shows a rounded credit, e.g. "0.00 (Rounded)" instead of 0.02, when "Round the refund amount" is off. The flag came back as 0, was stored as the string "0" in the dataset of the button and "0" is true in JavaScript. Only the text was wrong, the server calculated the real credit. Both rounding flags are now always set. (Wunderbyte-GmbH/moodle-mod_booking#1686)
* Test: New PHPUnit tests webservice_userid_access_test (every web service with a user id for a user without the cashier capability, the own cart with 0, the own id and -1, and the cashier with the id of the user, -1 and _buyforuser_, including the payment at the cashier), delete_item_task_area_test, shortcodes_actforuser_test and new cases in shopping_cart_buy_and_cancel_test (reload_history passes the check with a cancelled purchase and rounding off, the details survive the check with a partial refund and sections on, get_history_item returns the rounding flags as set). New Behat test shopping_cart_time_status.feature.

## Version 2.2.2 (2026112000)
* New feature: The cancellation deadline of existing purchases can be extended. The deadline is stored with every purchase at checkout and is the only one checked on cancelling, so a plugin that changed the deadline of its item afterwards could not pass it on to users who had already bought. The new method shopping_cart_history::extend_canceluntil_for_item() writes a new deadline to the paid and pending purchases of an item. It requires the capability local/shopping_cart:cashier, only ever extends (purchases with a later deadline or without a deadline are left alone) and does not touch canceled or aborted purchases or the ledger. Every changed purchase is logged with the new event "Cancellation deadline of a purchase changed" (canceluntil_changed), which names the user who changed it, the buyer, the old and the new deadline. mod_booking uses this for the new checkbox "Also apply to existing purchases" of a booking option.
* Test: PHPUnit test extend_canceluntil_test (only paid and pending purchases of the item with an earlier deadline are changed, removing the deadline, one log entry per changed purchase, cashier capability required).
* Test: The new PHPUnit test upgrade_savepoints_test checks the version numbers in db/upgrade.php: every step ends with the savepoint of its own number and the numbers only go up, the highest step is not above the plugin version, and steps that are not part of the last release (the git tag with the highest plugin version) have a number above it. The last check needs the git tags and is skipped without them.

## Version 2.2.1 (2026111600)
* Bugfix: ERPNext invoices are marked as paid again. The payment was booked to a fixed account name that no longer exists in ERPNext, so every Payment Entry failed and the invoices stayed unpaid; invoices in a foreign currency could not be paid at all. The Payment Entry is now built by ERPNext itself, so amounts and exchange rates are right for any currency, and it is booked to the account of the new setting "ERPNext payment account" (erpnextpaymentaccount, default "2820 - Stripe - WB"; empty uses the default bank account of the ERPNext company).
* Bugfix: The invoice tasks are safe to retry. A retry of the cart invoice task reuses the invoice of the first attempt and only submits and pays it, where a failed payment used to create a new invoice on every retry. A failed payment of an injected invoice (subscription renewal) is reported and retried instead of being logged and dropped, and a draft reused by a retry is paid as well. Lookups no longer turn a network error into "does not exist", which could create duplicate invoices, customers and addresses, and a lock prevents parallel runs.
* Bugfix: The service period of a renewal invoice ends the day before the next period starts. The period end of the payment provider is the start of the next period, so a yearly renewal from 10.10.2025 was invoiced until 10.10.2026 instead of 09.10.2026 (monthly: 06.11. - 06.12. instead of 05.12.).
* Improvement: ERPNext errors keep the HTTP status, the cURL error, the ERPNext message or response body, the URL and the request payload, and every failed attempt is logged with the new event "Invoice creation failed" (invoice_creation_failed), so a failed invoice can be diagnosed from the logs.
* Improvement: Added support for Moodle 5.3: the supported range in version.php is now 4.5 to 5.3, and the automated tests (PHPUnit, Behat, code checks) also run against Moodle 5.3.
* Test: PHPUnit tests cover the ERPNext payment entry, the retry of the invoice tasks and the end of the service period of renewal invoices.

## Version 2.2.0 (2026110500)
* Bugfix: A page that embeds the purchase history via shortcode (for example mod_booking's "My bookings" page with the setting "Display shopping cart history") no longer crashes with "Cannot call moodle_page::add_body_class after output has been started" when no payment account is configured in the shopping cart settings. Without an account, the history tried to render an error page of its own although the page had already started. The history now throws instead once output has started, and the shortcode shows admins a notification with the link to the payment accounts while all other users just see the page without the history. A PHPUnit test covers both cases.

## Version 2.1.9 (2026110300)
* Bugfix: The upgrade no longer stops with "Table local_shopping_cart_coupons does not exist" on a site that never got the coupon and guest tables (a plugin version above 2026073001 that skipped their creation step). The step 2026082700 now creates the tables first, idempotently, before it widens discountpercentage. (Wunderbyte-GmbH/moodle-local_shopping_cart#204)
* Bugfix: Invoices in a foreign currency are booked to the company's receivable account in that currency. ERPNext books a Sales Invoice to the company's default receivable account, which is in the company currency, and rejects an invoice in another currency against it (ValidationError), so the invoice task kept retrying. Without a receivable account in the invoice currency the invoice stops with a clear message instead of retrying.
* Bugfix: The service period of an ERPNext invoice is sent in the standard Sales Invoice fields from_date / to_date, which the e-invoice uses and which an ERPNext instance can require; the custom fields from / to are still filled for installations that read them.
* Improvement: The ERPNext error message is kept instead of only the error type, so a rejected Sales Invoice can be diagnosed from the task log.
* Improvement: Injected invoices can stay drafts, and a retry reuses an existing draft instead of creating a second invoice.
* Test: The checkout Behat scenario addresses the checkout grid, the gateway-without-status-check test is skipped where paygw_aau is absent, the guest checkout catch-all test covers the core router, API, lib shim and report paths, the guest checkout test resets the cart caches first, and the history list read budget leaves the payment gateway lookups out. (Wunderbyte-GmbH/moodle-local_shopping_cart#206, #213, #217, #218)

## Version 2.1.8 (2026110200)
* Improvement: The daily sums (cash journal) state clearly that the selected minutes count up to their 59th second. The "To" field of the period selector has a help button explaining that a query until 14:30 covers all bookings up to and including 14:30:59. The heading of the daily sums PDF carries the same note next to the date - "up to and including 23:59:59" for a whole day, "selected minutes each up to the 59th second" for any other period - and the [[date]] placeholder of the PDF template (dailysumspdfhtml) contains it as well. (Wunderbyte-GmbH/moodle-local_shopping_cart#220)

## Version 2.1.7 (2026102200)
* Bugfix: The daily sums always use the timezone of the server, no matter which timezone the cashier has set. The default period (today 00:00 - 23:59), the "from - to" date selectors, the period label above the sums, the [[date]] placeholder and the file name of the PDF were built in the timezone of the user, so a cashier in another timezone got a different day than the cash journal of the site.
* Bugfix: Validation errors of the period selector of the daily sums are shown. The form was displayed before it was processed, so a "To" before "From" was rejected without any message and the report silently fell back to the default period. The form is now processed first, the error appears on the "To" field and the form stays open after a submission, also when it was not valid. A PHPUnit test covers the server timezone, the validation and the inclusive boundaries of the period (the end minute is included up to its 59th second, the second after it is not).
* Bugfix: Deleting the address selected in the checkout no longer breaks the checkout. A user who selected an address in the addresses step and then deleted exactly that address got a database error on the checkout page until the caches were purged, because the deleted id lived on in the cartstore cache (address_billing / taxcountrycode) and in the checkout manager cache (selection and validity of the addresses step). Ids that no longer resolve are now dropped from both caches when an address is deleted or edited and before the checkout page or the embedded checkout is built; the addresses step is re-evaluated, so the user cannot proceed to payment with a deleted address, and the tax country follows an edited billing address. The request cache of addresses is reset after every write, so the same request never serves an address that was just deleted, and deleting an address that is already gone (double click) is no longer an error.
* Bugfix: A second delivery of the same order does not book the used credits twice. A payment gateway may deliver the same order more than once (webhook plus return url, retries); when every history record of the identifier is already confirmed, confirm_payment() now returns success with the current balance without touching the ledger or the credits of the user, so the ledger line "credits used" exists exactly once per checkout.
* Improvement: Moodle 5.3 compatibility. The web services use the core_external\* classes instead of the deprecated global external_* classes (MDL-81225), and the guest checkout and the checkout price modifier use \core\user::create_user(), update_user() and get_users_by_id() where they exist, with a fallback to the deprecated user/lib.php functions on Moodle 4.5 - 5.2 (MDL-82650).
* Test: Two cases pin the bound of the payment hold: a provider that never resolves its order holds the item only until the 24 hour check window has closed, and an open order of a gateway without a status check (paygw_aau) never delays the release; the latter is skipped when paygw_aau is not installed. The checkout Behat scenario looks for the removed item in the checkout grid. (Wunderbyte-GmbH/moodle-local_shopping_cart#213)

## Version 2.1.6 (2026101900)
* Improvement: The daily sums in the cash report (cash journal) can be generated for a period instead of a single day. The date selector above the daily sums is now a "from - to" selector with time of day; today from 00:00 to 23:59 stays the default, so the report looks as before until another period is chosen. The daily sums, the PDF (daily_sums_pdf.php?from=&to=) and the table filter below use the chosen period; a period that is not exactly one day is shown and printed as "from - to" with the time, the PDF is then named daily_sums_<from>_<to>.pdf. The [[date]] placeholder of the PDF template contains the day or the period.

## Version 2.1.6 (2026092203)
* Bugfix: Removing an item from the cart by hand always works again. The hold introduced for running payments treated every open order of the user as a running payment, without a time limit and without asking the provider, so every user who had ever closed a payment window could not remove anything from the cart any more and the expiration clean-up kept the cart forever. The hold now only delays the automatic release (expiration clean-up, ad hoc task, which queues itself again), exists only for gateways with a status check (payone, mpay24, qenta, saferpay, unigraz, payunity - not stripe or PayPal), and only while the provider, asked live, has not resolved an open order of the last 24 hours. (Wunderbyte-GmbH/moodle-local_shopping_cart#213)

## Version 2.1.6 (2026092202)
* Bugfix: Items can be removed from the cart on the checkout page again for users with a purchase history. The shistory module in amd/build was stale (built from a source without initLazyHistory(), which the lazily loaded history of #204 needs), so the footer script threw and the cart buttons were never initialised for those users. The module is rebuilt from the current source; a PHPUnit test now compares the exports of every amd/src module with its build, and a Behat scenario removes an item as a user who has bought before. (Wunderbyte-GmbH/moodle-local_shopping_cart#213)

## Version 2.1.6 (2026092201)
* Bugfix: A duplicate purchase is credited instead of selling the item twice. A user can have several checkouts of the same cart open (one identifier per call of checkout.php); when two of them are paid, the component delivered only once and the second, empty delivery was booked as a regular sale. The cart now asks the component through the optional callback delivery_was_already_owned() whether anything reached the user: an item they already owned keeps its ledger row, its history entry is canceled and the amount comes back as credit; the order is still confirmed and the new duplicate_purchase event announces it. Components without the callback keep the behaviour they had. (Wunderbyte-GmbH/moodle-local_shopping_cart#212)
* Bugfix: Every paid item of an order is booked, even when one of them fails. confirm_payment() kept one success flag for the whole item loop, so after the first undeliverable item the following ones got neither their history success nor their ledger row while the money had arrived. The delivery result is now kept per item, every paid item gets its ledger row, an undeliverable item is marked as canceled and given back as credit, item_bought is only triggered once the component has really delivered, and an order delivered twice is booked once. An order with one undeliverable item still counts as a finished checkout.
* Improvement: The reservation is held until the payment provider has answered. A new openorders helper asks the open order tables of the installed payment gateways whether a payment of the user is still pending; while that is the case neither the expiration clean-up nor the user releases the seat.
* Bugfix: The prolonged payment time is persisted so it really holds the cart. The prolonged expiration only reached the cart cache and the ad hoc tasks; a lost cache or a cart rebuilt from the database brought the old expiration back and emptied the cart in the middle of a running payment. cartstore::set_expiration() now writes it to the reservation, the running checkout's reservation is found again when the cache is gone, and a later expiration time does not make it a different cart any more.

## Version 2.1.6 (2026092200)
* New feature: Recurring subscription payments — the cart records every renewal the payment provider collects for a subscription bought through the cart, on its own Stripe webhook endpoint (one per payment account, registered with cli/register_stripe_webhook.php). A renewal becomes a ledger entry per item with the payment method "Subscription renewal", a row in local_shopping_cart_renewals, the events subscription_renewed / subscription_payment_failed and, with ERPNext configured, an invoice with a booked payment entry that carries the provider's invoice id as reference. The first payment stays with the checkout. Off by default (enablesubscriptionrenewals).
* Bugfix: The service period of an ERPNext invoice is sent as from_date / to_date; the fields from / to were ignored by ERPNext.

## Version 2.1.5 (2026091801)
* New feature: Guest checkout — anonymous visitors can complete a purchase without creating an account themselves. A guest user is created on configured pages and cleaned up again when the cart was never paid, and the checkout offers a login panel so an existing account can take the cart over. The auto-create never captures the login, auth and admin areas, the catch-all pattern is limited to the front page, the dashboard and activity pages, and it does not run on cookie-less scripts such as theme/styles.php. (Wunderbyte-GmbH/moodle-local_shopping_cart#187, #197, #193, #203)
* New feature: The checkout page is built from dynamic forms — addresses, VAT number and terms and conditions are forms of their own instead of hand-built templates, and the page data is assembled in one place, so the embedded checkout shows the same content as the page. The tabs carry the Bootstrap 4 toggle attributes, so they keep working on Moodle 4.5. (Wunderbyte-GmbH/moodle-local_shopping_cart#187)
* New feature: Coupons — a coupon manager creates codes with a percentage or an absolute discount, a validity period and per-item opt-in or opt-out. A coupon limits how often it may be used in total and per user, and defines whether a use counts per checkout or per discounted item. Uses are counted in the ledger, where a coupon is recorded only on the items whose price it reduced, and a cancelled purchase gives its usage back. The booking fee is never discounted, an absolute coupon never gives away more than its value (with rounded discounts the per item share is floored, what does not fit the precision expires), and only an explicit apply changes the coupon in the browser. (Wunderbyte-GmbH/moodle-local_shopping_cart#176)
* New feature: Item-specific booking fee — with allowcustombookingfee an item can carry its own fee; the highest fee of the items in the cart wins. (Wunderbyte-GmbH/moodle-local_shopping_cart#176)
* New feature: Partial refunds — a component can refund part of a paid item as credit without cancelling the purchase, with its own ledger entry and receipt. Payments based on subscriptions can be cancelled through an event. (Wunderbyte-GmbH/moodle-local_shopping_cart#176)
* New feature: Embeddable cart views — the cart badge and the checkout are available as embed views and as the shortcodes cartbadge and cartcheckout, kept in sync across open views. (Wunderbyte-GmbH/moodle-local_shopping_cart#195)
* Improvement: The VAT step offers a non-European option without a VAT number check, and Great Britain is treated as an export destination in the tax logic. (Wunderbyte-GmbH/moodle-local_shopping_cart#198, #199)
* Improvement: The purchase history does not slow the checkout page down any more: it is loaded when the user opens the tab and fetched in two queries for the whole list. The cart history is written under the identifier of the cart, not under the one left on its items by an earlier checkout. (Wunderbyte-GmbH/moodle-local_shopping_cart#204, #207)
* Improvement: Smaller fixes and clean-up around the cash report, the installments table, the privacy provider, the caches and the PRO licence check, plus a test that guards against exit() and die() in library code.
* Documentation: The limited multi-currency support, including the currency of absolute coupons, is documented in docs/user/currencies.md. (Wunderbyte-GmbH/moodle-local_shopping_cart#208)

## Version 2.1.3 (2026081805)
* Bugfix: The shopping cart history is stored under the identifier of the cart, not under the one left on its items by an earlier checkout. write_to_db() recurses per item and took the identifier from the item, so a checkout which had been given a fresh identifier wrote its history where the previous one already had rows - the duplicate check then skipped the insert and the cart being paid ended up with no history at all. The payment gateway and deliver_order() look that cart up by its own identifier, found nothing, and a captured payment delivered nothing while the buyer was shown a success message. Reproduced in the interface: checkout in one tab without opening the payment modal, change the cart in a second tab and open the modal there, then open the modal in the first tab. (Wunderbyte-GmbH/moodle-local_shopping_cart#207)
* Improvement: Only payments started within the last 24 hours are completed automatically on checkout, down from 48 hours. (Wunderbyte-GmbH/moodle-local_shopping_cart#209)
* New feature: A site setting switches off the automatic completion of ongoing payments when the checkout page is opened. It is on by default. With it, gateways that support it are asked whether a pending payment of the user has been completed meanwhile; switching it off spares the payment provider those requests, and pending payments are then completed through the return url and the purchase notification only. (Wunderbyte-GmbH/moodle-local_shopping_cart#209)

## Version 2.1.3 (2026081804)
* Improvement: The purchase history list does not query the database per entry any more. Installment receipts and cancellation confirmations are fetched for the whole list in two queries, allowed_to_cancel() is handed the record the caller already holds instead of reading the same row again, and the rebooking count is determined once per user. Building the list for 50 entries went from 109 to 10 database reads and no longer grows with the number of entries, which is what made checkout.php and /my/ slow for users with many purchases (about 35 ms per entry, measured 396 ms at 7 entries against 4.016 ms at 106). (Wunderbyte-GmbH/moodle-local_shopping_cart#204)

## Version 2.1.3 (2026081802)
* Improvement: delete_item_task no longer calls the deprecated mod_booking bookforuser session cache setter - the acting user is resolved request-bound by mod_booking itself now. Requires a mod_booking version without the bookforuser session cache.

* New feature: Receipts / invoices (receipthtml, extrareceiptshtml, cancelconfirmationshtml) and the daily sums PDF (dailysumspdfhtml) can be generated as PDF/A-2b (archivable) - switched on with the setting "Create PDF/A-2b compliant PDFs" of the Wunderbyte Table plugin (local_wunderbyte_table/pdfaenabled, off by default): all fonts are embedded (Helvetica/Times/Courier in templates are mapped to FreeSans/FreeSerif/FreeMono), CMYK images are converted to RGB, images referenced by URL are downloaded by the server (Moodle's cURL security settings apply) and left out when they cannot be loaded. When the setting is off the PDFs are generated exactly as before. Failures during invoice file creation at checkout are now reported via debugging() instead of being swallowed silently. Requires local_wunderbyte_table 3.3.2 (2026081800).

## Version 2.1.3 (2026081700)
* New feature: Introduce new place holder [[datetime]] for invoices (can be added in setting 'receipthtml') to show date and time of when a user has booked something.
* Improvement: Add support for Moodle 5.2.

## Version 2.1.2 (2026073000)
* Improvement: Improve accessibility of adding items to cart.
* Improvement: Accessibility improvements for shopping cart.
* Improvement: Improve accessibility of checkout workflow and of shopping cart history shortcode.
* Improvement: Change backtohome button to btn-primary for accessibility.
* Improvement: Add indexes on userid/identifier to the local_shopping_cart_reserv table.
  The reservation cleanup query (DELETE ... WHERE userid = ? AND identifier IS NULL) runs on every cart interaction and was doing full table scans, making it the single biggest DB time consumer under load.
* Bugfix: Fix icons - use nested <i> Tags instead of adding fontawesome classes to the buttons.

## Version 2.1.1 (2026071500)
* Bugfix: On checkout.php the cent amounts of prices were cut off (e.g. 42,50 displayed as 42,00) for languages with a decimal comma (e.g. German): convert_prices_to_number_format ran twice (once in checkout::prepare_checkout, once in checkout.php) and the second pass truncated the already localized string "42,50" at the comma via its (float) cast. The same double conversion hit the credit on the cashier and receipt pages. Prices are now parsed back with unformat_float, making the conversion idempotent.
* Improvement: Display the cart navigation item by default only to authenticated users with the canseecartnavitem capability.
* Bugfix: Fix cart init on cashier and checkout page, so the item buttons (increase/decrease/delete) keep working when the navbar cart is not displayed.

## Version 2.1.0 (2026070300)
* Bugfix: The cashier cart display was never refreshed for users with a child language pack (e.g. de_gs): Intl.NumberFormat threw "Invalid language tag" and aborted every cart re-render (add to cart via booking modal, +/- item count, delete item - all required a manual page reload). Moodle language codes are now resolved to valid BCP 47 locales with fallback to the primary language (de_gs -> de-gs -> de).
* Improvement: If optional VAT number is clicked it gets mandatory.

## Version 2.0.9 (2026060300)
* Improvement: Add Apple Pay (AP) and Google Pay (GP).
* Improvement: Detailed user feedback for vat checker.
* Bugfix: Persists checkbox of voluntarily vat number.
* Bugfix: Prevent usage of bfcache to avoid doublebookings.
* Bugfix: Also prevent bfcache with JS.
* Bugfix: Before checkout, make sure identifier has items in shopping cart history.

## Version 2.0.8 (2026043000)
* Improvement: Improved vat gb checker.
* Improvement: Disallow buying with system vat number.
* Improvement: replaced modal factory with core modal (for Moodle 5.2 compatibility).
* Improvement: add UK back to the VAT Number helper.
* Bugfix: Add missing default for roundrefundamount.

## Version 2.0.7 (2026032600)
* New feature: Show canceluntil in shopping cart history.
* Improvement: Get rid of legacy code for moodleversionminfourtwo CSS stylings.
* Improvement: Show count label so we can reset filters in cash report.
* Bugfix: Do not load any deleted, suspended or unconfirmed users.
* Bugfix: Fix several bugs with cancelation fee (also fixed rounding issues).
* Bugfix: Fix broken export of filtered cash report if setting 'downloadcashreportlimit' is applied.

## Version 2.0.6 (2026030200)
* Bugfix: Make sure most recent history item actually returns most recent history item.
* Improvement: Better error message when no account is present.
* Bugfix: Blank paymentprovider list.

## Version 2.0.5 (2026022500)
* Improvement: Add security to increase and decrease items.
* Improvement: Only cashiers can search_users.
* Improvement: Fix wrong language string.
* Improvement: Add cashier to fulltextsearch.
* Bugfix: Fix problem with collapsible sections in shopping cart history shortcode [shoppingcarthistory].
* Bugfix: Don't allow deleting of other addresses.
* Bugfix: Fix logic problem when fetching history items.
* Bugfix: Verify paymentgateway string.
* Bugfix: Make sure we use component and area in combination with itemid.

## Version 2.0.4 (2026021000)
* Improvement: The new option 'Round the refund values' has been added to the settings.
* Improvement: Show if final value to refund is rounded based on 'roundrefundamount' settings.
* Improvement: Add a hint which makes user aware when rounding the refund amount is enabled.
* Improvement: Put the interface names in alphabetical order.
* Bugfix: Add area to the query condition to prevent fetching multiple records.
* Test: Fixed Behat test based on new logic.
* Test: Update the Behat tests to reflect the changes related to rounding the refund value.

## Version 2.0.3 (2026020500)
* Bugfix: Remove GB & Northern Ireland from list of European countries.
* Bugfix: Increase wunderbyte table dependency (for security hotfix).
* Bugfix: Fix unit test.

## Version 2.0.2 (2026010700)
* New feature: Make sure cashier and user have same cart store (cashier can set down payment for user).
* Improvement: Fix incorrect values in the discount field when the cashier attempts to apply a new discount value.
* Improvement: Better margin for shopping cart items in cashier view.
* Bugfix: Never round the price when calculating the refund value.
* Bugfix: Never round the displaying the refund priceto user.
* Bugfix: Make sure sorting of history items does not produce warnings.

## Version 2.0.1 (2025121000)
* Improvement: Display the target user's name on the button.
* Improvement: Various adjustments for Bootstrap 5 readiness.
* Improvement: Make sure cart items of user does not contain items of buy for user.
* Bugfix: Remove items from the cart after payment confirmation on the cashier page.

## Version 2.0.0 (2025120101)
* Improvement: Now supporting Moodle 4.5+ (skipped support for Moodle 4.1 - 4.4).

## Version 1.0.25 (2025120100)
* New feature: Add header and footer to receipts with <header> and <footer> tags.
* Improvement: Check whether the user has the cashier capability when trying to get prices for others.
* Improvement: Retrieve the userid from the URL parameters and use it for the get_price external service.
* Improvement: Store and retrieve the user ID using the $_POST and $_GET superglobals.
* Improvement: Call buy_for_user in a separate external class to ensure the user ID is available during the request.
* Improvement: Get paramforuserid as an argument from shortcode to get user ID from URL.
* Improvement: Set the user ID instead of -1 in the reinit() function on the cashier page after applying a discount.
* Improvement: Use actforuser::get_foruserid to cover getting userid from argument or optional param.
* Improvement: Use actforuser::get_foruserid to render the shopping cart history of a user and add a security check.

## Version 1.0.24 (2025111000)
* Improvement: Separate template for installments, so it can be reused at other places.
* Bugfix: If for some reason cmid is empty, we re-create the option settings from DB.
* Bugfix: Fix exception when tax not enabled, but prices and installments are.

## Version 1.0.23 (2025103100)
* New feature: Bugfix: New VAT checker in checkout process.
* Improvement: Implemented new user-flow, using conditional vatnumber checker.
* Improvement: Moodle 5 - Fix background color for icons on the cashier page.
* Improvement: Fix left join of ledger and schistory and add number of items to cash report.
* Bugfix: Fix errors in shopping cart history list (items were lost because of faulty timestamp conversions).

## Version 1.0.22 (2025101400)
* Improvement: Display Payment Pluginnames in cash report table and history list
* Bugfix: Add userstocancel to potential booking event

## Version 1.0.21 (2025101300)
* Bugfix: Correctly interpret serviceperiodend for rebookings
* Bugfix: Correctly sort schistory items
* Linting: as per 2025-10 Moodle standards update

## Version 1.0.20 (2025100100)
* Improvement: Make Feedback on checkout page more granular
* Bugfix: Revert wrong implementation of service period check
* Bugfix: Avoid unwanted rebooking possibility to rebook
* Bugfix: Fix customer and address creation in ERPNext
* Bugfix: Fix VAT problems for ERPNext invoice
* Bugfix: Fix cashier page with shortcodes
* Bugfix: Display correct info about mandatory VAT checker
* Bugfix: Fix get_history_items webservice

## Version 1.0.19 (2025091900)
* Improvement: Show real number of items (also multipliable).
* Bugfix: Set book for user on each iteration of price bookforuser.
* Bugfix: Take out buyforuser singleton.
* Bugfix: Remove duplicated setting expirationtime.

## Version 1.0.18 (2025091700)
* Improvement: Improve Javascript performance.
* Improvement: Avoid unnecessary rendering of shortcode.
* Improvement: Code quality - remove multiple empty lines.
* Improvement: Use reinit() instead of removing button node, also use already existing return_item_from_history function.
* Improvement: Performance: Improve buy for user
* Improvement: Update version to support Moodle 5.
* Bugfix: Clean null values in upgrade.php before changing field precision and setting to notnull.
* Bugfix: Add missing setType for name.
* Bugfix: Make sure that a cancelled purchase cannot be rebooked anymore.
* Bugfix: Don't allow cancellation during rebooking process.
* Bugfix: Moodle 5: manual processing controls on the cashier page.
* Tests: Create SoapClientMock class to solve Moodle 5.0/phpunit 11 issues.
* Tests: Fix PHPUnit tests and namespaces for Moodle 5.0.
* Tests: Create separate github action to support Moodle 5.

## Version 1.0.17 (2025090400)
* Improvement: Localize prices with format_float.
* Improvement: Use format_float in cash report and improve code quality.
* Improvement: Add [[nritems]] placeholder to receipt.
* Improvement: Add multipliable items.
* Improvement: Apply localized number formatter in convertPricesToNumberFormat.
* Improvement: Static method shopping_cart::save_used_installments_state().
* Improvement: No amount, if only one item or no booking option.
* Improvement: Harden code for sorting date for shopping cart history sections.
* Bugfix: No "item deleted" alerts when increasing or decreasing number of items.
* Bugfix: Fix invoice for format_float.
* Bugfix: PHP 7.4 compatibility.
* Bugfix: Make sure the increase–decrease works correctly with the component callbacks (booking).
* Bugfix: Shopping cart price multiplication fix.

## Version 1.0.16 (2025081900)
* Improvement: Add new fields to make items multipliable

## Version 1.0.14 (2025072800)
* Bugfix: Fix collapsibles of new structured shopping cart history list feature.
* Bugfix: Fixed annual (yearly) sections in new shopping cart history list collapsible sections feature.
* Bugfix: ERPNext invoice creation

## Version 1.0.13 (2025072400)
* Improvement: Add addressbreaks placeholder to receipt
* Bugfix: convert strings to floats in receipt

## Version 1.0.12 (2025072100)
* New feature: enable safer pay provider
* Improvement: user experience during checkout process

## Version 1.0.11 (2025071600)
* Improvement: Termsandcondition clickable for mobile.
* Bugfix: Newly introduced values of history items (timecreated, timemodified, serviceperiodstart, serviceperiodend) were missing in execute_returns() function of get_history_items webservice.
* Bugfix: Replace hardcoded strings.
* Bugfix: Localize country names.
* Bugfix: Remove addfont roboto.
* Bugfix: Fix json encoding for ERPnext invoices.

## Version 1.0.10 (2025071300)
* New feature: Structure shopping cart history into dynamic sections (quarterly, semi-annually...),
including new settings for collapsible sections in shoppingcarthistory shortcode.
* New feature: Placeholders for company, total gross, total net and vat.
* Improvement: New function to get company name.
* Improvement: Introduce new error type: LOCAL_SHOPPING_CART_CARTPARAM_PAYMENTACCOUNT.
* Bugfix: Avoid permanent fallback on hardcoded receipt.
* Bugfix: Don't print error in check_for_ongoing_payment when not in debug mode.
* Bugfix: Replace hardcoded values in error message.
* Bugfix: Prevent accessing nonexistent objectkey.
* Bugfix: Add empty check for serviceperiod.
* Bugfix: Require to avoid Exception - Warning: Undefined array key "itemname" for unprivileged roles.
* Bugfix: No paymentaccountid being saved on form submit.

## Version 1.0.9 (2025060400)
* Improvement: Accessibility - Remove alt texts for decorative images in shopping cart - as they should not appear in screen readers.
* Improvement: Fix ERPNext invoice creation.
* Bugfix: Address ids & vat number were stored in history but not ledger table.
* Bugfix: Fix unique identifier check and vatnr field precision.
* Bugfix: Fix country name transfer to ERPNext.
* Bugfix: Add context_helper class with fix_page_context function to fix page context for shortcodes.
* Bugfix: Check for empty vatnumber instead of null to fix test.

## Version 1.0.8 (2025052102)
* Bugfix: Fix faulty upgrade logic.

## Version 1.0.7 (2025052101)
* Improvement: Switch to reusable moodle-plugin-ci.yml workflow.
* Bugfix: Deal with textarea profile fields in receipt.
* Bugfix: When payments are ongoing, we avoid mixing up our payables via the check_for_onfoign_payments.

## Version 1.0.6 (2025052100)
* Bugfix: Fix bug when required no identifier being issued properly.
* Tests: Fix broken tests.

## Version 1.0.5 (2025052000)
* Improvement: Add Tax countrycode to vatid number
* Improvement: Add company to address, make adress editable
* Improvement: Change vat number to precision 24
* Bugfix: Fix task names
* Bugfix: Billing address needs to be linked after creating new customer
* Bugfix: Fix settings and remove duplicate code
* Bugfix: Avoid users seening checkouts of other users
* Bugfix: Reintroduce check_for_ongoing_payment function on checkout page
* Bugfix: Fix Moodle Code Checker errors
* Bugfix: Fix upgrade and install.xml
* Tests: Temporarily take out failing unit tests

## Version 1.0.4 (2025050800)
* Bugfix: Fix Erp Transmission

## Version 1.0.3 (2025050500)
* Bugfix: Make sure rebookingfee can never be rebooked.
* Bugfix: Prevent missing context when using format_string in webservice.
* Bugfix: Adding workaround for grunt stale issue.

## Version 1.0.2 (2025040400)
* Bugfix: Fixed a bug where modal form did not open because description was null.

## Version 1.0.1 (2025032700)
* Bugfix: Fixes for extra receipts in shopping cart history.

## Version 1.0.0 (2025032000)
* Improvement: Use persistent storage to harden the checkout process

## Version 0.9.59 (2025031200)
* Improvement: Make sure that cancelling is not possible for items marked for rebooking.
* Bugfix: Correctly apply consumption
* Bugfix: Make sure that missing terms and conditions do not break the checkout process.
* Bugfix: Also fix additional terms and conditions.
* Tests: Include time_mock class and first test which makes use of it (rough draft, to be cleaned)

## Version 0.9.58 (2025030501)
* Bugfix: Add new reservations table for persistant cart

## Version 0.9.57 (2025030500)
* Bugfix: Make sure userid is applied correctly for cashier checkout.

## Version 0.9.56 (2025030400)
* Improvement: userinfocard now supports aliases userinfo and userinformation.
* Improvement: Add payment area to shopping cart.
* Improvement: Userinfocard shortcode for shopping cart.
* Bugfix: Global $USER uses id (not userid).
* Bugfix: Fix get_user_data and test.
* Bugfix: Fix tests for Moodle 4.2.
* Bugfix: No button for cancel confirmation if only one item in cart was cancelled.
* Bugfix: Make sure that delete_item task is only scheduled backwards and cart expiration time is set accordingly.
* Test: delete redundant test.
* Test: Next step to fix address tests, but still not working.
* Test: add mocking of soap client to the tests.

## Version 0.9.55 (2025021700)
* Improvement: use modal factory checkout manager.
* Improvement: apply taxes if owncountry.
* Bugfix: Display credit bookings correctly even when tax is enabled.
* Bugfix: Make sure combination of vat & taxes is applied correctly.
* Bugfix: Avoid error on empty itemlist.
* Bugfix: Fix some errors in vat checker.
* Bugfix: use cartstore cache for saving values for tax & vat calculation.
* Bugfix: fix option values external classes.
* Bugfix: Add addresses to ledger in all cases.
* Bugfix: Add missing params variable when creating invoice.
* Bugfix: zero price is correctly attached when switching between prepages.
* Bugfix: Fix reload_history webservice by making properties optional.
* Test: finalize behat adjustments to the new UI.
* Test: adjust behat (delays).
* Test: adjust betah to updated UI of vatnr form.
* Test: an attempt to adjust shopping_cart_taxes_VAT_addresses.feature to the UI changes.
* Test: an attempt to fix behat in the shopping_cart_taxes_VAT.feature.

## Version 0.9.54 (2025021102)
* Improvement: strings localized, mandatory icon.
* Improvement: Clean checkout template.
* Improvement: deselect address after deleting.
* Improvement: Show terms and conditions optionally.
* Improvement: Delete address.
* Improvement: Refactored class structure.
* Improvement: Body process implementation.
* Improvement: Add missing language string for cachedef.
* Improvement: vatnrchecker get cached data.
* Improvement: Cache address data.
* Improvement: vat nr checker update.
* Improvement: New item setup.
* Bugfix: No error on empty item_list.
* Bugfix: Render checkout manager page when not address is there.
* Bugfix: checkout button, render order.
* Bugfix: only with vat number setting.
* Bugfix: Avoid missing userid message when only showing success.
* Bugfix: Don't use $componentname when it's not defined.
* Bugfix: Make sure that task delete_item is not duplicated involuntarily.
* Bugfix: Don't delete items by duplicated task when we extend expiration time.
* Bugfix: Fix return value for verify purchase.
* Bugfix: Fix sorting of shopping cart history items on cashier.php.
* Bugfix: Don't apply usercredit when input was changed in last moment.
* Bugfix: Show correct items in checkout page.
* Test: setup test environment.

## Version 0.9.53 (2025021100)
* Bugfix: Show correct items in checkout page.

## Version 0.9.52 (2025020700)
* Improvement: Improvement: Add setting to always return status 1 in verify purchase
* Improvement: Add credit changes to shopping cart history for individual users #125

## Version 0.9.51 (2025012900)
* Improvement: Show cancel confirmations in shopping cart history. #124

## Version 0.9.50 (2025012200)
* New feature: Cancel confirmations in cash report (#122).
* Improvement: Allow to increase price MUSI-573 #112
* Improvement: Enable cashier to change value of downpayment MUSI-590 #113
* Improvement: Linting (php 7.4 compatibility).
* Bugfix: Don't use implicit int conversion #121
* Bugfix: Missing entity name could create a problem.
* Tests: new behat Scenario: Shopping Cart cashier: use installment and change downpayment (#121)
* Tests: adjust behat to test downpayment along with discount (#121)
* Tests: Add new unit test to test purchase and cancelation with discounts (to be extended).
* Tests: Fix behat and PHPDoc.

## Version 0.9.49 (2025011500)
* Improvement: When no credits, it's 0 instead of empty in invoice.
* Improvement: Do not hide receipts for cancelled items. #119
* Bugfix: Fix erpnext.yml.
* Bugfix: Correctly display time in receipt

## Version 0.9.48 (2024122000)
* Improvement: Add possibility to differentiate between receipts and extra receipts.
* Improvement: Add default html for extrareceiptshtml (#116).

## Version 0.9.47 (2024121800)
* New feature: Modify expiration of item in cart #114.
* Improvement: Add minutes & hour to coursestarttime.
* Bugfix: Fix grunting.

## Version 0.9.46 (2024121200)
* Improvement: add labels to placeholders in checkout success
* Bugfix: New placeholders [[semester]], [[semestername]], [[semestershort]] now really work
* Improvement: apply daily sums to report table

## Version 0.9.45 (2024121100)
* New feature: Create receipts for ledger records without identifier (for example for credits paid back)
* Improvement: New placeholder [[credits]]
* Improvement: Add new semester placeholders to invoices (receipts)

## Version 0.9.44 (2024120501)
* Bugfix: Make sure we always get rid of the old costcenter

## Version 0.9.43 (2024120500)
* Improvement: Save address infos correctly to ledger.
* Improvement: Display location of first session for options without global location.
* Improvement: Show merchantref and customorderid at the right places. (Wunderbyte-GmbH/moodle-paygw_payone#5)
* Improvement: Add semester placeholder (Wunderbyte-GmbH/moodle-mod_booking#660).
* Bugfix: Bugfixes for receipts.
* Bugfix: Fix lang string nopaymentaccountsdesc.
* Bugfix: Show address also in credit card checkout.
* Bugfix: Bugfix when wanting to consume credits with booking fee and non default costcenter #107.
* Bugfix: Fix SQL for customorderid that broke behat. (Wunderbyte-GmbH/moodle-paygw_payone#5)

## Version 0.9.42 (2024112500)
* Improvement: Add support for Moodle 4.5.
* Bugfix: Fix lang string.
* Bugfix: Fix bug with merchantref (#97).
* Bugfix: Store receipt correctly (#98).
* Bugfix: No 2x for money icon in navbar.

## Version 0.9.41 (2024112000)
* Improvement: Add dependency for new version 2024112000 of Wunderbyte Table.

## Version 0.9.40 (2024111900)
* Improvement: Add filter for serviceperiod and numbers in itemname to report (Wunderbyte-GmbH/moodle-mod_booking#665).
* Improvement: Add serviceperiod to download of report (Wunderbyte-GmbH/moodle-mod_booking#665).
* Improvement: Update item price for in pricecontainer.
* Improvement: When there is a merchantref, we show it instead of tid #91.
* Improvement: Aggregate all installment receipts in shopping cart history. #92.
* Bugfix: Fix for [[coursestarttime]] placeholder in invoice.
* Bugfix: Fix icons of installments (too big on checkout.php).
* Bugfix: Fix wrong paymentstatus for installments in shopping cart history #94.

## Version 0.9.39 (2024110601)
* Improvement: Add tests for costcenters
* Bugfix: Correct application of costcenters
* Bugfix: Return 0 quota if quota is disabled

## Version 0.9.38 (2024110600)
* Bugfix: Cast datatype in receipt
* Bugfix: Apply given quota to cancel all user function

## Version 0.9.37 (2024102500)
* Improvement: Support coursestarttime in receipt
* Bugfix: Use separate capability for searching users
* Bugfix: Don't change buyfor user when we are in a webservice environment

## Version 0.9.36 (2024102200)
* Improvement: Set back buyforuser on every page except cashier.
* Bugfix: Fix costcenter check with rebookingfee
* Bugfix: storedpaymentaccountid can not block on empty cart
* Bugfix: Make sure one can see other users receipt only with cashier capability

## Version 0.9.35 (2024101702)
* Bugfix: Function to check for rebookings not breaking checkout
* Bugfix: Correctly trigger item_notbought event

## Version 0.9.34 (2024101700)
* Improvement: Disable rebooking without new item and display modal about checkout failures
* Improvement: New phpunit test class to test credits

## Version 0.9.33 (2024100700)
* Improvement: Server callback verify_purchase improvement, triggers now transaction_complete
* Bugfix: User Serverside callback only for checking, not actual verification

## Version 0.9.32 (2024100400)
* Bugfix: Make sure that default payment account on new option is actually the default one.
* Bugfix: Fix image size on checkout page
* Bugfix: If no rebooking information is stored, we don't allow rebooking.

## Version 0.9.31 (2024100200)
* Bugfix: Enable correct language switching
* Bugfix: Fix localized navbar cart on page reload

## Version 0.9.30 (2024093000)
* Improvement: Use localized cart
* Bugfixes: for costcenters and credits

## Version 0.9.29 (2024092400)
* Bugfix: Refresh history after purchase in cashier.php
* Bugfix: Display credits for customers in shoppingcarthistory

## Version 0.9.28 (2024092000)
* Improvement: Make sure history list is correctly sorted
* Bugfix: Correct handling of used credits in multi ccostcenter environment.
* Bugfix: correctly attribute Credit after rebooking

## Version 0.9.27 (2024091900)
* Improvement: Fallback on empty costcenter
* Bugfix: Costcenterlabel
* Bugfix: Add missing variable
* Bugfix: Make sure costcenter also works with single costcenter

## Version 0.9.26 (2024091800)
* Bugfix: Don't show payback buttons to normal users

## Version 0.9.25 (2024091701)
* Bugfix: Correct paymentstatus for installmentpayments
* Bugfix: Switch between different costcenters led to wrong credit usage.

## Version 0.9.24 (2024091700)
* Improvement: Add description about coursestart used for installments
* Bugfix: Pay back via credit manager works again. Payback is streamlined.
* Bugfix: Fix bug when no costcenters are used
* Tests: Adapt behat tests to new creditmanager
* Tests: Fix behat test for new creditmanager functionality

## Version 0.9.23 (2024091600)
* Improvement: Add refund with cash and refund via transfer buttons to costcenter (sytling still needed)
* Bugfix: Handling for empty costcenter
* Bugfix: Number format for the credit on the cachier page

## Version 0.9.22 (2024091300)
* Improvement: Add example to costcenter strings
* Bugfix: Use credits of right costcenter

## Version 0.9.21 (2024091200)
* Bugfix: handle multiple costcenters

## Version 0.9.20 (2024091000)
* Bugfix: As the item at this place might come from the ledger, we need a fallback to retrieve the serviceperiod.

## Version 0.9.19 (2024090600)
* Improvement: Add verify purchase webservice

## Version 0.9.18 (2024090200)
* Improvement: use dynamic form for user selector
* Bugfix: syntax
* Bugfix: reload history has now optional values
* Bugfix: Small bugfixes in behat tests
* Linting

## Version 0.9.17 (2024082900)
* Feature: Show costcenters including translations
* GH-572 Add settings for costcenters
* GH-572 save costcenters for credits

## Versiion 0.9.16 (2024082600)
* Bugfix: Don't create invoices when they are not really turned on
* Bugfix: Protect js agains missing Dom elements
* GitHub: fix mustache template

## Version 0.9.15 (2024082000)
*  GitHub: linting & adjustments

## Version 0.9.14 (2024080600)
* Improvement: Add new field for costcenter in credits
* Improvement: Enable events for booking rules
* Improvement: Add support for Moodle 4.4

## Version 0.9.13 (2024070600)
* Bugfix: Add installmentdata to receipt

## Version 0.9.12 (2024070600)
* Improvement: Enable events for plugin mod_booking rules function
* Improvement: Sort strings in alphabetical order to meet moodle 4.4 code style regulations

## Version 0.9.11 (2024072400)
* Bugfix: Safe shopping_cart history when no vatntnumber provided

## Version 0.9.10 (2024071900)
* Bugfix: Avoid double credit reduction in some cases
* Bugfix: Default values for missing keys in webservice
* Bugfix: Remove condition leading to incorrect userid

## Version 0.9.9 (2024071800)
* Improvement: enable filtered text display in additionalcashiersection
* Improvement: Only show rebooking item if it's the same different costcenter
* Improvement: Only accept rebooking items with with the same costcenter like in the cart
* Improvement: Ajax reload for Shopping Cart history
* Improvement: Enable variable bookingfees depending on costcenter
* Bugfix: Fix different costcenter blocker

## Version 0.9.8 (2024070400)
* Improvement: Add more automatic tests

## Version 0.9.7 (2024062800)
* Feature: Add addresses for correct tax handling
* Feature: Add support for automatic Invoice creation via ERP Next
* Feature: Add VAt nr Checker

## Version 0.9.6 (2024061200)
* Bugfix: Small fix concerning paymentaccountid.

## Version 0.9.5 (2024061000)
* Improvement: Include billing and shipping adress.
* Improvement: Setting to use prices as gross or net.
* Improvement: Include tax categories and VAT checker.
* Improvement: Add possibility to change payment accounts for individual items.
* Bugfix: Price calculations for rebookings.
* Bugfix: Price calculations for subbookings.

## Version 0.9.3 (2024052101)
* Bugfix: Fix incomplete ledger records.

## Version 0.9.0 (2024052101)
* Bugfixes: Add creation date to ledger.
* Bugfixes: Installment checkbox.
* Bugfixes: Correct price calculation.
* Bugfixes: Duplicated treatment for rebooking.

## Version 0.8.9 (2024051501)
* Improvement: Add rebookingfee.
* Bugfixes: A couple of rebooking bugs.

## Version 0.8.8 (2024051500)
* Improvement: Add Installments.
* Bugfix: Missing ledger.

## Version 0.8.7 (2024050800)
* Bugfix: Show expirationdate correctly.
* Bugfix: Make sure we correctly replace placeholter numbers.

## Version 0.8.6 (2024043000)
* New Feature: Add placeholder [[cashandcards]] for sum of non-online payments to daily sum.

## Version 0.8.5 (2024042600)
* New feature: Unfinished new feature for installment payments (do not use yet!).
It has been added for testing purposes.
* Improvement: Big design change - we switched to new price modifiers to manipulate prices if needed.
* Improvement: Nice styling of installments page.
* Improvement: Better styling of testing page which has been renamed to demo.php.
* Improvement: Lots of new tests and improvements to overall code quality.

## Version 0.8.4 (2024041000)
* Improvement: Users in cashier can now be searched by ID also.
* Improvement: Allow search for full user ID on cashier's page.

## Version 0.8.3 (2024040200)
* New feature: Define your own HTML template for the daily sums PDF download.
* Improvement: Add function to check allowedcancel without db call.
* Improvement: Add possibility to fetch last historyitem information when no historyid is given.
* Improvement: Make add to cart button accessible via TAB.

## Version 0.8.2 (2024032500)
* Improvement: Keep itemid in ledger on rebooking #65.

## Version 0.8.1 (2024032000)
* Improvement: Fix Filter for new wunderbyte table api.
* Improvement: Add new schistorid column to ledger.
* Bugfix: Avoid "Limit" for oracle support.
* Bugfix: Fix for #63.
* Bugfix: Second fix for #63 - we need to get currency from config!
* Bugfix: Make sure we have booking fee when deleting rebooking item.

## Version 0.8.0 (2024031800)
* New feature: New setting to limit the cash report download file to a certain number of rows.
* Improvement: don't add booking fee on items with price 0.

## Version 0.7.9 (2024031401)
* Improvement: Show full terms and conditions.
* Improvement: Better styling of checkout page.

## Version 0.7.8 (2024031400)
* New feature: Booked items can now be marked for rebooking and be rebooked into other items.
This feature can be turned on by activating the setting 'local_shopping_cart | allowrebooking'.
* Improvement: Add missing language strings.
* Improvement: Better strings for free payments (when total price is 0).
* Bugfix: Add missing cache definitions.
* Bugfix: Fix some styles for images and icons.

## Version 0.7.7 (2024030600)
* Bugfix: Don't fail on space in img url for item picture.
* Bugfix: Set service period on null for booking option without date.

## Version 0.7.6 (2024022300)
* New Feature: Rebooking credit - If you activate rebooking credit, a user will get refunded the cancelation and booking fee
if (s)he cancels an item within the cancelation period and books another item.
* Improvement: Add "Item not bought" event when component feedback fails.
* Improvement: deliver_order on successfull payment if it failed for some reason.
* Improvement: Check Feedback with success.
* Bugfix: Function allow_add_item_to_cart needs to respect availability conditions.

## Version 0.7.5 (2024021900)
* New feature: Add possibility to custom user profile fields to receipt.
* Improvement: Use "usecredit" state even when cache was purged.
* Bugfix: Fix install.xml lines which were not compatible with upgrade.php.
* Bugfix: When cancelling from cashier, we want to stay on page for selected user.
* Bugfix: New wunderbyte table doesn't allow constructor.

## Version 0.7.4 (2024020900)
* Improvement: Slightly smaller addtocart button.
* Improvement: Show a modal when trying to book a fully booked item. Also reload the page after pressing the OK button.
* Bugfix: Fix cost center check and reinit() cart area when trying to book an item that is already in cart.

## Version 0.7.3 (2024013000)
* Bugfix: Make sure credit is always a float value and no string.

## Version 0.7.2 (2024012400)
* New feature: Add PDF download for daily sums, total sum and possibility to turn off daily sums and sums of current cashier.

## Version 0.7.1 (2024012200)
* Improvement: Localization, better description and default HTML for booking receipt.

## Version 0.7.0 (2024011900)
* Bugfix: Add setType to form.
* Bugfix: Avoid error because of missing param when cart is full.
* Improvement: Add placeholders for location and dayofweektime to receipt.
* Improvement: Better feedback when "isallowed" callback returns false.

## Version 0.6.10 (2024011600)
* Bugfix: Fix error when item is already in cart.

## Version 0.6.9 (2024011500)
* Improvement: New interface for transaction_complete and check if payment classes implement it.
* Bugfix: Fix call of transaction_complete so that it works with payunity, mpay24 and unigraz.
* Bugfix: When cashier cancels, the items of the selected user should be removed from cart.

## Version 0.6.8 (2024011000)
* Improvement: Empty cart after cashier cancels, layout improvements and new discount icon.
* Improvement: Improve Param types in external services, add context validation.
* Improvement: More distinct css.
* Improvement: Add privacy class #58.
* Improvement: Add setting to decide wether to delete ledger on deletion request.
* Improvement: Accessibility: Add aria-name for shopping cart icon.
* Improvement: Rename some ids for better code quality.
* Improvement: Add debugging modes to cash report.
* Bugfix: Fix a bug where we returned success instead of error.
* Bugfix: Fix css classes.

## Version 0.6.7 (2023120500)
* Improvement: Added support for Moodle 4.3 and PHP 8.2.
* Bugfix: All plugin constants must start with uppercase frankenstyle prefix.

## Version 0.6.6 (2023112200)
* New feature: Create receipt PDF directly from shopping cart history list.
* Improvement: Better receipts.
* Improvement: Better string for internal annotation when booking option is cancelled.
* Bugfix: Reintroduce lost textarea for receipthtml.

## Version 0.6.5 (2023111300)
* New feature: Add payment type to manual rebookings (will be added to annotation).
* Improvement: On removing an item from the cart, we reload wb tables, if there are any.
* Improvement: Code quality: Always use int and bool - never integer or boolean.
* Improvement: We hide the checkout button on checkout.php if the cart is empty.
* Bugfix: Fix namespaces.
* Bugfix: Fix keys that were wrongly required in webservices.
* Bugfix: Fix selector for items in cart, so disabling of addtocart button works correctly.

## Version 0.6.4 (2023110200)
* New feature: Introduce a new setting to avoid booking of items with different cost centers.

## Version 0.6.3 (2023102000)
* Improvement: Lots of new behat tests, fixes for GitHub actions etc.

## Version 0.6.2 (2023101300)
* Bugfix: Fix ERPNext invoice creation.
* Bugfix: Decide if we want to use credit when cached value already got lost.
* Bugfix: We cannot use singleton service in shopping cart. Use core_user::get_user instead.

## Version 0.6.1 (2023100900)
* New feature: Credits manager now supports individual credits corrections.
* Improvement: Add Event to see when new entries are created in shopping cart history (and a payment process is started).
* Bugfix: Fix FontAwesome6 issues.
* Bugfix: $cachedrawdata was always set to true, so delete_item_task was never created!
* Bugfix: Fix bugs with itemid 0 ledger records (cash transfer, cash transaction ...).
* Bugfix: Fix linting errors and refactor behat tests.
* Bugfix: Fix icons in cashier for Moodle 4.2.

## Version 0.6.0 (2023092700)
* New feature: Add new button to pay back credits via bank transfer.
* New feature: Credits manager to add or pay back individual amounts of credits.
* Improvement: Don't automatically hide notifications.
* Bugfix: Where exception in history via allowed to cancel to blocked booking.
* Bugfix: Make report pageable to allow very big requests.
* Bugfix: Avoid double payout of credits during very heavy server load.
* Bugfix: Make sure the cart does not expire during checkout process.
* Bugfix: Reloading an item a second time should not set back expiration time.
* Bugfix: We don't want to delete booking fee individually from cart, only in combination with other items.
* Bugfix: Prevent duplicates in shopping cart history.
* Bugfix: Make sure we have the fee before checkout.
* Bugfix: Add FontAwesome 6 compatibility for Moodle 4.2.
* Bugfix: Remove duplicated date in history_item.

## Version 0.5.10 (2023091800)
* Bugfix: By wrong browser date delete all items could be triggered in permanence.

## Version 0.5.9 (2023091501)
* Bugfix: Add rounding on cancel credits.

## Version 0.5.8 (2023091500)
* Test: Fix 2 scenarios (issue with notifications interception).
* Test: Allow test items to be canceled.
* Bugfix: Moodle exception: Exception - Class "local_shopping_cart\shopping_cart\context_system" not found.

## Version 0.5.7 (2023091401)
* Bugfix: Add missing implementation of allowed_to_cancel in service provider of shopping cart.

## Version 0.5.6 (2023091400)
* New feature: Create invoices via remote platform.
* New feature: Do not allow cancellation of items if the items themselves do not allow cancellation (via callback).
* Bugfix: Fix bugs in cash report.
* Bugfix: Make sure we have the buyforuserid.
* Bugfix: Cashier gets normal credit for her own cancelled bookings.
* Bugfix: Make sure to throw an error if the identifier is not in db or not correct.

## Version 0.5.5 (2023090600)
**New features:**
* New feature: Transfer cash from one cashier to another cashier.
* New feature: New setting to calculate consumation with fixed percentage and setting to apply only after service period start.

**Improvements:**
* Improvement: If setting 'cashreportshowcustomorderid' is active, then we also show the custom order ID in shopping cart history.

**Bugfixes:**
* Bugfix: Fix broken behat tests for green Github actions.
* Bugfix: Schistorycache has to be casted to array.

## Version 0.5.4 (2023083000)
**New features:**
* New feature: Add net/gross settings for item prices.

**Improvements:**
* Improvement: Better styling for terms and conditions.

**Bugfixes:**
* Bugfix: When using more than one gateway itemid (identifier) of openorders entry is not unique. So fix that in report SQL.
* Bugfix: When canceluntil date was missing, users could not book for themselves - also fixed strings.
* Bugfix: Fix cashing and identifier errors on checkout page.

## Version 0.5.3 (2023082300)
**New features:**
* New feature: Introduce a new setting to show custom orderid instead of gateway orderid.

**Improvements:**
* Improvement: Remove unnecessary event call of item_deleted at the wrong place.

**Bugfixes:**
* Bugfix: Fix bookingfee check if cashier books for other user.
* Bugfix: Daily sums need to sum up prices from local_shopping_cart_ledger (not local_shopping_cart_history).

## Version 0.5.2 (2023081100)
**New features:**
* New feature: Shopping cart now fully supports Mpay24 payment gateway.

**Bugfixes:**
* Bugfix: Bugfix: sql_cast_to_char is only supported from Moodle 4.1 onwards.
* Bugfix: Fix grunting js files.
* Bugfix: Bugfix: Fix broken cash report SQL.
* Bugfix: sql_cast_to_char is not supported for the first version of Moodle 4.1 so use ">" instead of ">=".
* Bugfix: Missing cache definitions.

**Tests and code quality:**
* Code quality: Lots of tiny improvements for GitHub actions.
* Code quality: Added small adjustments for Moodle 4.2 compatibility.
* Tests: New classes have been added in order to create payment gateway instances directly in DB for tests.
* Tests: Refactoring of all behat tests to use new generator class which creates payment gateway instance in DB.

## Version 0.5.1 (2023071200)
**Improvements:**
* Improvement: Improvement: Add ID to cashier's user selector and some layout improvements.

**Bugfixes:**
* Bugfix: 2-digit price format lost on page reload / checkout navigation.
* Bugfix: Prevent selection of deleted users by cashier.

**Tests:**
* Behat: Adjusting shopping_cart test (a) settings separated for better optimization; (b) to use 2-digits prices.
* Behat: fix: replace "Choose" with "Continue".
* Adjust github workflow to Moodle 401 (402) versions only.

## Version 0.5.0 (2023062300)
**Bugfixes:**
* Bugfix: Introduce new functions to convert prices to strings with 2 decimals right before rendering.
* Bugfix: Missing isset check for credits.
* Bugfix: Fix errors when payment gateway is missing or not supported and show a warning message if so.
* Bugfix: Mixed DE/EN strings.

## Version 0.4.9 (2023062200)
**Improvements:**
* Improvement: New money icon to directly access cashier's desk from navigation.
* Improvement: New config setting to activate manual rebooking at cashier's desk.
* Improvement: Add a check to prevent duplicates in ledger (cash report) table.
* Improvement: Switch cash report to wunderbyte table.
* Improvement: Add local_wunderbyte_table as dependency to the moodle-plugin-ci.yml.
* Improvement: Add gateway to fulltextsearch.
* Improvement: Force 2 decimal digits always visible in prices.

**Bugfixes:**
* Bugfix: Use new globalcurrency config setting instead of hardcoded 'EUR'.
* Bugfix: Correct way of manual rebooking.
* Bugfix: Add dependency for wunderbyte table.
* Bugfix: Fixes for PHP 8.1 compatibility.
* Bugfix: CSS - fix image size on cashier.php for cash payment confirmation.

## Version 0.4.8 (2023061603)
**New features:**
* New feature: New feature to allow manual rebooking for cashier (with annotation or order id).

**Improvements:**
* Improvement: Fix cashier typos.
* Improvement: New behat tests and fixes for Github actions.
* Improvement: Mustache - fix JSON according to code changes.
* Improvement: GitHub - add 3 templates to ignore list

**Bugfixes:**
* Bugfix: Remove call of function error_occured_for_identifier as it leads to missing items in deliver_order function of service_provider.php.

## Version 0.4.7 (2023060900)
**Improvements:**
* Improvement: Correctly store partly used credits in cash report (ledger table).
* Improvement: Show cash report above history on cashier page.
* Improvement: Introduce new global currency config setting.

**Bugfixes:**
* Bugfix: Do not write into credits table when credits are not used.
* Bugfix: Ledger table may never be updated, prevent duplicates.
* Bugfix: Commented out "flexcashpayment" as it was not implemented anyways.
* Bugfix: Fix sql to check for open orders.
* Bugfix: Avoid wasting identifiers in success routine of checkout.php.

## Version 0.4.6 (2023052400)
**Bugfixes:**
* Bugfix: Avoid duplicated entries in cash report.

## Version 0.4.5 (2023052400)
**Bugfixes:**
* Bugfix: Where cashier lost userid in combination with booking fee

## Version 0.4.3 (2023052200)
**Improvements:**
* Improvement: Add cancel without callback on component
* Improvement: Add unique identifier table for better configurability of cart identifier

## Version 0.4.2 (2023040600)
**Bugfixes:**
* Bugfix: ID was not unique in SQL because there can be multiple orderids for the same item.
* Bugfix: Only add event listener to cashout button if button is present.
* Bugfix: Add missing inserts to ledger table when shopping cart history gets updated.
* Bugfix: Add uniqueid to SQL in report.php so that we get no duplicates.
* Bugfix: Correctly update ledger table (prices only if successful).
* Bugfix: Fix a bug were credits were deduced twice which caused errors with balance checks.

**Improvements:**
* Improvement: Add missing modulename string.
* Improvement: Add class to cash report button.
* Improvement: Improved the way we retrieve balance and added validations.
* Improvement: Added area to log message of delete_item_task.

## Version 0.4.1 (2023032100)
**Bugfixes:**
* Bugfix: In shopping cart popover we always want black text even if navbar text color is set to white.

## Version 0.4.0 (2023032000)
**New features:**
* New feature: Booking fee can be activated either for each purchase process or only once per user.

## Version 0.3.9 (2023031300)
**Improvements:**
* Don't react on blocked item clicks.
* Disabled cart items can't be clicked to unload item anymore.
* No propagation stop on click on cart item.

## Version 0.3.8 (2023022000)
**Improvements:**
* First steps to support subbookings (in combination with Booking plugin).
* Behat tests and improved code style.
* Get rid of unnecessary functions.
* Added "nojs" (no JavaScript) functionality to template.
* Add unload item by click on disabled item.
* Use standard moodle autocomplete to search users.
* Layout: Add margin to cashout card.
* Add possibility to unload simultaneously connected cart items via service_provider.

**Bugfixes:**
* Avoid an error when user was not logged in.
* Fix error: when shortcode is used to call this function when not logged in.
* Several small fixes.
* Fix legacy problem of non area adhoc tasks.
* Fix js for shopping cart.
* Fix error which sometimes interrupted ad-hock task/delete_item_task.php.
* Fix name in services.php get_quota_consumed.

## Version 0.3.7 (2023011200)
**Improvements:**
* Lots of bugfixes.
* Improved tax support.
* Better code quality.
* Added cashout functionality.
* Behat tests.

## Version 0.3.6 (2022121500)
**Improvements:**
* Add area functionality for more than one item from every component
* Add function to calculate paid back price via consumption

## Version 0.3.5 (2022120500)
**Improvements:**
* Add index for local_shopping_cart_credits for better performance.
* Better string for submit button ("choose").
* Code quality (linting).

## Version 0.3.4 (2022112900)
**New features:**
* Added tax support.

## Version 0.3.3 (2022112300)
**Improvements:**
* Small design improvements and linting.

## Version 0.3.2 (2022111600)
**Improvements:**
* More robust js working

## Version 0.3.1 (2022103100)
**Improvements:**
* Speed Improvements
* Add and fix behat tests

## Version 0.2.4 (2022081400)
**Improvements:**
* Add discount functionality
