# ADR 0001: sofabooking marketplace payments

- **Status:** Proposed (draft, in discussion)
- **Date:** 2026-11-17, revised 2026-11-18 and 2026-11-23
- **Epic:** #2627
- **Scope:** paygw_stripe (Wunderbyte fork, one generic hook), local_stripeconnect (new), local_shopping_cart,
  mod_booking, local_marketplace
- **Note:** Stored temporarily in local_shopping_cart; moves to local_marketplace once that repo exists.

**Revision 2026-11-23:** the Wunderbyte fork of paygw_stripe (`Wunderbyte-GmbH/moodle-paygw_stripe`) already exists
and is currently a clean mirror of upstream (Alex Morris), incl. subscriptions via Stripe subscriptions. To keep
upstream updates flowing, Stripe Connect is **not** built into a forked gateway (`paygw_stripeconnect` dropped).
Instead paygw_stripe gets one generic hook (`checkout_session_params`, offered upstream as a pull request) and a new
small plugin **local_stripeconnect** holds all Connect logic (D11, section 5.1).

**Revision 2026-11-18:** payment model changed from separate charges and transfers (SC&T) to **destination charges
with `application_fee_amount`** and platform-controlled payouts. Stripe now retains the commission, moves the provider
share and splits refunds; local_marketplace only decides *when* a provider's money is paid out. Affected: D1, D4, D5,
D6, sections 5.1, 6.1–6.3, 6.9, 7.1–7.6, 8–11. The SC&T design is kept in section 10 as the rejected alternative.

## 1. Context

Providers on sofabooking.com (one course + one mod_booking instance each) sell through the single global
local_shopping_cart. Money flows through Stripe Connect Express, or for Pro providers optionally through their own
PayPal account (own Stripe account after the MVP). sofabooking earns commission and plan fees and never handles
payouts manually.

Baseline: Moodle 5.3 (4.5 not supported).

## 2. Decision drivers

- Provider is seller of record (agent model); platform must never route money to the wrong provider.
- **Stripe does as much as possible:** no own payment logic where Stripe already provides it (commission, transfers,
  refund split, onboarding, payouts, negative balance recovery).
- Provider money is held until `canceluntil` and then paid out automatically; nobody at sofabooking pays out by hand.
- Non-marketplace sites using local_shopping_cart / mod_booking must keep working unchanged.
- Gateway stays generic: neither paygw_stripe nor local_stripeconnect has knowledge of local_marketplace.
- paygw_stripe stays as close to upstream as possible, so upstream updates can be merged without conflicts.

## 3. Decisions

| # | Topic | Decision | Source |
|---|---|---|---|
| D1 | Payment model | **Revised 2026-11-18:** Stripe Connect Express accounts (Accounts v2: recipient configuration, Express dashboard, platform pays fees and bears losses). **Destination charges** (`transfer_data[destination]`) with **`application_fee_amount`** = commission. No `on_behalf_of`. | #2627, #2629 |
| D2 | Payment methods | Stripe dynamic payment methods: cards, wallets, EPS/SEPA, PayPal via Stripe (supports destination charges, not `on_behalf_of`; marketplace eligibility to be requested) | #2629 |
| D3 | Seller key | Existing per-item payment account; one stable core payment account per provider in its course context | #2633 |
| D4 | Cart | One provider per cart (`cartstore` lock). A destination charge has exactly one destination; multi-provider checkout (phase 2) would add SC&T for mixed carts. | #2633 |
| D5 | Payout timing | **Revised 2026-11-18:** connected accounts on a **manual payout schedule**; a scheduled task releases payouts once the payout due date has passed (`duedate`, 6.1: the latest of the option's `canceluntil`, the customer's cancellation deadline from the cart and the option start). Stripe pays out held funds automatically after 90 days (non-US); this risk is accepted. | #2649 |
| D6 | Payment modes | MVP: Express (default), own PayPal (core paygw_paypal, Pro and higher). **Express and own PayPal can be combined** on the provider's payment account; the customer picks at checkout (decision 2026-11-18). **Own Stripe (#2659) moved after the MVP** (decision 2026-11-18). | #2659, #2660 |
| D7 | Refunds | To original payment method; credits disabled on marketplace | #2636, #2637 |
| D8 | Tax | Own per-seller calculation (the platform is settlement merchant; Stripe Tax would attribute sales to the platform, not to providers) | #2635 |
| D9 | Currency | EUR only in MVP | #2627 |
| D10 | Refund costs | **New 2026-11-18:** Stripe splits refunds via `reverse_transfer` and `refund_application_fee` (per plan). The Stripe processing fee is not passed on to providers; it is priced into the commission. | #2650 |
| D11 | Stripe plugins | **New 2026-11-23:** the existing paygw_stripe fork stays an upstream mirror plus one generic hook `checkout_session_params` (pull request to upstream). All Connect logic (Express accounts, destination-charge parameters, refunds, reversals, balances, payouts, Connect webhooks) lives in the new plugin **local_stripeconnect**, which reuses paygw_stripe's Stripe client and keys. | #2628 |
| D12 | Pro subscription | **New 2026-11-23:** billed through local_shopping_cart subscriptions, which use **Stripe subscriptions** via paygw_stripe (payment type "subscription"); no card data stored in Moodle. Stripe's retry and dunning settings apply. | #2647 |

## 4. Component boundaries and dependency direction

**Principle:** dependencies point one way only:

```
mod_booking  →  local_shopping_cart  →  core_payment → paygw_stripe
      ↑                  ↑                                  ↑ (hook checkout_session_params)
      │                  │                          local_stripeconnect
      │                  │                                  ↑
      └──────── local_marketplace (hooks + events + local_stripeconnect API) ┘
```

- No plugin references local_marketplace. mod_booking, local_shopping_cart and local_stripeconnect expose
  hooks (Moodle hook API) and fire events; local_marketplace implements the hooks and observes the events.
- paygw_stripe knows nothing about Connect; it only dispatches `checkout_session_params` before creating a Checkout
  Session. local_stripeconnect depends on paygw_stripe (reuses its Stripe client factory and the payment account's
  keys), never the other way round.
- Without local_marketplace installed, every plugin behaves exactly as today (no hook callback = current behaviour).
  Without local_stripeconnect, paygw_stripe behaves exactly like upstream.
- local_stripeconnect knows only its own per-payment-account Connect settings (mode, `acct_…`); it never resolves
  providers, plans or commission. Commission and refund policy reach it through its own hooks (5.1).
- local_shopping_cart knows payment accounts as seller keys, not providers; the mapping payment account → provider
  lives in local_marketplace.
- mod_booking knows booking options and their payment account; marketplace-specific rules (visibility, fixed
  payment account, per-provider Pro gate) come in via hooks.

| Component | Responsibility |
|---|---|
| paygw_stripe (fork) | Upstream gateway: checkout, subscriptions, order delivery, its own webhook; plus hook `checkout_session_params` |
| local_stripeconnect | Connect layer: destination-charge parameters via the hook, Connect settings per payment account, refunds, reversals, Express accounts, balance and payout API, own webhook endpoints → Moodle events |
| local_shopping_cart | Cart, one-seller lock, ledger with `accountid`, receipts and tax per seller, gateway refunds, credits switch, scoped coupons, cashier |
| mod_booking | Booking options, `canceluntil` propagation events, purchasability hook, tax category per option |
| local_marketplace | Providers, onboarding, plans, commission amount, payout release, refund and dispute policy, dashboard, commission invoices, DAC7, terms |

## 5. Interfaces between plugins (hooks, events, gateway API)

### 5.1 paygw_stripe hook and local_stripeconnect API

**paygw_stripe (fork):** current state 2026-11-23: all commits from upstream (Alex Morris), services and repositories
(`local\service\checkout_service`, `stripe_service_factory` …), subscriptions, own webhook per payment account
(`webhook.php`, `paygw_stripe_webhooks`), tables `paygw_stripe_products`, `_customers`, `_checkout_sessions`,
`_webhooks`, `_subscriptions`, `_invoices`. No Connect, no refunds. `requires` is still Moodle 4.5.

Only change: `checkout_service::generate_payment()` dispatches the hook **`\paygw_stripe\hook\checkout_session_params`**
(payment account id, component, payment area, item id, amount; mutable session parameters) right before
`checkout->sessions->create()`. Without a callback nothing changes. Offered upstream as a pull request; until merged
it is a small patch in the fork.

**local_stripeconnect – Connect settings per payment account** (own table `local_stripeconnect_account`, keyed by
payment account id; the paygw_stripe config form stays untouched):

| Mode | Connected account | Charge type | Used for |
|---|---|---|---|
| `platform` | none | Regular charge on the platform (upstream behaviour) | Non-marketplace sites, platform items |
| `express` | provider's Express `acct_…` | **Destination charge** on the platform: `transfer_data[destination]` = `expressaccount`, `application_fee_amount` from hook, metadata (identifier, payment account id), `statement_descriptor_suffix` = seller name, no `on_behalf_of` | Free, Pro (optional) |
| `standard` | provider's Standard `acct_…` | Direct charge (`Stripe-Account` header) | **After the MVP** (#2659) |

The settings store the Express account in its own field (`expressaccount`), separate from a later
`standardaccount`, so a mode switch never loses the account that still holds unpaid provider funds (7.6).

local_stripeconnect implements `checkout_session_params`: in mode `express` it adds `payment_intent_data`
(`transfer_data[destination]`, `application_fee_amount`, `statement_descriptor_suffix`), metadata and
`excluded_payment_method_types`. Checkout in mode `express` is refused with a clear error if the connected account
lacks an active transfers capability (`stripe_balance.stripe_transfers`).

**As implemented (#2629, 2026-11-25):**
- Order of checks: mode → stored Express account → `application_fee` answer → `excluded_payment_methods` → live
  Accounts v2 retrieve (`include: configuration.recipient`) on every checkout → transfers capability active. Only
  then is the payment row written (`open`).
- A refused checkout shows the customer one neutral message (`error_checkoutunavailable`). The reason
  (`noexpressaccount`, `noapplicationfee`, `accountunavailable`, `transfersinactive`) goes to the debug info and to the
  event `\local_stripeconnect\event\checkout_refused` (admin log).
- The Checkout Session id does not exist yet when the hook runs. The payment row id therefore goes to Stripe as
  metadata `stripeconnect_paymentid` (plus `paymentaccountid`), on the session and on the PaymentIntent; the webhook
  (#2630) finds the row by it and stores session, charge, transfer and application fee ids.
- `statement_descriptor_suffix` = the Express account's `display_name`, transliterated to ASCII, reduced to
  `A–Z a–z 0–9 space & . , -`, cut to 9 characters (fits behind an 11-character platform prefix, 22 in total), left out
  if no letter remains. To be verified in the sandbox.
- Fee 0 is valid: `transfer_data` is set, `application_fee_amount` is left out. `on_behalf_of` is always removed.

**local_stripeconnect hooks** (implemented by local_marketplace; local_stripeconnect itself knows no plans):

| Hook | Purpose | Without callback |
|---|---|---|
| `application_fee(paymentaccountid, component, paymentarea, itemid, amount)` | Commission in cents for this checkout | Mode `express`: checkout refused (fail closed); other modes: no fee |
| `refund_application_fee(paymentaccountid, identifier)` | Whether a refund also refunds the commission pro rata | `false` (Stripe default: platform keeps the fee) |
| `excluded_payment_methods(paymentaccountid, component, paymentarea, itemid)` | Payment methods to exclude from this Checkout Session (`excluded_payment_method_types`) | None excluded |

local_marketplace uses `excluded_payment_methods` to hide PayPal when a cart item's payout due date (6.1) lies more
than 170 days (admin setting) after the purchase: PayPal payments can only be refunded within 180 days. If the
provider has their own PayPal enabled (#2660), PayPal via Stripe is always excluded, so the customer never sees two
PayPal options.

**Public PHP API** (plain classes in local_stripeconnect; the Stripe client comes from paygw_stripe's
`stripe_service_factory` with the payment account's keys and is injected so it can be mocked in tests):

| Area | Methods | Called by |
|---|---|---|
| Payments | `get_payment(identifier)` → payment_intent id, charge id, transfer id, application fee id + amount, Stripe fee, mode, connected account | local_shopping_cart, local_marketplace |
| Refunds | `refund(identifier, amount, reason, idempotencykey)` → status, refund id, reversed amount, refunded application fee. Works for every paygw_stripe payment (mode `platform` too); in mode `express` always with `reverse_transfer = true`, `refund_application_fee` from the hook. Plain refunds are a candidate for a second upstream PR | local_shopping_cart refund adapter (#2637) |
| Reversals | `reverse_transfer(transferid, amount, idempotencykey)` → ok or error status | local_marketplace (disputes 7.4, debt offset 6.9) |
| Balance and payouts | `get_balance(account)` → available / pending; `create_payout(account, amount, idempotencykey)` → payout id, status | local_marketplace (#2649) |
| Express accounts | `create_express_account` (recipient configuration, Express dashboard, manual payout schedule, `debit_negative_balances`), `create_account_link`, `create_login_link`, `get_account_status` | local_marketplace (#2646) |

- All methods return own result objects, never Stripe SDK objects.
- Stripe errors are mapped to result statuses; Stripe exceptions do not leak out of the gateway.

As implemented (#2632):
- `express_account_service`: `create_express_account(paymentaccountid, country, email, businesstype, prefill,
  idempotencykey)` creates an Accounts v2 account (`dashboard = express`, recipient configuration with
  `stripe_balance.stripe_transfers`, `fees_collector` and `losses_collector` = `application`, currency EUR, metadata
  `paymentaccountid`), stores it in `local_stripeconnect_account` (mode `express`) and then sets the balance settings
  (manual payout schedule, `debit_negative_balances`). A payment account that already has an account gets
  `alreadyset`; if the balance settings fail, the account is kept and `set_manual_payouts(account)` repeats them.
  `create_account_link(account, onboarding|update, returnurl, refreshurl)` (v2 account links, configuration
  `recipient`), `create_login_link(account)`, `get_account_status(account)` → `account_status` (transfers active,
  payouts enabled, payout schedule manual, requirements currently or past due, business data for DAC7).
- `payout_service`: `get_balance(account)` → `balance` (EUR available / pending), `create_payout(account, amount,
  idempotencykey, metadata)` (metadata key `payoutrowid`), `get_payouts(account, since)` → `payout[]` incl. automatic
  payouts.
- The account id is enough: the keys come from the payment account that holds the Express account
  (`client_provider::get_client_for_expressaccount`). Write calls return `api_result` (`ok` / `failed` with Stripe
  code); read calls throw `moodle_exception` (`error_stripeapi`).
- Every write call takes an idempotency key from the caller.

**Webhooks:** checkout completion and order delivery stay in paygw_stripe's own webhook (`checkout.session.*` →
`deliver_order`, idempotent with the redirect path); the cart's subscription webhook (`invoice.paid`,
`invoice.payment_failed`) stays as it is. local_stripeconnect registers **its own** endpoints on the same Stripe
account (Stripe allows several endpoints), so paygw_stripe's webhook needs no change:
- one endpoint per payment account for `checkout.session.completed` (record charge, transfer and application fee
  ids), `charge.refunded`, `refund.updated`, `charge.dispute.*`;
- one platform-level **Connect endpoint** for connected-account events (`account.updated`, `payout.*`), routed by
  account id to the payment account.

Signature verification, idempotent replay, logging, unknown events → HTTP 200.

As implemented (#2630): instead of one endpoint per payment account, **one platform endpoint and one Connect
endpoint per mode** (test / live), because Stripe allows at most 16 endpoints per account and all payment accounts
share the platform keys. URL `local/stripeconnect/webhook.php?endpoint=platform|connect`, registered idempotently
with `cli/register_webhooks.php --paymentaccountid=ID` (creates, repairs or recreates the endpoints). Platform
events: `checkout.session.completed`, `.async_payment_succeeded`, `.async_payment_failed`, `.expired`,
`charge.refunded`, `refund.updated`, `charge.dispute.created`, `charge.dispute.closed`; Connect events:
`account.updated`, `payout.paid`, `payout.failed`.
- Answers: 200 handled, ignored or already finished; 400 not verifiable (wrong secret, no endpoint for the mode,
  signature older than 5 minutes); 500 handler failed (event `failed`, Stripe retries; handler writes are rolled
  back in one transaction).
- Events are processed once per `eventid`; `failed` and interrupted events are processed again on redelivery.
- Payment status follows a fixed life cycle (`open` → `succeeded` / `failed` / `expired`; `succeeded` →
  `partially_refunded` / `refunded` / `disputed`; won disputes restore the status from the charge, lost disputes
  stay `disputed`). Out-of-order events are ignored; refund or dispute events that arrive while the row is still
  `open` are refused (500) so that Stripe delivers them after the completion.
- The Moodle refund and dispute events are fired whenever Stripe moved money, even if the row status cannot follow.
  Every event carries `stripeeventid` as idempotency key for observers.
- `refund.updated` updates the status of refunds created by local_stripeconnect and fires `refund_updated` (#2631);
  refunds made elsewhere (Stripe dashboard) are ignored.
- Privacy: payloads are declared as personal data that is not linked to a Moodle user; nothing is exported or
  deleted per user, the daily task `clear_event_payloads` clears them after 30 days.
- paygw_stripe's own endpoint per payment account hits the same 16-endpoint limit; separate ticket.

**Moodle events fired by local_stripeconnect** (observed by local_shopping_cart / local_marketplace):
`charge_refunded`, `dispute_created`, `dispute_closed`, `connected_account_updated`, `payout_paid`, `payout_failed`.

**Refunds from the cart:** local_shopping_cart defines its own refund adapter interface and ships one adapter per
gateway (paygw_stripe → local_stripeconnect `refund()`; core paygw_paypal → "refunded externally", provider
confirms). Neither plugin implements a local_shopping_cart interface, so the dependency direction from section 4 holds.

### 5.2 local_shopping_cart – hooks and events

**Current state (2026-11-17):**
- No own hooks; `db/hooks.php` only registers the core `after_config` hook (guest checkout). No legacy plugin callbacks.
- `local\callback\service_provider` is implemented per item component (e.g. mod_booking). It is not seller-aware
  and stays unchanged; seller logic does not go there.
- 13 events, none carries `accountid`. `item_canceled` only has `itemid` and `component`. No `item_refunded`.
- Items without a payment account silently fall back to the global `accountid` (or `1`) in
  `shopping_cart.php` when adding to the cart; `requireitemaccount` (#2633) closes this.

**New hooks** (Moodle hook API, `classes/hook/`). Each receives `paymentaccountid` and the item's context.
Without a callback the cart behaves as today.

| Hook | Purpose | Default without callback | Ticket |
|---|---|---|---|
| `fixed_item_paymentaccount` | Enforced payment account for a context; form field read-only, value replaced on every save | Field editable as today | #2633 |
| `validate_item_paymentaccount` | Account must belong to the item's course context (or system for platform items); checked at add-to-cart and in `get_payable()` | Valid | #2633 |
| `seller_display_name` | Provider name for the one-seller lock message | Generic lock message | #2633 |
| `seller_legal_data` | Name, address, VAT ID, VAT status note, logo, colours for receipts | Legacy receipt | #2634 |
| `seller_tax_profile` | Country, VAT status, VAT ID for tax calculation | Current tax logic | #2635 |
| `booking_fee_allowed` | Whether the platform booking fee may be added for this account (off for own PayPal) | Allowed | #2633 |

As implemented (#2633):
- Hooks `fixed_item_paymentaccount(component, area, itemid, ?context)`, `validate_item_paymentaccount(paymentaccountid,
  component, area, itemid)`, `seller_display_name(paymentaccountid)`, `booking_fee_allowed(paymentaccountid)`. The
  cart only knows component, area and itemid of an item; the context is passed where it is known (option form), so
  local_marketplace resolves the item's course itself. `local\seller_account` bundles reading, validation and hooks.
- Setting `requireitemaccount` (only with `allowchooseaccount`): a seller item without own payment account is refused
  with the new result code `LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT` (7). An explicit account must exist, be
  enabled and not archived, and pass `validate_item_paymentaccount`. The one-seller lock message names the seller of
  the items already in the cart (`error:paymentaccountsdonotmatchseller`).
- `get_payable()` takes the account from the seller items, skipping items the cart creates itself (component
  `local_shopping_cart`, e.g. the booking fee, which is added first and previously made the whole cart fall back to
  the default account). With `allowchooseaccount` it validates again and refuses mixed sellers.
- Option form: with a fixed account users without `local/shopping_cart:changepaymentaccount` see it read-only and
  every save stores it whatever was submitted; admins choose from `get_payment_accounts_menu($context)` (accounts of
  the option's course, its categories and the system). mod_booking passes the option's module context.
- The booking fee is left out when `booking_fee_allowed` says so for the cart's account.

As implemented (#2636): setting `disablecredits`. No code path creates credit (`add_credit` refuses positive
amounts); cancellations, partial refunds and undelivered items fire `refund_required` and notify the site admins
(message provider `refundrequired`) until #2637 refunds through the gateway. Old balances are hidden from customers
and never used at checkout; cashiers still see them and can reduce them.

As implemented (#2634):
- Seller key decision (option C): seller identity, legal data and tax follow the payment account; invoice numbers
  follow the **cost center**. On sofabooking the cost center is fixed per provider by hook `fixed_item_costcenter`
  (applied when the item is added to the cart).
- One gapless sequence per cost center (table `local_shopping_cart_invoiceseq`, issued under a lock; prefix from the
  setting `invoicenumbercostcenters` = `costcenter|prefix|start`, else hook `invoice_number_sequence`, else the site
  sequence `startinvoicenumber`). Fixes duplicates from text comparison (`INV-999` > `INV-1000`).
- Cancellations of invoiced purchases get the next number of the same sequence (`invoicetype = cancellation`,
  `originalidentifier`); the original invoice is never changed. Partial refunds get no number yet.
- Hook `seller_legal_data(paymentaccountid)` fills `[[seller_name]]`, `[[seller_address]]`, `[[seller_vatid]]`,
  `[[seller_vatnote]]`, `[[seller_logo]]`, `[[seller_color]]`, `[[platform_note]]`; `[[original_invoice_number]]`
  on cancellation invoices.

As implemented (#2638): coupons carry an owner cost center (empty = site-wide). The same code may exist once per cost
center (checked by the form; a unique DB index on code + cost center exceeds Moodle's index length). Redemption picks
the coupon of the cart's cost center, else the site-wide one; the cart stores the coupon id; a seller's coupon only
discounts that seller's items. `coupons.php?contextid=` works in the provider course (hook `context_costcenter`,
capability `editcoupons` now at course level).

As implemented (#2635):
- Hook `seller_tax_profile(paymentaccountid)`: country, VAT status (standard, small business, not registered),
  VAT ID, legal note. Without a profile the site tax logic applies unchanged.
- Rates stay in the existing setting `taxcategories` (one row per country, incl. CH). New settings
  `taxcategorieslocation` and `taxcategoriesonline` set the place of supply per category: on-site courses/events are
  always taxed in the seller's country (also B2B); online services are taxed in the EU consumer's country (OSS);
  other services in the seller's country. Foreign EU/GB businesses with a validated VAT ID get reverse charge
  (except on-site services). Small business / not registered: 0 %. `[[tax_note]]` prints the exemption or reverse
  charge note. The OSS threshold (EUR 10,000) is not modelled: OSS rates apply from the first sale.
- Stripe Tax / Avalara not used (D8): without `on_behalf_of` the platform is settlement merchant and Stripe Tax would
  attribute sales to the platform.

**Events:**
- `checkout_completed` and `item_canceled` additionally carry `accountid`; existing fields stay unchanged.
  As implemented (#2633, #2637): `checkout_completed` and `item_canceled` carry `accountid`.
- New `item_refunded`: `accountid`, amount, cancellation fee, refund id, status, ledger id (#2637, built; consumed by #2650).

### 5.3 mod_booking – hooks and events

**Current state (2026-11-17):**
- No hooks (no `classes/hook/`, no `db/hooks.php`).
- `bookingoption_updated` carries changed field names in `other.changes`. `canceluntil` is derived
  (`booking_option::return_cancel_until_date()`: option value, else start date + booking instance setting), so it also
  changes on date changes and on instance setting changes (`bookinginstance_updated`). Field names alone don't
  reliably show a changed `canceluntil`.
- `bookingoption_cancelled` exists and is sufficient for "provider cancels option → full refund" (#2640, #2650).
- Bookability already runs through availability conditions (`bo_info`), including
  `shopping_cart\service_provider::allow_add_item_to_cart()`.
- `wb_payment::pro_version_is_activated()` checks the site licence only, no context; about 55 call sites.
- No tax category on booking options.

**New event `bookingoption_canceluntil_changed`** (#2640): optionid, old and new `canceluntil`, old and new first
start date, affected booking answers. mod_booking recomputes both values after every option save, after option date
changes and after booking instance setting changes, and fires the event only if one of them actually changed.
local_marketplace recomputes the payout due dates (6.1, #2649).

As implemented (#2640, 2026-12-07):
- mod_booking keeps the last known values per option in `booking_canceluntil` (optionid, canceluntil, firststart);
  `local\canceluntil_tracker::check()` recomputes them with `booking_option::return_cancel_until_date()` and fires
  `bookingoption_canceluntil_changed` (other: `oldcanceluntil`, `canceluntil`, `oldfirststart`, `firststart`,
  `answerids` = active bookings, waiting list excluded) only on a change. The first check of an option only stores.
- Triggers: `bookingoption_created` (stores), `bookingoption_updated` (after the observer's cache purge), saving the
  booking instance (adhoc task `check_canceluntil_instance_adhoc` for all its options) and the nightly task
  `check_canceluntil` (02:43, all options not ended yet; catches semester, global setting and other paths; removes
  rows of deleted options). No separate semester trigger (Georg's choice).
- Because a change can be detected only at night, #2649 recomputes the due date of an option right before releasing
  a payout. A deadline depending on a missing semester keeps the last known values.

**New hook `option_purchasable(optionid, context)`** (#2642), evaluated by a new hard availability condition
"seller active". One mechanism covers the book-now button, add-to-cart, "currently not bookable" on direct links and
hiding in the marketplace shortcode. Without a callback every option is purchasable (as today).

As implemented (#2642, 2026-12-07):
- mod_booking: hook `option_purchasable(optionid, context, userid)` with `set_not_purchasable(reason)`; hard condition
  `optionpurchasable` (id 124, between "booking instance bookable" and "cancelled"). It uses the strong alert
  (`JUSTMYALERT`), so teachers who may book for others cannot override it; only `mod/booking:overrideboconditions`
  (site level) can. Options stay visible in lists (Georg's choice); no SQL filter, hiding in the marketplace
  shortcode is left to the shortcode ticket.
- local_marketplace answers with `sell_check::reasons()` (cached per course and request). Customers see the general
  text "Currently not bookable"; users with `local/marketplace:manageprovider` in the course or `manageall` see the
  reasons.
- Items already in a cart: the `application_fee` hook got `refuse(reason)`; local_marketplace refuses an Express
  checkout of a provider who cannot sell, local_stripeconnect refuses with reason `refusedbycallback` before any
  money moves. Not in `get_payable`/`validate_item_paymentaccount`, because gateways call `get_payable` again when
  delivering a paid order. Own PayPal (#2660) must add its own check.
- The plugin creates the course role "Provider" (`marketplaceprovider`, archetype editingteacher plus
  `manageprovider` and `editcoupons`) on install and upgrade.

**New hook `pro_features_enabled(context)`** (separate ticket, drafted 2026-11-18): `pro_version_is_activated()` gets
an optional context parameter.
- Without a callback: site licence, as today.
- With a callback and a context: the callback decides (provider plan).
- With a callback but without a context: **fail closed** (Pro off), except on site admin pages. Unmigrated call
  sites therefore never unlock Pro for Free providers and show up as bugs. The call sites are migrated step by step.

**Tax category per option** (#2643): new option field with a default per booking instance, passed into the cart item
and mapped to local_shopping_cart tax categories. No hook needed.

## 6. Data model

**General rules for local_marketplace tables:**
- Money is stored as **integer cents** (like Stripe). Conversion from/to the decimal ledger
  (`local_shopping_cart_ledger`, NUMBER(10,2)) happens only at that boundary, with documented rounding.
- Money movements are **append-only**: rows in `settlement_entry` are never updated or deleted; corrections are new
  entries. Current balances are sums over entries.
- Values that depend on the plan are snapshotted at the time of sale; later plan changes never touch existing rows.
- **Amounts Stripe has computed are authoritative** (application fee, refunded application fee, reversed amount);
  local_marketplace records them, it does not recompute them.

### 6.1 `local_marketplace_settlement`

One row per sold ledger item, created on successful checkout (#2648). It records the provider's share of a sale and
when it may be paid out. The money itself already sits in the provider's Stripe balance.

| Group | Fields |
|---|---|
| Reference | `ledgerid` (unique), `providerid`, `accountid`, `identifier`, `chargeid`, `stripetransferid` (created by the destination charge), `applicationfeeid`, `mode` (`express` / `direct`) |
| Plan snapshot | `planid`, `commissionpct`, `commissionfixed` |
| Amounts at sale (cents, immutable) | `gross`, `discount`, `tax`, `commission` (this item's share of the application fee), `providershare`, `stripefee` (informational, borne by the platform) |
| Lifecycle | `duedate` (payout due date, see below), `status`, `payoutid` → `local_marketplace_payout` |
| Time | `timecreated`, `timemodified` |

- Invariant: `providershare + commission = gross - discount` (tested, see #2648 rounding rules).
- The fixed fee applies **per ledger item** (one purchased booking option = one booking = one fixed fee).
- Commission per item is computed by local_marketplace for the `application_fee` hook (5.1). On checkout the sum is
  compared with the application fee Stripe actually charged; on a mismatch the charged fee wins, is allocated pro rata
  and an admin notice is logged.
- `mode = direct` (own PayPal): commission 0, no payout handling, row kept for dashboard and DAC7.
- `status`: `pending` (held in the provider's Stripe balance), `released` (included in a payout), `refunded`,
  `disputed`, `cancelled`. "Due" is not stored; it is `pending` with `duedate` in the past.
- **Payout due date (decided 2026-11-18, Q8):**
  `duedate = max(option canceluntil, customer deadline, option start)`
  - *option canceluntil*: current value, follows `bookingoption_canceluntil_changed` (5.3).
  - *customer deadline*: `shopping_cart_history.canceluntil` of the purchase. The cart decides the customer's
    cancellation right from this value (`shopping_cart.php`) and it is never updated after purchase, so the customer
    keeps the right promised at purchase and money is never paid out before it ends.
  - *option start*: first date of the option; protects against provider cancellations between `canceluntil` and the
    event, also when `canceluntil = 0`. Options without dates (self-learning) use only the first two values; if both
    are 0 the settlement is due immediately.

As implemented (#2648, 2026-12-07):
- Commission rate from two marketplace settings, `commissionpct` and `commissionfixed` (per item), until plans exist
  (#2647); `planid` stays empty. The commission of an item is capped at its price (provider share never negative).
  The platform booking fee and rebooking fee (`local_shopping_cart` areas `bookingfee`, `rebookingfee`) count in full
  as commission; items with price <= 0 carry none.
- The `application_fee` hook is answered from the cart history of the identifier; no answer (unknown cart, no
  provider account) keeps the checkout refused.
- `checkout_completed` now also carries `ledgerid`; the observer creates one settlement per successful ledger row of
  a provider account. Instead of copying `chargeid`, `stripetransferid` and `applicationfeeid`, the settlement points
  to the `local_stripeconnect_payment` row (`stripepaymentid`), because the webhook can arrive after delivery. Rows
  without an Express checkout of the same account get `mode = direct` and no commission.
- Mismatch between the own commissions and the charged fee: the charged fee is spread pro rata (largest remainder,
  capped per item) and reported with `debugging()`; an admin notice follows with the control report (#2655).
- Automatic entries (`sale` +, `commission` -) store `usermodified = 0`, so no customer is linked to them.

### 6.2 `local_marketplace_settlement_entry`

Append-only movements per settlement: `settlementid`, `type`, `amount` (cents, signed), `reference` (Stripe refund /
reversal / payout / dispute id), `timecreated`, `usermodified`.

Types: `sale`, `commission`, `refund`, `commission_refund`, `reversal`, `payout`, `dispute`, `dispute_won`, `debt`,
`debt_offset`. Partial and multiple refunds, the dashboard (#2652) and the control report (#2655) are sums over these
entries.

### 6.3 `local_marketplace_payout`

One row per payout to a provider's bank account (#2649): `providerid`, `account`, `stripepayoutid`, `amount`
(cents), `source` (`release` = created by our task, `stripe_auto` = paid out by Stripe after the 90-day limit),
`status` (`pending`, `paid`, `failed`, `cancelled`), `attempts`, `nextattempt`, `lasterror`, timestamps.

- The idempotency key for `create_payout` is the payout row id.
- Settlements point to their payout via `settlement.payoutid`.

### 6.4 `local_marketplace_provider`

| Group | Fields |
|---|---|
| Reference | `courseid` (unique), `paymentaccountid` (unique), `costcenter` |
| Legal data | `businesstype` (individual / company), `legalname`, `legalform`, address (street, postcode, city, `country`), `email`, `vatstatus`, `vatid`, `vatidvalidated` |
| Plan | `planid` → `local_marketplace_plan`, `expressenabled`, `ownpaypalenabled` (both can be set, Pro and higher), `planvaliduntil` |
| Stripe status (cache from `account.updated`) | `transfersactive`, `payoutsenabled`, `requirementsdue` (JSON), `stripesynced` |
| Lifecycle | `status` (`draft`, `active`, `suspended`, `closed`), `suspendedreason`, `termsversion`, `termsaccepted` |
| Time | `timecreated`, `timemodified` |

- **Deviation from #2644: no Stripe account id on the provider.** The `acct_…` lives only in local_stripeconnect's
  settings of the provider's payment account (`local_stripeconnect_account.expressaccount`, #2633). The provider
  references `paymentaccountid`, so there is a single source of truth.
- **"Can sell" is computed, not stored.** `status` is the lifecycle only. One function, used by the
  `option_purchasable` hook (section 5.3), decides from the facts: `status = active`, current provider terms accepted,
  plan valid, at least one usable gateway (Express: `transfersactive` + `payoutsenabled`; own PayPal: gateway
  enabled on the payment account), and no overdue debt above the threshold (section 6.9). No separate "onboarding" status that could drift
  from Stripe.
- **Staff:** no table; staff get a role in the provider course. local_marketplace enforces the plan's staff limit on
  enrolment.

### 6.5 `local_marketplace_provider_taxdata`

DAC7 seller data (#2654), separate from the provider table: `providerid`, TIN + issuing country, date of birth
(individuals), business registration number, property address (rentals), timestamps.

- TIN and date of birth are encrypted with `\core\encryption`.
- Own capability for reading; privacy provider exports and deletes these rows separately.
- Prefilled from the Stripe account where Stripe already collected the data, so the provider does not enter it twice.

### 6.6 `local_marketplace_plan`

Plans are records, not code (#2647, #2661): `shortname`, name, monthly / yearly fee, Express `commissionpct` +
`commissionfixed` (cents), `refundcommission` (refund the commission pro rata on refunds: yes / no), staff limit,
feature flags (JSON: own payment provider, cashier, coupons, Pro booking features …), `sortorder`, `visible`.
Free / Pro / Premium / Business are data rows; adding a plan needs no code.

### 6.7 `local_marketplace_provider_plan_history`

`providerid`, `planid`, `timestart`, `timeend`, `reason` (upgrade, downgrade, failed renewal …). Audit trail of plan
periods; settlements still snapshot their commission values directly (section 6.1).

### 6.8 `local_marketplace_terms_acceptance`

`providerid`, `userid`, `termsversion`, `timeaccepted`, IP (#2658). Every acceptance is a new row;
`provider.termsversion` / `termsaccepted` cache the latest one.

**As implemented (#2658, 2026-12-09):** no own table yet. Text (HTML editor, German and English through the multilang
filter) and version are marketplace settings; the provider stores the accepted version and time
(`provider.termsversion` / `termsaccepted`); every acceptance fires `\local_marketplace\event\terms_accepted`, so the
standard log keeps user, version, time and IP. The log retention (`logstore_standard | loglifetime`) must therefore be
long enough for the evidence; this table follows if that is not acceptable. Acceptance is a mandatory tick on the
provider's page "Online payment" and comes before the Stripe onboarding; a new version blocks selling (`sell_check`)
until accepted again. The 30-day notice for changes is organisational: announce by e-mail, raise the version on the
effective date. The legal text itself comes from the legal review (#2627, #2661).

### 6.9 `local_marketplace_debt` and `local_marketplace_debt_payment`

With destination charges Stripe covers most recovery itself: a negative provider balance is netted automatically with
the provider's next sales and, with `debit_negative_balances`, collected from the provider's bank account by SEPA
debit. Own debt records are only needed for what Stripe cannot recover.

**`debt`** — one row per claim against a provider, immutable after creation:

| Group | Fields |
|---|---|
| Reference | `providerid`, `source` (`reversal_failed`, `negative_balance`, `dispute_lost`, `manual`), `settlementid` (optional), `reference` (Stripe id, invoice id) |
| Amount | `amount` (cents), `duedate`, `reason` |
| Time | `timecreated`, `usermodified` |

**`debt_payment`** — one row per repayment: `debtid`, `amount` (cents), `method` (`reversal_offset`, `invoice`,
`writeoff`), `reference`, `timecreated`, `usermodified`. Open amount = `debt.amount` − sum of payments; the debt
status is derived, not stored.

**Recovery:**
1. **Stripe first:** netting with new sales and SEPA debit of negative balances (`debit_negative_balances`).
   A `negative_balance` debt is only recorded when Stripe reports that the debit failed.
2. **Offset:** before releasing a payout, open debts are reclaimed from held funds via `reverse_transfer`, oldest
   first.
3. **Invoice:** debts still open after N days (admin setting) go onto the monthly commission invoice (#2653).
   Offline payments carry no commission (Q5), so they never create debts.
4. **Sales block:** overdue debts above a threshold (admin setting) and older than N days block sales via the
   computed "can sell" rule (section 6.4). The provider is reminded before the block.
5. **Write-off:** only platform admins (system capability `local/marketplace:writeoffdebt`), reason required.

**As implemented (#2650 part 3, 2026-12-14; replaces the lists above where they differ):**
- Sources: `external_refund` (a customer of an online sale was paid back by hand, "Refunded externally" in the cart) and
  `manual` (entered by an admin). Dispute sources come with #2651. Methods: `offset`, `paid`, `writeoff`; `invoice`
  comes with #2653.
- Amount of an `external_refund` debt = refunded amount − plan part of the commission, i.e. what a refund through Stripe
  would have cost the provider (25.00 − 0.86 = 24.14). What was already reversed at Stripe is recorded as refund and is
  no debt. The settlement keeps its net, because the money is still in the provider's Stripe balance.
- Offset: `payout_release` calls `debt_recovery::collect()` before each payout. Source order: the debt's own sale (even
  if not due), then due sales, oldest first; never more than the available balance, never from other sales that are not
  due. Each reversal gets the settlement entry `debt_offset`, so ledger and Stripe balance stay equal. While a debt is
  open and due money is left, no payout is made.
- Idempotency: the `debt_payment` row is stored as `pending` first, key `marketplace-debtpayment-<row>`. No answer →
  the same row is repeated in the next run; refused → row deleted, `attempts` + 1, admins are told at the third time.
- Due date = creation + `debtdays` (default 30), fixed at creation. Sales block when overdue debts exceed
  `debtthreshold` (default 50 EUR). The contact person is reminded 7 days before (task `remind_debts`, daily).
- Sandbox 2026-12-14: a manual debt of 30.00 was reversed from a sale of 100.00 and the rest paid out (62.19). A debt
  from an external refund is covered by automated tests only.
- Stripe makes the transfer after `checkout.session.completed`; a missing `transferid` is read from the charge when it
  is needed (`transfer_reverser::transferid()`).

### 6.10 local_stripeconnect tables

paygw_stripe's own tables (`paygw_stripe_checkout_sessions`, `_customers`, `_products`, `_webhooks`,
`_subscriptions`, `_invoices`) stay unchanged. local_stripeconnect only adds the Connect data next to them.

**`local_stripeconnect_account`** — Connect settings per payment account (5.1): `paymentaccountid` (unique), `mode`
(`platform` / `express`; `standard` after the MVP), `expressaccount`, `standardaccount`, timestamps.

**`local_stripeconnect_payment`** — one row per checkout (#2629):

| Group | Fields |
|---|---|
| Reference | `paymentaccountid`, `component`, `paymentarea`, `itemid` (= cart identifier for local_shopping_cart), `paymentid` (core payment, set on delivery); `checkoutsessionid` links to `paygw_stripe_checkout_sessions` |
| Stripe | `checkoutsessionid` (unique), `paymentintentid`, `chargeid`, `transferid`, `applicationfeeid`, `applicationfeeamount`, `mode`, `connectedaccount` (`acct_…` at time of payment), `livemode` |
| Amount | `amount` (cents), `currency`, `status` (`open`, `succeeded`, `failed`, `expired`, `refunded`, `partially_refunded`, `disputed`) |
| Time | `timecreated`, `timemodified` |

`connectedaccount` is snapshotted so refunds and reversals always target the account that received the money.

As implemented (#2629): one row per checkout attempt, created in the hook before the session exists, so
`checkoutsessionid` starts empty and has a plain (not unique) index; uniqueness is checked in code. Abandoned
sessions become `expired` via `checkout.session.expired` (#2630). `itemid` is `char(100)` (Moodle's 333-character
limit for the index `component, paymentarea, itemid`; core `payments.itemid` is an integer anyway).

**`local_stripeconnect_refund`** (#2631): `paymentid` → payment row, `refundid` (unique), `amount` (cents),
`reversedamount`, `applicationfeerefunded`, `reason`, `status`, `idempotencykey`, timestamps.

As implemented (#2631):
- `refund_service::refund(paymentaccountid, component, paymentarea, itemid, amount, reason, idempotencykey)` →
  `refund_result` (`succeeded`, `pending`, `failed`, `disputed`, `notfound`; refund id, amount, reversed amount,
  refunded application fee, Stripe error). The payment account is passed by the caller (the cart knows it from the
  ledger) because platform payments have no row in local_stripeconnect.
- Express payments: charge from `local_stripeconnect_payment` (latest paid attempt), `reverse_transfer = true`,
  `refund_application_fee = false`, `expand` of transfer reversal and application fee.
- Reworked 2026-12-09 after the plan decisions (#2661): the application fee has a plan part and a payment processing
  part (marketplace settings `processingpct` / `processingfixed`, snapshot and `processing` on the settlement). The
  hook `refund_application_fee` answers an amount in cents (refunded amount, fee already claimed as input);
  local_marketplace answers the plan part pro rata to the refunded amount, capped at the plan fee not returned yet.
  The answer, capped at the fee left at Stripe minus pending fee refunds, is returned by
  `POST /v1/application_fees/{fee}/refunds` (`amount`, metadata `stripeconnect_refundid`, key `<key>-fee-<attempt>`).
  A failed fee refund keeps the customer refund; the row stays `feestatus = pending` and the hourly task
  `retry_fee_refunds` retries it, after looking for a lost attempt by its metadata. Failed customer refunds return no
  fee. **Confirmed in the sandbox (#2905, 2026-12-09):** Stripe accepts a partial application fee refund on a
  destination charge (25.00 € sale, fee 1.66 €, full refund returned 0.86 € commission, 0.80 € processing kept).
  Known gap: a pending customer refund that fails later keeps the fee already returned (rare, SEPA/EPS only).
- Platform payments: the PaymentIntent is found with the Stripe Search API by the metadata paygw_stripe sets
  (`component`, `paymentarea`, `itemid`, `status:'succeeded'`); plain refund. Search lags up to about a minute
  behind a new payment; works for payments made before local_stripeconnect was installed.
- Disputed payments (row status `disputed`, or `charge.disputed` for platform payments, or Stripe code
  `charge_disputed`) are refused without a refund. The same idempotency key returns the stored result without a
  Stripe call; Stripe gets the key as `Idempotency-Key` too. The caller's reason goes to the Stripe metadata, the
  Stripe reason is always `requested_by_customer`. `paymentid` is empty for platform refunds; `chargeid` is stored.
- `transfer_reverser::reverse_transfer(paymentaccountid, transferid, amount, idempotencykey)` → `reversal_result`
  (`ok` / `failed` with Stripe error code, e.g. `balance_insufficient`); nothing is stored.

**`local_stripeconnect_event`** (#2630): `eventid` (unique), `type`, `account`, `status`, `payload`,
`timeprocessed`. Used for webhook idempotency. Id, type and status are kept permanently; the payload (contains
customer data) is cleared by a scheduled task after 30 days.

**Payouts and reversals are not stored in local_stripeconnect.** Its API for them is stateless; the data lives in
`local_marketplace_payout` and `local_marketplace_settlement_entry` only.

### 6.11 local_shopping_cart ledger changes

**Current state (2026-11-17):**
- `add_record_to_ledger_table()` only inserts; only `SUCCESS` and `CANCELED` rows reach the ledger, pending and
  aborted payments never do.
- A cancellation row has `price = null`, `credits` = credited amount, `fee` = cancellation fee and always
  `payment = PAYMENT_METHOD_CREDITS`. `refund_undelivered_item_as_credit()` and partial refunds
  (`PAYMENT_METHOD_PARTIAL_REFUND`) also only create credits.
- Payment methods 0–12: no gateway refund, no "refunded externally", bank transfer at the cashier only as
  `CASHIER_MANUAL`.
- No column links a refund row to the original sale row.

**Changes:**
1. **New table `local_shopping_cart_refund`** for refunds in progress (#2637): `ledgerid` (sale row), `amount`,
   `fee`, `adapter`, `status` (`requested`, `pending`, `succeeded`, `failed`, `external_pending`,
   `external_confirmed`), `refundid`, `attempts`, `lasterror`, `usermodified`, timestamps. Only a succeeded or
   confirmed refund is written to the ledger, so the ledger keeps its rule "completed only, insert only".
2. **New ledger columns:** `refundid` (gateway refund id) and `parentledgerid` (sale row the refund belongs to).
   Needed for partial refunds and for matching against `local_marketplace_settlement`.
3. **Refund ledger row:** `price` = −refunded amount, `credits = null`, `fee` = cancellation fee,
   `payment = PAYMENT_METHOD_GATEWAY_REFUND` (or `REFUNDED_EXTERNALLY`), `accountid` and tax fields copied from the
   sale row. The sum of `price` per account is the net revenue (cash report, DAC7, settlement reconciliation).
4. **New payment methods:** `GATEWAY_REFUND` (13), `REFUNDED_EXTERNALLY` (14), `CASHIER_BANKTRANSFER` (15).
5. **`disablecredits`** (#2636): cancellation no longer hard-codes `PAYMENT_METHOD_CREDITS`; it goes through the
   refund adapter (section 5.1).
6. **Cashier** (#2639): offline sales always write the provider's `accountid` (reporting, DAC7). No commission on
   offline sales (Q5), so #2653 does not invoice them.

As implemented (#2637, 2026-12-09; scope "Stripe + refunded externally", Georg's choice):
- Table `local_shopping_cart_refund` (sale `ledgerid`, user, item, `identifier`, `accountid`, `amount`, `fee`,
  `reason`, `status` requested / pending / succeeded / failed / external_pending / external_confirmed, `refundid`,
  `attempts`, `generation`, `lasterror`, `refundledgerid`). Ledger columns `refundid`, `parentledgerid`. Payment
  methods `GATEWAY_REFUND` (13) and `REFUNDED_EXTERNALLY` (14); `CASHIER_BANKTRANSFER` (15) is not built.
- `local\refund_manager::request()` replaces the admin report of #2636 in all three paths (cancellation, partial
  refund, undelivered item) while `disablecredits` is on. It dispatches the new hook `gateway_refund` (account,
  `local_shopping_cart`/`main`, cart identifier, cents, key `shoppingcart-refund-<id>-<generation>`); local_stripeconnect
  answers it with `refund_service` (#2631), other payments stay unanswered.
- Succeeded → ledger row (price = −amount, tax pro rata, fee 0 – the fee stays on the cancellation row, own
  identifier, `parentledgerid`) inserted directly, not through `add_record_to_ledger_table()` (which fires
  `checkout_completed`), then event `item_refunded`. Pending → hourly task `process_refunds` asks again with the same
  key (refund_service returns the stored row, updated by `refund.updated`). Failed → retried hourly with the same key
  (no double refund after a lost answer), admins told at the third failure. No answer, disputed or no sale row →
  `external_pending` + `refund_required` message.
- Page `/local/shopping_cart/refunds.php` (capability `local/shopping_cart:cashier`, admin menu "Open refunds"):
  "Retry" (failed, new key) and "Refunded externally" with a note (failed / external_pending) → ledger row 14 +
  `item_refunded`. `item_canceled` carries `accountid`. local_marketplace ignores refund rows for settlements; booking
  them against the settlement is #2650.

## 7. Flows

### 7.0 Money flow overview

```mermaid
flowchart LR
    K([Customer])
    subgraph SB[sofabooking / Moodle]
        CO[Checkout<br/>commission via hook]
        TASK[Payout release task<br/>after canceluntil]
    end
    subgraph ST[Stripe]
        PF[(Platform balance<br/>commission only)]
        CA[(Provider balance<br/>Express account)]
    end
    BW[(Wunderbyte bank)]
    BA[(Provider bank)]
    A([Provider])

    K -- "1 · pays 100 €" --> CO
    CO -- "2 · destination charge<br/>application fee 7.49 €" --> ST
    ST -- "3 · 92.51 € at once" --> CA
    ST -- "3 · 7.49 € − Stripe fee" --> PF
    TASK -- "4 · create payout" --> CA
    CA -- "5 · payout" --> BA
    PF -- "automatic payouts (own money only)" --> BW
    A -. "onboarding, KYC, Express dashboard" .-> ST
    ST -. "webhooks" .-> SB
```

| Who | Does |
|---|---|
| Stripe | Payment, payment methods, fraud checks, provider onboarding and KYC, splitting the charge into provider share and commission, refund split, payouts to bank accounts, recovery of negative provider balances, Express dashboard |
| sofabooking | Cart, prices, tax, receipts, commission amount per plan, **when** a provider's held money is paid out, refund rules per plan, DAC7, terms |

The platform balance only ever contains sofabooking's own money (commission minus Stripe fees), so the platform
account can keep automatic payouts to Wunderbyte.

### 7.1 Checkout (Express / own PayPal)

**Express (destination charge):**

```mermaid
sequenceDiagram
    autonumber
    actor C as Customer
    participant B as mod_booking
    participant SC as local_shopping_cart
    participant M as local_marketplace
    participant PG as paygw_stripe
    participant SX as local_stripeconnect
    participant S as Stripe

    C->>B: Book now
    B->>M: hook option_purchasable
    M-->>B: can sell (computed, 6.4)
    B->>SC: add item (paymentaccountid)
    SC->>M: hook validate_item_paymentaccount
    M-->>SC: valid (account belongs to course)
    SC->>SC: cartstore lock (one account per cart)
    C->>SC: Checkout
    SC->>PG: core_payment get_payable (account, amount)
    PG->>SX: hook checkout_session_params
    SX->>S: account status (transfers capability active?)
    SX->>M: hook application_fee / excluded_payment_methods
    M-->>SX: commission in cents, exclusions
    SX-->>PG: payment_intent_data (transfer_data.destination,<br/>application_fee_amount, statement_descriptor_suffix), metadata
    SX->>SX: local_stripeconnect_payment (open)
    PG->>S: create Checkout Session
    C->>S: pays (card / wallet / EPS / PayPal)
    S->>S: provider share to provider balance,<br/>commission to platform balance
    S-->>PG: webhook checkout.session.completed (paygw_stripe endpoint)
    C-->>PG: redirect back (same path, idempotent)
    PG->>SC: core_payment deliver_order
    S-->>SX: webhook checkout.session.completed (own endpoint)
    SX->>SX: payment row: charge, transfer, application fee, succeeded
    SC->>SC: ledger rows (accountid, tax, canceluntil)
    SC->>B: successful_checkout (booking created)
    SC-->>M: event checkout_completed (accountid)
    M->>SX: get_payment(identifier)
    M->>M: settlement rows (status pending, duedate per 6.1)
```

**Steps that can refuse the purchase** (all before any money moves):

| Step | Check | Result if it fails |
|---|---|---|
| Book now | `option_purchasable` (provider can sell) | Button hidden, "currently not bookable" |
| Add to cart | `requireitemaccount` + `validate_item_paymentaccount` | Item not added, clear message |
| Add to cart | `cartstore` lock | "Your cart contains offers from {provider} …" |
| Checkout | Express account lacks active transfers capability | Checkout refused, clear error |
| Checkout | No answer from the `application_fee` hook | Checkout refused (fail closed) |

**Delivery is idempotent:** webhook and redirect both end in `deliver_order`; whichever comes second finds the
payment row already `succeeded` and does nothing (#2630). Order delivery never depends on local_marketplace: if the
settlement observer fails, the booking stays and the payout task creates the missing settlement (7.2).

**Differences per mode:**

| Step | Express | Own PayPal (core `paygw_paypal`, Pro) |
|---|---|---|
| Charge | Platform account, destination charge to the provider's Express account | Provider's PayPal (credentials on the provider's payment account) |
| Account check | Transfers capability active | Gateway enabled on the account |
| Confirmation | Webhook + redirect | PayPal capture in `paygw_paypal` (no webhook of ours) |
| Statement | sofabooking + seller suffix (PayPal: platform's PayPal descriptor) | Provider's PayPal |
| Settlement | `mode = express`, commission per plan, payout released after `canceluntil` | `mode = direct`, commission 0, no payout handling |

The customer picks Stripe or PayPal on the payment account's gateway selection when both are enabled (#2660).

### 7.2 Payout release

One scheduled task in local_marketplace (`release_payouts`, every hour) runs per provider:

```mermaid
flowchart TD
    A[Task release_payouts] --> P1[Catch-up: ledger sale rows of provider accounts<br/>without settlement → create settlement]
    P1 --> P2[Per provider: due settlements<br/>status pending, mode express, duedate passed,<br/>not disputed, not cancelled]
    P2 --> D[Reclaim open debts from held funds<br/>reverse_transfer, oldest first]
    D --> AM[Releasable = sum of net provider shares of due settlements<br/>minus debt offsets]
    AM --> BAL[get_balance: available funds]
    BAL --> Z{min releasable, available > 0?}
    Z -- no --> WAIT[wait for next run]
    Z -- yes --> PO[create_payout amount<br/>idempotency key = payout row id]
    PO --> R{Stripe OK?}
    R -- yes --> OK[payout row pending → paid via webhook<br/>covered settlements released, oldest first<br/>payout entries]
    R -- no --> F[attempts + 1, backoff, lasterror]
    F --> AL{attempts ≥ N?}
    AL -- yes --> ADM[Admin alert]
```

- **Releasable amount:** sum of the net provider shares (from the entries, so refunds are already deducted) of all
  due settlements. Settlements are covered oldest first; a settlement is `released` only when fully covered, the
  rest waits for the next run.
- **Available balance:** a payout can never exceed the provider's available Stripe balance (Stripe's own settlement
  delay). If less is available, less is paid out now.
- **Idempotency:** the payout row id is the idempotency key. If a payout row stays `pending` longer than 24 hours
  (Stripe key expiry), the task looks up the provider's payouts by metadata before creating a new one.
- **90-day limit (accepted risk, D5):** Stripe pays out held funds automatically after 90 days (non-US). The
  Connect webhook `payout.paid` for a payout we did not create is recorded as `source = stripe_auto` and allocated to
  the oldest pending settlements. A later refund for these is recovered as in 7.3 (after payout).
- `duedate` follows `bookingoption_canceluntil_changed` (5.3).

As implemented (#2649, 2026-12-07):
- `local_marketplace\local\payout_release` (task `release_payouts`, hourly at :23). Per provider with Express account
  and `payoutsenabled`: due settlements (due date recomputed first, positive open amount), oldest first, fully covered
  only, at most the available balance. One payout row is written before the call; Stripe gets the key
  `marketplace-payout-<row id>-<attempt>` (a new key per attempt, because Stripe stores refused results under a key)
  and the row id as metadata.
- Settlements count as released when Stripe accepts the payout (Georg's choice): `status = released`, `payoutid`,
  entry `payout` (−open amount, reference po_…). `payout.paid` sets the row `paid`; `payout.failed` sets it `failed`,
  reopens the settlements (entry `payout` +amount) and messages the admins at once.
- Failed creation: `attempts` + 1, next attempt after 1 h, 4 h, then 24 h; admins (`manageall` + site admins) get the
  message `payoutfailed` at the third failure. Before a retry the task looks up the account's payouts by metadata,
  so a payout whose answer got lost is completed instead of paid twice. Nothing due anymore → row `cancelled`.
- `payout.paid` for an unknown payout: an open attempt of the same amount is completed; otherwise the payout is
  recorded as `stripe_auto` and covers the oldest pending settlements, due or not.
- Catch-up: successful ledger rows of provider accounts of the last 30 days without settlement are recorded first.
- Minimum payout (setting `payoutminimum`, default 50 EUR, management 2026-12-07): smaller due amounts wait. Once the
  oldest due sale is 85 days old (`FORCE_AFTER`, before Stripe's own payout at 90 days) only the due amounts go out,
  minus the small-payout fee (`payoutsmallfee`, default 2.50 EUR). The fee is taken back by partial transfer reversals,
  newest sale first (key `marketplace-payoutfee-<row>-<settlement>`), entry `payout_fee` per settlement, total on the
  payout row (`fee`, `feereference`); a retry never takes it twice, a fee taken stays taken. A balance at or below the
  fee is retained in full: settlements released, row `paid` with amount 0, no Stripe payout.
- An early payout on the provider's request is left for the dashboard (#2652). EUR only; the fee rules belong in the
  provider terms (#2658).
- Refund netting (#2650, 2026-12-11): a settlement whose entries sum below zero (rest of a full refund, refund after
  the payout) is taken from the next payout first; sales cover the debt oldest first, an uncovered rest stays open.
  Own debt rows for what Stripe cannot recover: 6.9, taken back before the payout.

### 7.3 Refund

local_shopping_cart executes the refund; Stripe splits it; local_marketplace records the result.

```mermaid
sequenceDiagram
    autonumber
    actor U as Customer / cashier / provider
    participant SC as local_shopping_cart
    participant GW as local_stripeconnect
    participant M as local_marketplace
    participant S as Stripe

    U->>SC: cancel (amount R = paid − cancellation fee) or manual refund
    SC->>SC: refund row (requested)
    SC->>GW: adapter → refund(identifier, R, reason, key)
    GW->>M: hook refund_application_fee (plan of the sale)
    M-->>GW: Free: no / Pro: yes
    GW->>S: refund (reverse_transfer = true,<br/>refund_application_fee per plan)
    alt refund failed
        GW-->>SC: status failed
        SC->>SC: refund row failed, booking stays, admin notice
    else refund succeeded
        S->>S: customer refunded, R pulled back from provider balance,<br/>commission returned pro rata (Pro)
        GW-->>SC: status succeeded, refund id, reversed amount, fee refunded
        SC->>SC: ledger row (price = −R, parentledgerid, refundid)
        SC->>SC: booking cancelled (if cancellation)
        SC-->>M: event item_refunded (accountid, R, fee, ledger ids)
        M->>M: entries refund / commission_refund (amounts from Stripe)
    end
```

**Who bears what** (G = paid amount, C = commission, R = refunded amount, q = R / G, F = Stripe fee):

| Plan | Stripe parameters | Provider bears | Platform |
|---|---|---|---|
| Free | `reverse_transfer = true`, `refund_application_fee = false` | R | Keeps the commission C, bears F |
| Pro / Premium | `reverse_transfer = true`, `refund_application_fee = true` | R − C·q | Keeps C·(1 − q), bears F |

The Stripe fee is not passed on (D10); it is priced into the commission. Consequence: a Pro refund can leave the
platform with a small loss on that booking (full refund: −F).

**Example** (G = €100.00, cancellation fee €20, R = €80, q = 0.8, F = €1.75):

| Plan | C | Provider share before | Provider share after | Customer | Platform net |
|---|---|---|---|---|---|
| Free (7 % + €0.49) | 7.49 | 92.51 | 12.51 | 80.00 | 5.74 |
| Pro (3 % + €0.29) | 3.29 | 96.71 | 19.34 | 80.00 | −1.09 |

**Before / after payout:**
- **Before payout:** the provider's share is still in their Stripe balance; the reversal always succeeds.
- **After payout** (incl. 90-day auto payout): the reversal makes the provider balance negative (platform bears
  losses, so Stripe lets it go negative; confirm in test mode, Q9). Stripe nets it with new sales and, where
  supported, collects it by bank debit (6.9). A failed reversal becomes a `reversal_failed` debt.
- **Platform minimum balance:** Stripe debits a destination-charge refund from the platform balance first; if that
  is too low the refund stays `pending`. The platform account keeps a minimum balance that is never paid out
  (`minimum_balance_by_currency` in Stripe's payout settings).
- **Settlement status:** full refund → `refunded`; partial refunds keep `pending` / `released`.

**Own PayPal (`mode = direct`):** no commission or reversal logic. The provider refunds in PayPal
(`REFUNDED_EXTERNALLY`, confirmed in Moodle, reminder until confirmed). local_marketplace only records a `refund`
entry for the dashboard and DAC7.

**Provider cancels an option:** `bookingoption_cancelled` (5.3) → local_marketplace requests a full refund (q = 1)
for every buyer through local_shopping_cart; the costs follow the plan rules above (#2650).

As implemented (#2650, 2026-12-14): providers cancel their own options and admins all (Georg's choice). The cart's
dialog (cashier only, deducts a cancellation fee) must not decide here, so mod_booking asks the new hook
`option_cancel_refund(optionid, context)`. If a plugin answers `set_handled()`, the option list opens mod_booking's own
dialog (reason only), and the cart dialog, still opened by other lists, shows no fee and refunds nothing itself.
local_marketplace answers for options in a provider's course or with a settlement, the same rule its observer of
`bookingoption_cancelled` uses. The role "Provider" gets `mod/booking:cancelownoption`.
Confirmed in the sandbox on 2026-12-14 (cart 610: 25.00 refunded and reversed, 0.86 of the 1.66 fee returned).

### 7.4 Dispute

With destination charges Stripe debits the disputed amount and the dispute fee from the **platform** balance. A
dispute is per charge; with one provider per cart a charge always belongs to exactly one provider.

```mermaid
stateDiagram-v2
    [*] --> pending: checkout
    pending --> released: payout (7.2)
    pending --> disputed: dispute_created<br/>(payout held, share reclaimed)
    released --> disputed: dispute_created<br/>(reversal → negative balance or debt)
    disputed --> pending: won (share re-transferred)
    disputed --> refunded: lost (provider bears amount + dispute fee)
    released --> [*]
    refunded --> [*]
```

1. **`dispute_created`** (webhook, 5.1): all settlements of the charge get `status = disputed` (`dispute` entries)
   and are excluded from payouts. The provider share is reclaimed with `reverse_transfer` right away, so the platform
   is covered while the dispute runs (#2651). If the share was already paid out, the reversal goes against the
   provider balance (negative balance, 6.9).
2. **Evidence:** provider and admin are notified with the Stripe deadline minus 3 days buffer. The provider uploads
   evidence in the dashboard (#2652); in the MVP the admin submits it in the Stripe Dashboard.
3. **`dispute_closed`, won:** Stripe returns the amount to the platform; local_marketplace transfers the reclaimed
   share back to the provider and the settlements return to `pending` (`dispute_won` entries).
4. **`dispute_closed`, lost:** settlements `refunded`. The provider bears the amount as in 7.3 with q = 1, plus the
   **dispute fee** (additional reversal or debt, source `dispute_lost`). The dispute fee is charged to the provider
   only when the dispute is lost; on a won dispute the platform bears it.
5. **Refunds during an open dispute:** Stripe refuses them (`charge_disputed`, confirmed in the Stripe docs). The
   refund adapter checks the payment row first and refuses with a clear message; the cancellation is blocked until
   the dispute is closed.

As implemented (#2651, 2026-12-15), with the ticket's later decisions replacing points 2 and 4:

- **Reclaim:** `local_marketplace\local\dispute_service::opened()` (observer of `dispute_created`) stores a row in
  `local_marketplace_dispute` and sets the payment's pending or released Express settlements to `disputed`; payouts
  skip them. Reclaim = Σ max(0, share) of these settlements, capped by what the transfer still holds
  (`transfer_reverser::transfer_left()`); the rest becomes a debt with source `reversal_failed`. Inquiries
  (`warning_needs_response`) only hold the sale: no reclaim, no contest, no fee.
- **Contest:** the provider decides. `disputes.php?courseid=…` takes evidence files (file area `disputeevidence`),
  a note and a mandatory tick confirming the contest fee, until Stripe's `evidence_details.due_by` minus 3 days.
  Admins get "contest requested" (message `disputeadmin`) and submit the evidence in the Stripe Dashboard. No
  reaction = accepted; Stripe closes it as lost. No appeals.
- **Fees:** taken from Stripe (`dispute_closed` carries `fee` = Σ `balance_transactions[].fee`, never below 0).
  Setting `disputefeerecharge` (default on, pending legal counsel, #2658): on, the fees Stripe keeps become the
  provider's debt (won: dispute fee, source `dispute_fee`; lost: dispute fee + contest fee). Off, the platform bears
  them. `disputecontestfee` (20.00) is only the amount shown at the tick.
- **Won:** `retransfer()` (POST /v1/transfers to the account) returns what was reclaimed plus what was collected on
  the `reversal_failed` debt; that debt is waived ("Anfechtung gewonnen"); settlements `pending` with `dispute_won`
  entries.
- **Lost:** settlements `refunded`; debt `dispute_lost` = Σ max(0, unrefunded − plan part of the commission − share)
  + fees, i.e. the provider bears the payment as in a full refund under the plan (#2650).
- **Idempotency and retries:** reclaim key `marketplace-dispute-<id>-reclaim` (an uncertain answer keeps it),
  return key `marketplace-dispute-<id>-return-<attempts>` (raised only on a refusal). `release_payouts` calls
  `dispute_service::retry()` before paying out; admins are alerted after 3 failed attempts.
- **Cancellation:** new hook `local_shopping_cart\hook\purchase_cancellable`, answered by local_stripeconnect: while
  the payment is `disputed`, `cancel_purchase()` refuses with a clear message and option cancellation skips the
  buyer (the bank pays them back). A lost dispute leaves the payment `disputed`, so it cannot be refunded twice.
- Provider and admins are notified on open, contest request, close and failure (`dispute_notifier`). Covered by
  `local/marketplace/tests/local/dispute_test.php` (before/after payout × won/lost, partial and refused reversal,
  retries, fees off, inquiry, contest, deadline, cancellation). Not tested in the Stripe sandbox yet.

**Own PayPal:** nothing on our side.

### 7.5 canceluntil change and option cancellation

`duedate` is recomputed on `bookingoption_canceluntil_changed` (5.3) and on date changes of the option, using the
rule in 6.1 (Q8, decided 2026-11-18).

| Case | Behaviour |
|---|---|
| `canceluntil` or start moved later, settlement `pending` | `duedate` moves later (within the 90-day limit, 7.2). |
| `canceluntil` or start moved earlier | `duedate` never drops below the customer's deadline from the cart (6.1); if that has passed too, due on the next run. |
| Changed after payout | No money movement. A later customer cancellation uses the "after payout" path of 7.3 (negative balance or debt); the provider who extended the deadline bears that risk. |
| Slots, options with several dates | The event carries the new `canceluntil` per affected booking answer. |
| Provider cancels the whole option | `bookingoption_cancelled` → full refund to all buyers (7.3), also after payout. |
| Provider or admin cancels a single booking | Same path as a customer cancellation; costs per plan. |
| `shopping_cart_history.canceluntil` | Checked 2026-11-18: the cart decides the customer's cancellation right from this value; mod_booking deliberately no longer checks the option's own `canceluntil` and never updates the cart value. **Decision:** it stays unchanged (customer keeps the right promised at purchase); the payout due date takes it into account (6.1). |

### 7.6 Payment mode / plan switch

**Basic rules:**
- The provider's payment account id never changes (#2633); a switch only enables or disables gateways on it.
- Every sale keeps what applied at the time of sale: `mode` from the local_stripeconnect payment row (6.10), commission and
  plan in the settlement (6.1). The refund rule of 7.3 uses the settlement's `planid`, not the current plan.
- `expressaccount` is never overwritten while the provider's Stripe balance still holds unpaid settlements.

| Switch | Behaviour |
|---|---|
| Free → Pro | New plan from now on; commission of existing settlements unchanged. Pro booking features unlocked via `pro_features_enabled` (5.3); provider role gets `moodle/payment:manageaccounts` in the course. |
| Own PayPal enabled (Pro) | PayPal gateway added to the payment account next to Express (combinable, D6); PayPal via Stripe excluded at checkout (5.1). |
| Express disabled (Pro, own PayPal only) | Express gateway disabled for checkout. Held Express settlements are still released by the payout task. |
| Express enabled again (Pro) | Only usable with completed Express onboarding (`transfersactive`, `payoutsenabled`). |
| Checkout started before a switch | Settled by the payment row's `mode`, not by the provider's current mode. |
| Pro → Free (cancelled or failed renewal after grace period) | Plan history row; own gateways disabled for checkout, `moodle/payment:manageaccounts` removed, Pro features locked. Back to Express; offers unbookable until Express onboarding is complete (computed "can sell", 6.4). |
| Express disconnected / reconnected (#2646) | Offers unbookable while disconnected; held funds stay in the provider's Stripe balance and are released by the task once payouts work again. |

**Pro subscription (Q2, decided):** billed through local_shopping_cart subscriptions; the downgrade is triggered by a
failed renewal there (`subscription_payment_failed`) after the grace period.

## 8. Implementation order

**Principle:** first a vertical slice — one Free provider end to end in Stripe test mode (provider created by admin,
Express onboarding, purchase, held funds, payout release) — then breadth. Each step lands with green tests; plugins
without local_marketplace keep working at every step (section 4).

| Phase | Goal | Tickets | Notes |
|---|---|---|---|
| 0 | Prerequisites | new: Stripe setup | Moodle 5.3 dev environment (Q1); Stripe platform test account with Connect (Accounts v2); PayPal marketplace eligibility, EPS/SEPA; Connect webhook endpoint; minimum platform balance; open Stripe points of Q9 |
| 1 | Foundations (parallel) | #2628, #2633, #2644 | paygw_stripe on Moodle 5.3 + hook `checkout_session_params` (upstream PR); local_stripeconnect skeleton + tables (6.10); seller key, hooks of 5.2, `requireitemaccount`; marketplace skeleton with provider and plan tables (6.4–6.6) |
| 2 | Money in (vertical slice) | #2632, #2646, #2629, #2630, #2648, #2642 | Express account (manual payouts, `debit_negative_balances`), onboarding, destination charge with application fee hook, webhooks, settlements, `option_purchasable`. Provider created by admin |
| 3 | Payout release | #2649, #2640 | Payout task, payout table, `bookingoption_canceluntil_changed` |
| 4 | Money back | #2631, #2636, #2637, #2650, #2651 | Refund with Stripe flags, credits off, refund table + adapters (6.11), debt table (6.9), disputes |
| 5 | Tax and receipts | #2643, #2635, #2634, #2653 | Can start in parallel with phase 2 (#2629 needs tax before the session). Commission invoices are needed for Free providers too |
| 6 | Self-service and terms | #2645, #2658 | Signup from template, provider terms + customer T&Cs |
| 7 | Pro | #2647, Pro gate (new ticket, 5.3), #2660, #2638, #2639 | Plans + subscription via local_shopping_cart (Q2), per-provider Pro gate, own PayPal, provider coupons, cashier (no commission, Q5) |
| 8 | Provider tools and compliance | #2652, #2654, #2655, #2661 | Dashboard (balances and payouts via Express dashboard login link), DAC7, control report, pricing page |
| After MVP | Own Stripe | #2659 | Direct charges on the provider's own Stripe account |

**Go-live gate for the first real Free provider:** phases 0–6 complete, plus a basic dashboard (#2652) and DAC7 data
collection at onboarding (#2654; the yearly report can follow before the first reporting deadline). Legal review of
Q6 and the provider terms (#2658) must be done before live keys are used.

**Basic dashboard as implemented (#2652, 2026-12-09):** read-only page `local/marketplace/statement.php?courseid=…`
(provider course › More › Statement; admins via the provider list). Four totals from settlements and payouts: not due
yet, due (open Express net), paid out (confirmed payouts), fees (commission + small-payout fee entries). Below, all
sales (Express and direct, with refunded amount from cart refund rows of #2637) and payouts, 25 per page, plus the
Stripe Express dashboard link. Settlements do not record customer refunds yet, so the totals do not subtract them
until #2650. No CSV export or filters yet.

**Sandbox test (#2905, 2026-12-09):** Stripe sandbox "Connect Express Sofabooking AT"; dev sites without a public
URL get events through `stripe listen`, whose signing secret is stored for both endpoints with
`cli/register_webhooks.php --paymentaccountid=<platform> --listensecret=whsec_…`. Tested: Express onboarding,
`account.updated`, Checkout as destination charge with application fee, settlement and statement page, cart
cancellation refunded through Stripe with partial fee refund. Found and fixed: online sales did not write the seller
account to the ledger (`accountid` empty, so no settlement); `add_record_to_ledger_table()` now fills it from the
cart's gateway payment, else from the item's payment account (`seller_account::ledger_paymentaccountid()`). Also fixed:
a status read right after the onboarding return overwrote a newer `account.updated` ("active") with a stale
"inactive" from the v2 account view; `get_account_status()` now takes transfers and payouts from the v1 account (the
webhook's source; requirements and identity stay v2), and the hourly task `refresh_onboarding` reads every provider
still pending (heals lost events). Also fixed: requirements showed raw Stripe field names, and v1 keys (webhook)
and v2 names (status read) never matched, so every switch mailed the provider again; `apply_status()` now stores
topics (`requirement_topics`: company, business profile, personal, persons, document, bank account, terms, other),
shown and mailed by name. Also fixed: Checkout showed the item as "local_shopping_cart / main / <id>";
paygw_stripe now asks the owning component through the hook `purchase_description`, and the cart answers with its
item names ("Yoga Basics + 2 more", fees only if nothing else is in the cart). Promotion codes are off in mode express
(`allow_promotion_codes` false, `discounts` removed), because a code lowers the charge while the application fee and
the payment row keep the full price; discounts go through the provider's cart coupons. An e.U. was created as company,
so Stripe asked for managers and owners; an e.U. is a sole proprietorship, which Stripe registers as individual. The
choice now reads "Individual or sole proprietorship (e.g. e.U.)" / "Company or association", and the provider form
refuses "company" when legal name or form names an e.U. Payout confirmed on 2026-12-14, see 6.9.

**Refunds in settlements as implemented (#2650 part 1+2, 2026-12-11):** local_marketplace observes `item_refunded`
and records on the sale's settlement an entry `refund` (−amount reversed from the transfer, from
`local_stripeconnect_refund.reversedamount`) and `commission_refund` (+plan fee returned, `feeamount`); reference is
the Stripe refund id (or `cartrefund-<row>` for refunds outside Stripe), so a repeated event records nothing new.
Direct sales get only the `refund` entry. A pending sale refunded in full becomes `refunded` (statement state
"Refunded"). Negative settlements (the processing part a full refund leaves, or a refund after the payout) are
returned first by `settlement_service::due()` / `offsets()`; `release()` covers them with the sales of the payout,
oldest first, partially if needed; refunded or paid-out settlements keep their status and payout, `reopen()` also
reverses the offset entries of a returned payout. Statement totals subtract refunds; negative rests count as due;
returned commission lowers the fees. Option cancellation: local_marketplace observes `bookingoption_cancelled`; for
options with marketplace sales it calls the new `shopping_cart::cancel_purchases_of_item()`, which cancels every
successful purchase without permission, deadline or component callback and pays the full open price back (refund
row when credits are off). The shared tail of `cancel_purchase()` moved to `book_cancellation()`. Debt rows:
see 6.9. Cart cancellation confirmed in the sandbox on 2026-12-14 (25.00 reversed, 0.86 of the
1.66 fee returned).

**Refund after a lost checkout webhook (#2650, 2026-12-14):** the sandbox test showed a payment row still `open`
because `checkout.session.completed` never arrived. `refund_service` then took the payment for a platform payment and
would have refunded it without `reverse_transfer`, at the platform's cost. Now the PaymentIntent found by metadata is
checked: if it belongs to a connected account, the row is completed first (ids, `succeeded`, or `disputed`) and the
refund runs as express refund. Without a fitting row the refund fails (retries, then admin notice) instead of running
plainly. An open checkout younger than a day that Stripe's search does not know yet also fails and is retried.

**Pro go-live:** phase 7. All four plans (Q3) launch together; Premium and Business need their plan rows and
feature flags in phase 7 as well.

## 9. Open questions

| # | Question | Owner |
|---|---|---|
| Q1 | Dev/test environment on Moodle 5.3 (current checkout is 5.0.3+) – **in progress (Georg)** | Dev |
| Q2 | Pro subscription billing – **decided 2026-11-18, corrected 2026-11-23:** local_shopping_cart subscriptions, which run on Stripe subscriptions via paygw_stripe (D12). Stripe's retry and dunning settings apply; no own retry logic | Mgmt |
| Q3 | Plans at launch – **decided 2026-11-18:** all four (Free, Pro, Premium, Business), Business offered at launch | Mgmt |
| Q4 | Per-provider Pro gate in mod_booking (`pro_features_enabled`, 5.3) – ticket drafted 2026-11-18, to be created | Dev |
| Q5 | Commission on offline payments – **decided 2026-11-18:** no commission or fees on offline payments (cashier, cash, bank transfer) in any plan | Mgmt |
| Q6 | PSD2 – **assessed 2026-11-18 (section 12):** low risk with variant B if the conditions in section 12 are met. Not legal advice; confirmation of the three questions in 12 by payments counsel before live keys | Legal |
| Q7 | ~~Funds segregation~~ – **obsolete 2026-11-18:** with destination charges no provider money sits in the platform balance | – |
| Q8 | Payout due date – **decided 2026-11-18:** `max(option canceluntil, customer deadline from the cart, option start)` (6.1) | Mgmt |
| Q9 | Stripe facts, status 2026-11-18 (Stripe docs): **(b)** 90-day manual payout limit for all countries except US/TH – confirmed. **(c)** with platform-borne losses a reversal makes the provider balance negative – confirm in test mode. **(e)** manual payouts via Balance Settings API (`payments.payouts.schedule.interval = manual`) – confirmed. **Still open with Stripe:** (a) PayPal marketplace eligibility (our model fits the documented criteria; request needed); (d) pro rata application fee refund on partial refunds of PayPal payments (docs only exclude multicapture; test in test mode); (f) whether `debit_negative_balances` debits EU/SEPA bank accounts (docs contradict each other) | Stripe |

## 10. Alternatives considered

**Payment model**

| Alternative | Why not chosen |
|---|---|
| **Separate charges and transfers (SC&T)** – the first draft of this ADR | Most own payment logic (transfer scheduler, aggregation, reversals, commission and refund maths, debts). Provider money sits in the platform balance until `canceluntil`: payout safety (#2655), PSD2 question (Q6), funds segregation (Q7). Kept as the option for phase 2 multi-provider carts. |
| Destination charges with `on_behalf_of` | PayPal via Stripe does not support `on_behalf_of`; connected accounts would need `card_payments`. |
| Direct charges on Express accounts | Least own logic, but no PayPal via Stripe; Stripe-owned loss liability for Express is still a preview; provider on the card statement. Reconsider if PayPal via Stripe is dropped. |
| Stripe Connect Custom accounts | Own onboarding UI and dashboard, more compliance burden for the platform. |
| Fixed automatic payout schedule (no hold until `canceluntil`) | Simplest, but refunds after payout would regularly hit negative provider balances. Rejected 2026-11-18. |
| Reserves to hold funds beyond 90 days | Extra logic per long-lead booking; the 90-day risk is accepted instead (D5). |
| Passing the Stripe fee pro rata to providers on refunds | One extra reversal per refund; priced into the commission instead (D10). |
| Manual payouts (IBAN / PayPal) by staff | Operational effort and error risk; contradicts "sofabooking never handles payouts manually". |

**Architecture**

| Alternative | Why not chosen | Section |
|---|---|---|
| New seller hook / `sellerid` column in the cart | Payment account already is a per-item key, ledger stores `accountid` (#2633). | 3, D3 |
| Gateway implements a local_shopping_cart refund interface | Reverses the dependency direction; refund adapters in the cart instead. | 5.1 |
| Gateway calls local_marketplace for commission | Gateway would know the marketplace; gateway hooks `application_fee` / `refund_application_fee` instead. | 5.1 |
| Webhooks in local_shopping_cart (`webhooks/stripe.php`) | Gateway would depend on the cart; own endpoint in the gateway. | 5.1 |
| Extend `local\callback\service_provider` with seller methods | It is per item component, not per seller; separate hooks instead. | 5.2 |
| Detect `canceluntil` changes from `bookingoption_updated.changes` | `canceluntil` is derived; dedicated event after recomputation instead. | 5.3 |
| Site-licence fallback for the Pro check without context | Would unlock Pro for Free providers; fail closed instead. | 5.3 |
| Decimal amounts / mutable settlement columns | Rounding errors, no history for multiple partial refunds; integer cents + append-only entries. | 6 |
| Recomputing Stripe's amounts in Moodle | Two sources of truth; Stripe's application fee, fee refund and reversal amounts are recorded as they are. | 6 |
| Stripe account id on the provider | Second source of truth next to local_stripeconnect's account settings. | 6.4 |
| Connect built into the paygw_stripe fork | Merge conflicts with every upstream change of checkout, config form or webhook. | 5.1, D11 |
| Separate copied gateway `paygw_stripeconnect` | Diverges from upstream from day one; duplicated Stripe code and a second checkout path. | 5.1, D11 |
| Single provider status incl. "onboarding" | Drifts from Stripe; "can sell" computed from facts. | 6.4 |
| Plans as fixed admin settings | New plans would need code (#2661 has four). | 6.6 |
| Refund status in the ledger | Breaks "completed only, insert only"; separate refund table. | 6.11 |
| Stripe Tax / Avalara | Without `on_behalf_of` the platform is settlement merchant; Stripe Tax cannot attribute sales to providers (#2635). | 3, D8 |

## 11. Consequences and risks

**Positive**
- Stripe retains the commission, moves the provider share and splits refunds; local_marketplace only computes the
  commission and decides when held money is paid out.
- The platform balance contains only sofabooking's own money: automatic platform payouts are safe, #2655 shrinks to a
  control report, funds segregation is not needed.
- Held provider money sits in the provider's own Stripe balance, which simplifies the PSD2 question (Q6).
- Before payout every refund and dispute reversal is covered by the held funds; negative balances afterwards are
  recovered by Stripe (netting, SEPA debit).
- Without local_marketplace every plugin behaves as today; non-marketplace sites are unaffected.
- Commission and plan are snapshotted per sale; plan changes never rewrite history.

**Negative and risks**

| Risk | Impact | Mitigation |
|---|---|---|
| Stripe pays out held funds after 90 days (non-US) | Refunds of long-lead bookings after that date are no longer covered by held funds; the due date rule (6.1, incl. option start) makes long holds more frequent | Accepted (D5); negative balance netting and bank debit; debts as last resort (6.9) |
| PayPal refunds only within 180 days of payment | A late cancellation could not be refunded to PayPal | PayPal hidden at checkout when the due date is more than 170 days away (5.1, `excluded_payment_methods`) |
| Destination-charge refunds are debited from the platform balance first | Refunds stay `pending` when the platform balance is low (e.g. right after an automatic platform payout) | Minimum platform balance that is never paid out (7.3) |
| Platform bears disputes and unrecoverable negative balances (Express: losses on the platform) | Credit risk from providers | Immediate reversal on `dispute_created`; `debit_negative_balances`; debts, invoice and sales block (6.9) |
| Platform bears the Stripe fee on refunds | Pro refunds can be slightly loss-making for the platform | Priced into the commission (D10); review with real refund rates |
| One destination per charge | Multi-provider checkout (phase 2) needs SC&T as a second charge path | Accepted; one provider per cart in the MVP (D4) |
| Card statement shows sofabooking | More "unrecognized charge" disputes | `statement_descriptor_suffix` with the seller name; seller name on receipts |
| Payment account copied into every item | Duplicates, templates, restore could pay the wrong provider | `validate_item_paymentaccount`, server-side `fixed_item_paymentaccount` (5.2) |
| One core payment account per provider | Admin account list grows | Filter / archive in the admin UI |
| Fail-closed Pro gate | Features missing for Pro providers where a call site has no context yet | Migrate the call sites before Pro go-live; missing contexts surface as bugs |
| Unverified Stripe behaviour | Wrong assumptions in refund, dispute and payout flows | Q9 confirmed with Stripe and tested in test mode before phase 4 |
| Accounts v2 is the newer Stripe API | Fewer examples, preview parameters | Pin the API version; gateway API (5.1) hides Stripe details |
| Own tax calculation | Maintenance of EU rate tables, liability for wrong rates | Rates in one place with tests (#2635); review by tax advisor |
| local_stripeconnect depends on internal classes of paygw_stripe (`stripe_service_factory`, checkout service) | Upstream refactorings can break the Connect layer | Fork stays an upstream mirror + one hook (upstream PR); CI of local_stripeconnect runs against the current fork; breakage shows as red tests |
| Upstream does not accept the hook PR | Small patch carried in the fork | Patch limited to the hook class + one dispatch call; merged on every upstream update |
| New hooks are public API of local_shopping_cart, mod_booking and local_stripeconnect | Hard to change once local_marketplace depends on them | Keep hook classes small and stable; document them |
| Moodle 5.3 baseline only | No support for existing 4.5 sites | Marketplace features only on sofabooking; other sites unaffected |

## 12. Regulatory assessment (PSD2, Q6)

Research 2026-11-18 (EBA Q&A, Stripe PSD2 guides, PSD3/PSR commentary). This is a technical assessment, not legal
advice.

**Two separate questions:**
1. **Does sofabooking itself provide a payment service (e.g. money remittance)?** Under PSD2 (Austria: ZaDiG 2018)
   a platform that receives money for a seller provides a payment service unless an exclusion applies (EBA Q&A
   2020_5355). With Stripe Connect the funds sit in Stripe-titled accounts; the regulated service is provided by
   Stripe (Stripe Technology Europe Ltd., e-money institution); the platform has no access to or control over those
   accounts (Stripe PSD2 FAQ). With **variant B** provider money never sits in the platform balance; it goes straight
   into the provider's own Stripe balance. The platform balance only contains its own commission.
2. **Commercial agent exclusion (Art. 3(b) PSD2) as a second line:** a B2C platform can rely on it if it is
   authorised by the payee to negotiate or conclude the sale and does **not** also act for the payer (EBA Q&A
   2020_5354). The agent model (#2627: provider is seller, platform concludes sales on the provider's behalf) fits.
   The PSR (political agreement 2025, adoption expected 2026) narrows this exclusion; the model should therefore
   not depend on it alone. Point 1 is the main argument.

**Result:** with variant B the money flow matches the setup Stripe designed for PSD2 compliance of marketplaces.
Holding money until the due date is a payout delay on the provider's own Stripe balance, agreed in the provider
terms, not the platform holding customer funds. The risk is assessed as **low**, provided these conditions hold:

| Condition | Where in this ADR |
|---|---|
| Provider money never enters the platform balance (no SC&T in the MVP) | D1, 7.0 |
| Platform acts only for the provider: provider terms authorise sofabooking as commercial agent to conclude sales, collect payments via Stripe, deduct the commission and release payouts after the due date | #2658 (Part A) |
| Customer contracts with the provider; no customer-side mandate of the platform | #2658 (Part B), D3 |
| No stored value held for customers (credits would look like e-money) | D7, #2636 |
| Coupons are provider-funded discounts, not platform money | #2638 |

**Open for payments counsel** (three yes/no questions instead of a general review):
1. Is the agent model with Stripe Connect destination charges (no `on_behalf_of`, platform as settlement merchant)
   outside the scope of ZaDiG 2018 for sofabooking, because Stripe provides the payment service?
2. Is the payout delay until the due date (6.1) on the provider's Stripe balance permissible as a contractual
   arrangement in the provider terms?
3. Does the PSR, in its adopted form, change the answer to 1 or 2, and from which date?

Watch: Stripe announced changes to Connect for marketplaces in view of PSD3/PSR.

## 13. Component architecture

Overview of all components and their internal structure. Design rules: no god classes, at most ~900 lines per
class, thin entry layer, pure calculation classes for money rules, external systems only behind adapters.

### 13.1 Components and dependencies

```mermaid
flowchart TB
    subgraph Moodle
        MB[mod_booking<br/>booking options]
        SC[local_shopping_cart<br/>cart, ledger, receipts, refunds]
        PG[paygw_stripe<br/>upstream fork + 1 hook]
        GW[local_stripeconnect<br/>Connect layer]
        MP[local_marketplace<br/>providers, plans, commission, payouts]
        CP[core_payment]
    end
    ST[(Stripe<br/>platform + Express accounts)]
    PP[(PayPal<br/>provider's own account)]

    MB -->|items, service_provider| SC
    SC -->|get_payable, deliver_order| CP
    CP --> PG
    CP --> PPGW[core paygw_paypal]
    GW -. hook checkout_session_params,<br/>Stripe client factory .-> PG
    PG <-->|checkout, subscriptions, webhook| ST
    GW <-->|Connect API + webhooks| ST
    PPGW <--> PP

    MP -. hooks + events .-> MB
    MP -. hooks + events .-> SC
    MP -. hooks + events + public API .-> GW
```

Dependencies point one way only (section 4): local_marketplace attaches to the other plugins exclusively through
hooks and events; no other plugin references local_marketplace.

### 13.2 Additions per plugin

| Plugin | Type | Main classes (proposal) |
|---|---|---|
| **paygw_stripe** | Existing fork (upstream mirror) | Only `hook\checkout_session_params` + dispatch in `local\service\checkout_service::generate_payment()` (upstream pull request); Moodle 5.3 compatibility |
| **local_stripeconnect** | New, depends on paygw_stripe | `local\account_settings` (per payment account: mode, `expressaccount`), `local\client_provider` (Stripe client via paygw_stripe's `stripe_service_factory`, injectable for tests), `local\checkout_params` (callback for `checkout_session_params`: platform / express), `api\payments`, `api\refunds`, `api\payouts` (balance, payout, reversal), `api\accounts` (Express, links, status), `hook\application_fee`, `hook\refund_application_fee`, `hook\excluded_payment_methods`, `webhook\account_endpoint`, `webhook\connect_endpoint`, `webhook\handler\*` (one handler per event type), `event\*`, `task\purge_event_payloads` |
| **local_shopping_cart** | Extensions | `hook\*` (six hooks of 5.2), `local\refund\adapter_interface`, `local\refund\stripeconnect_adapter`, `local\refund\external_adapter` (PayPal), `local\refund\refund_service`, `event\item_refunded`, settings `requireitemaccount`, `disablecredits`, ledger columns `refundid`, `parentledgerid` |
| **mod_booking** | Extensions | `hook\option_purchasable`, `hook\pro_features_enabled`, `event\bookingoption_canceluntil_changed` + change detection after save, availability condition "seller active", option field tax category |
| **local_marketplace** | New | see 13.3 |

### 13.3 Internal structure of local_marketplace

```mermaid
flowchart TB
    subgraph Entry[Entry layer: thin, no business logic]
        HC[hook_callbacks<br/>cart, booking and gateway hooks]
        OB[observers<br/>checkout_completed, item_refunded,<br/>dispute_*, payout_*, connected_account_updated,<br/>bookingoption_canceluntil_changed]
        TK[tasks<br/>release_payouts, control_report,<br/>monthly_invoices, dac7]
        UI[pages and forms<br/>onboarding, payment settings,<br/>dashboard, admin]
    end

    subgraph Services[Business logic: services]
        PS[provider_service<br/>can_sell]
        PL[plan_service]
        ON[onboarding_service]
        CC[commission_calculator<br/>pure]
        DC[duedate_calculator<br/>pure]
        SE[settlement_service]
        PO[payout_service]
        RP[refund_policy_service]
        DI[dispute_service]
        DB[debt_service]
        IN[invoice_service]
        DA[dac7_service]
        TE[terms_service]
    end

    subgraph Integration[Integration: adapters]
        GC[gateway_client<br/>wraps local_stripeconnect API]
        CCL[cart_client<br/>ledger, history, trigger refunds]
    end

    subgraph Persistence[Persistence: core persistent]
        T1[(provider, provider_taxdata,<br/>plan, provider_plan_history,<br/>terms_acceptance)]
        T2[(settlement, settlement_entry,<br/>payout, debt, debt_payment)]
    end

    HC --> PS & CC & DC & RP
    OB --> SE & PO & DI & RP & PS
    TK --> PO & IN & DA & SE
    UI --> PS & ON & PL & TE
    Services --> Integration
    Services --> Persistence
```

- **Entry layer** (hook callbacks, observers, tasks, pages) only receives and delegates to a service.
- **Pure calculation classes** `commission_calculator` and `duedate_calculator` have no database and no Stripe
  access; the money rules live there and are unit-tested in isolation.
- **Integration adapters** `gateway_client` and `cart_client` are the only classes that call other plugins; they are
  replaced by mocks in tests, so services stay independent of Stripe.
- **Persistence:** one `core\persistent` class per table; money movements are append-only (`settlement_entry`,
  `debt_payment`).

### 13.4 Where data lives

| Data | Location | Source of truth |
|---|---|---|
| Sale, tax, payment account, customer's cancellation deadline | local_shopping_cart ledger and history | Cart |
| Payment, charge, transfer, application fee, refunds | `local_stripeconnect_payment`, `local_stripeconnect_refund` | Stripe (mirrored) |
| Provider's `acct_…` | `local_stripeconnect_account.expressaccount` (per payment account) | local_stripeconnect |
| Stripe customers, products, checkout sessions, subscriptions | paygw_stripe tables | paygw_stripe (upstream) |
| Provider, plan, tax data, terms acceptances | local_marketplace tables | Marketplace |
| Share per sale, due date, payouts, debts | `settlement`, `settlement_entry`, `payout`, `debt` | Marketplace (amounts from Stripe) |
| Provider balance and payouts | Express account | Stripe |

### 13.5 Lifecycle of a sale

1. **Book:** `option_purchasable` checks that the provider can sell.
2. **Cart:** payment account validated, one-provider lock.
3. **Checkout:** commission via `application_fee` hook, destination charge created.
4. **Payment:** Stripe splits the money; webhook → `deliver_order` → ledger → booking.
5. **Settlement:** `checkout_completed` → settlement with due date (6.1).
6. **Hold:** money in the provider's Stripe balance; `canceluntil` / start changes move the due date.
7. **Payout:** `release_payouts` after the due date (7.2).
8. **Exceptions:** refunds (7.3), disputes (7.4), debts (6.9).
