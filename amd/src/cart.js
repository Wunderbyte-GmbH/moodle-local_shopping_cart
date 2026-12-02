/* eslint-disable camelcase */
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

/*
 * @package    local_shopping_cart
 * @copyright  Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Templates from 'core/templates';

import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';

import {confirmPayment} from 'local_shopping_cart/cashier';
import {discountModal} from 'local_shopping_cart/cashier';
import {showNotification} from 'local_shopping_cart/notifications';

import DynamicForm from 'core_form/dynamicform';

import {
    get_strings as getStrings,
    get_string as getString
}
    from 'core/str';
import {modifyTimeModal} from './cashier';
import {notifyChange} from 'local_shopping_cart/cart_channel';

export var interval = null;
export var visbilityevent = false;
let pageinitialized = false;

// Debounce timer for the state of the add-to-cart buttons, see scheduleButtonStateUpdate.
let buttonstatetimer = null;

// Identifies the add-to-cart control that had focus when it was activated, so focus can be put back
// after mod_booking has swapped the button markup. See restorePendingFocus().
let pendingfocusbutton = null;

// This file inits the cart on every page, on checkout and cashier.
// The cart is always loaed entirely and replaced via css.
// The cashiers cart are identified in the DOM via userid -1 (CASHIERUSER).
// The translation to real userids is done in the PHP only.

const CASHIERUSER = -1;

const SELECTORS = {
    SHOPPING_CART_ITEM: '[data-item="shopping_cart_item"]',
    // Without a tag name on purpose: the control is a <button>, or a <span> when it is rendered
    // inside a "book on detail page" link.
    ADDTOCARTBUTTON: '[data-objecttable="local_shopping_cart"][data-itemid][data-component][data-area]',
    CHECKOUTLINK: '.shopping-cart-checkout-link',
    NAVBARCONTAINER: '#nav-shopping_cart-popover-container .shopping-cart-items-container',
    TRASHCLASS: 'fa-trash-o',
    DISCOUNTCLASS: 'shoppingcart-discount-icon',
    MODIFYTIMECLASS: 'shoppingcart-modifytime-icon',
    BADGECOUNT: '#nav-shopping_cart-popover-container div.count-container',
    POPOVERTOGGLE: '#nav-shopping_cart-popover-container [data-region="popover-region-toggle"]',
    COUNTDOWN: '#nav-shopping_cart-popover-container span.expirationtime',
    CASHIERSCART: 'div.shopping-cart-cashier-items-container',
    CHECKOUTCART: 'div.shopping-cart-checkout-items-container',
    PRICELABELCHECKBOX: '.sc_price_label input.usecredit-checkbox',
    INSTALLMENTSCHECKBOX: '.sc_price_label input.useinstallments-checkbox',
    PRICELABELAREA: '.sc_price_label',
    CHECKOUTBUTTON: '#nav-shopping_cart-popover-container #shopping-cart-checkout-button',
    PAYMENTREGIONBUTTON: 'div.shopping_cart_payment_region button',
    ACCEPTTERMS: '#accepttermsandconditions',
    VATNUMBERVOLUNTARILY: '#vatnumbervoluntarily',
    CHECKVATNRFORM: 'div.form_vatnrchecker',
    INCREASEBUTTON: 'increase',
    DECREASEBUTTON: 'decrease',
    SHOPPINGCARTITEM: '[data-itemid]',
    COUPONINPUT: 'input[data-id="couponcode"]',
    COUPONAPPLY: 'button[data-id="applycoupon"]',
};
/**
 *
 * @param {*} expirationtime
 */

export const init = (expirationtime, nowdate) => {

    initTimer(expirationtime, nowdate);

    // We might have more than one container.
    let containers = [];
    containers = document.querySelectorAll(SELECTORS.NAVBARCONTAINER
        + "," + SELECTORS.CASHIERSCART
        + "," + SELECTORS.CHECKOUTCART);

    containers.forEach(container => {

        // Init might be called more than once (e.g. from the navbar popover and from the checkout page).
        // Make sure we attach the click listener to each container only once.
        if (container.dataset.cartinitialized) {
            return;
        }
        container.dataset.cartinitialized = 'true';

        container.addEventListener('click', event => {

            // Decide the target of the click. The icon buttons carry their icon in a nested <i>,
            // so the click target can be the icon - resolve to the button holding the classes
            // and data attributes.
            const element = event.target.closest('button') ?? event.target;
            const parent = element.closest(SELECTORS.SHOPPINGCARTITEM);

            // Clicks land on the container as a whole, so they also arrive from the heading, the
            // total or the empty area around the items. Without this the handler threw on the null
            // reference for every one of them.
            if (!parent) {
                return;
            }

            const userid = parent.dataset.userid ? parent.dataset.userid : 0;
            const component = parent.dataset.component ?? '';
            const area = parent.dataset.area ?? '';
            const itemid = parent.dataset.itemid ?? 0;

            if (element.classList.contains(SELECTORS.TRASHCLASS)) {
                deleteItem(itemid, component, area, userid);
            } else if (element.classList.contains(SELECTORS.DISCOUNTCLASS)) {
                discountModal(event);
            } else if (element.classList.contains(SELECTORS.MODIFYTIMECLASS)) {
                modifyTimeModal(event);
            } else if (element.dataset.action == SELECTORS.INCREASEBUTTON) {
                event.preventDefault();
                event.stopPropagation();
                increaseItem(itemid, component, area, userid);
            } else if (element.dataset.action == SELECTORS.DECREASEBUTTON) {
                event.preventDefault();
                event.stopPropagation();
                decreaseItem(itemid, component, area, userid);
            }
        });
    });

    // The listeners below are page (document) level listeners, we must not attach them twice,
    // even when init is called more than once.
    if (pageinitialized) {
        return;
    }
    pageinitialized = true;

    // Re-init cart on page reload or navigation to another page - required for 2-digit price precision visibility.
    document.addEventListener("readystatechange", () => {
        if (document.readyState !== 'loading') {
            reinit();
        }
    });

    if (visbilityevent == false) {
        document.addEventListener("visibilitychange", function() {
            visbilityevent = true;
            if (document.visibilityState === 'visible') {
                reinit();
            }
        });
    }

    // Initially, we need to add the zeroPriceListener once.
    const paymentbutton = document.querySelector(SELECTORS.PAYMENTREGIONBUTTON);
    if (paymentbutton) {
        const data = {
            price: paymentbutton.dataset.price,
            currency: paymentbutton.dataset.currency,
        };
        addZeroPriceListener(data);
        addCheckoutModalListener();
    }

    const accepttermsbutton = document.querySelector(SELECTORS.ACCEPTTERMS);
    if (accepttermsbutton && paymentbutton) {
        addAcceptTermsListener(accepttermsbutton, paymentbutton);
    }

    initVATNRChecker();
};

const initVATNRChecker = () => {

    const vatnrchecker = document.querySelector(SELECTORS.CHECKVATNRFORM);

    if (vatnrchecker) {
        const vatnrcheckerform = new DynamicForm(
            vatnrchecker,
            'local_shopping_cart\\form\\dynamicvatnrchecker'
        );

        vatnrcheckerform.addEventListener('change', (e) => {

            // eslint-disable-next-line no-console
            console.log(e.target.checked, e.target.name);

            if (!e.target.name) {
                return;
            }

            if (e.target.name == 'usevatnr'
                && e.target.checked === false) {

                // eslint-disable-next-line no-console
                console.log(e.target.value);

                vatnrcheckerform.submitFormAjax();
            }
        });

        // After submitting we want to reload the window to update the rule list.
        vatnrcheckerform.addEventListener(vatnrcheckerform.events.FORM_SUBMITTED, () => {

            vatnrcheckerform.load();
            // eslint-disable-next-line no-console
            console.log('form submitted');

            reinit();
        });
    }

};

/**
 * Initializes delegated add-to-cart button handling.
 */
export const buttoninit = () => {

    const container = document.querySelector('body'); // or a closer wrapper if known
    if (!container) {
        return;
    }

    // Every rendered button calls this function, so the state update is scheduled (and thereby
    // collapsed into one run). It is needed here because the buttons arrive from the server in their
    // default state: without it, an item that is already in the cart looked bookable until some
    // other action happened to trigger a cart reload.
    scheduleButtonStateUpdate();

    // Add one event listener only once
    if (!container.dataset.cartDelegated) {
        container.dataset.cartDelegated = 'true';

        observeRenderedButtons();

        container.addEventListener('click', (e) => {
            const button = e.target.closest(SELECTORS.ADDTOCARTBUTTON);
            if (!button) {
                return;
            }

            // Ensure dataset values
            const { itemid, component, area } = button.dataset;
            let userid = button.dataset.userid?.trim() ? button.dataset.userid : 0;

            // Skip nojs buttons
            if (button.dataset.nojs) {
                return;
            }

            // Remember the control while it still exists: several flows replace the button markup
            // right after this (see observeRenderedButtons), which destroys the focused element.
            // Only relevant when it actually has focus, i.e. when it was reached by keyboard.
            pendingfocusbutton = document.activeElement === button
                ? {itemid, component, area}
                : null;

            // Keep button state up to date
            toggleActiveButtonState(button);

            // Blocked buttons do nothing
            if (button.dataset.blocked === 'true') {
                return;
            }

            if (button.classList.contains('disabled')) {
                e.preventDefault();
                e.stopPropagation();
                // DeleteItem(itemid, component, area);
            } else {
                addItem(itemid, component, area, userid);
            }
        });

        // An <a href> reacts to ENTER only, SPACE scrolls the page instead. The checkout control
        // looks like a button and is announced as one (role="button"), so it has to react to SPACE
        // as well - otherwise the announced role and the actual behaviour disagree (WCAG 4.1.2).
        // The href is kept, so ENTER, mouse clicks and "open in new tab" keep working natively and
        // the control still leads somewhere if this script never runs.
        container.addEventListener('keydown', (e) => {

            if (e.key !== ' ' && e.key !== 'Spacebar') {
                return;
            }

            const link = e.target.closest(SELECTORS.CHECKOUTLINK);

            if (!link) {
                return;
            }

            // Without this the page scrolls down as well as following the link.
            e.preventDefault();
            link.click();
        });
    }
};

/**
 * Re-apply the cart state to add-to-cart controls that appear in the DOM after a re-render.
 *
 * Those controls come from the server in their default state ("add to cart"). Several flows replace
 * them without knowing about the cart: deleting an item reloads every wunderbyte table, mod_booking
 * swaps the button markup after booking, table filters and infinite scroll render new rows. Until
 * now nothing restored the state afterwards, so removing one item out of several made every button
 * on the page claim that its item was no longer in the cart.
 */
function observeRenderedButtons() {

    const body = document.querySelector('body');

    if (!body || body.dataset.cartStateObserved) {
        return;
    }
    body.dataset.cartStateObserved = 'true';

    const observer = new MutationObserver(mutations => {

        const rendersbutton = mutations.some(mutation => Array.from(mutation.addedNodes).some(node =>
            // Element nodes only: switching a label writes a text node, which must not retrigger us.
            node.nodeType === 1
            && (node.matches(SELECTORS.ADDTOCARTBUTTON) || node.querySelector(SELECTORS.ADDTOCARTBUTTON))
        ));

        if (!rendersbutton) {
            return;
        }

        scheduleButtonStateUpdate();
    });

    observer.observe(body, {childList: true, subtree: true});
}

/**
 * Update the state of all add-to-cart buttons once, after the current burst of changes.
 *
 * A reload inserts its rows in several batches and every rendered button asks for an update, so the
 * calls are collapsed into a single run.
 */
function scheduleButtonStateUpdate() {

    clearTimeout(buttonstatetimer);
    buttonstatetimer = setTimeout(() => {
        toggleActiveButtonState();
        restorePendingFocus();
    }, 100);
}

/**
 * Put focus back on an add-to-cart control that was replaced while it had focus.
 *
 * mod_booking swaps the button markup after booking (see observeRenderedButtons). Removing the
 * focused element drops focus to <body>, and browsers then continue tabbing from the position the
 * element used to have - so the next TAB landed on the freshly rendered button again instead of
 * moving on to the checkout link behind it. Restoring focus keeps the keyboard user where they
 * were and makes the checkout link the next stop, which is the whole point of putting it there.
 *
 * Only fires when focus really was lost, so it can never pull focus away from somewhere the user
 * has moved on to in the meantime.
 */
function restorePendingFocus() {

    const target = pendingfocusbutton;
    pendingfocusbutton = null;

    if (!target) {
        return;
    }

    // Anything other than <body> means focus is somewhere deliberate - leave it alone.
    if (document.activeElement && document.activeElement !== document.body) {
        return;
    }

    const button = document.querySelector(
        '[data-itemid="' + target.itemid + '"]'
        + '[data-component="' + target.component + '"]'
        + '[data-area="' + target.area + '"]'
        + '[data-objecttable="local_shopping_cart"]'
    );

    if (button) {
        button.focus();
    }
}

/**
 * Function to reload the cart. We can pass on the certain component if we need to make sure that not only the cart is reloaded.
 * This is the case when adding or deleting a certain item and a special button has to be reset.
 * @param {*} userid
 * @param {Object} options
 * @param {boolean} options.skippriceupdate The price label is already current (it was just rendered from the same
 *                                          server state), so it is not requested and rendered a second time.
 */
export const reinit = (userid = 0, options = {}) => {

    Ajax.call([{
        methodname: "local_shopping_cart_get_shopping_cart_items",
        args: {
            userid
        },
        done: function(data) {

            // If we are on the cashier page, we add the possibility to add a discount to the cart items.
            const loggedinuserid = M.cfg.userId;
            const oncashier = (userid != 0 && userid != loggedinuserid);

            if (oncashier > 0) {
                data.iscashier = true;
            } else {
                data.iscashier = false;
            }

            let containers = [];

            if (userid != 0 && data.iscashier) {
                containers = document.querySelectorAll(SELECTORS.CASHIERSCART);
            } else {
                containers = document.querySelectorAll(SELECTORS.NAVBARCONTAINER
                    + "," + SELECTORS.CHECKOUTCART);
            }

            let promises = [];

            // Before rendering, we convert all prices to strings with 2 fixed decimals.
            convertPricesToNumberFormat(data);

            // We render for promise for all the containers.
            promises.push(Templates.renderForPromise('local_shopping_cart/shopping_cart_items', data).then(({html, js}) => {
                containers.forEach(container => {
                    // We know we will always find the Navbar, so we can do this right away.
                    Templates.replaceNodeContents(container, html, js);
                });
                return true;
            }).catch((e) => {
                // eslint-disable-next-line no-console
                console.log(e);
            }));

            Promise.all(promises).then(() => {

                // If we are on the cashier page, we add the possibility to add a discount to the cart items.
                if (!(userid != 0 && data.iscashier)) {
                    clearInterval(interval);
                    initTimer(data.expirationtime, data.nowdate);

                    updateBadge(data.count);
                }

                toggleActiveButtonState();

                if (options.skippriceupdate) {
                    return;
                }
                // We don't want to set the useinstallment and usecredit values; we just want to get the price information.
                // To achieve this, we pass -1 for both usecredit and useinstallment.
                // This refresh never applies or removes a coupon, the server keeps the one in the cart.
                updateTotalPrice(userid, -1, -1);

                return;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });

        },
        fail: ex => {
            // eslint-disable-next-line no-console
            console.log("ex:" + ex);
        },
    }]);
};

/**
 * This function is only called when the timer invalidates the cart.
 * If no userid is provided the logged in USER will be used.
 * The USER-user is chosen with the userid 0, we just reinit everything after sending.
 * @param {*} userid
 */
export const deleteAllItems = (userid = 0) => {
    Ajax.call([{
        methodname: "local_shopping_cart_delete_all_items_from_cart",
        args: {
            'userid': userid
        },
        done: function() {
            reinit(0);
            notifyChange();
        },
        fail: function(ex) {
            // eslint-disable-next-line no-console
            console.log(ex);
        },
    }]);
};

export const deleteItem = (itemid, component, area, userid) => {

    Ajax.call([{
        methodname: "local_shopping_cart_delete_item",
        args: {
            'itemid': itemid,
            'component': component,
            'area': area,
            'userid': userid
        },
        done: function(data) {

            getString('item_deleted', 'local_shopping_cart', data.itemname).then(message => {
                showNotification(message, 'success');
                return;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });

            reinit(userid);
            notifyChange();

            import('local_wunderbyte_table/reload')
                // eslint-disable-next-line promise/always-return
                .then(wbt => {
                    wbt.reloadAllTables();
                })
                .catch(err => {
                    // Handle any errors, including if the module doesn't exist
                    // eslint-disable-next-line no-console
                    console.log(err);
                });

        },
        fail: function() {

            reinit(userid);
        },
    }]);
};

export const addItem = (itemid, component, area, userid) => {

    if (!Number.isInteger(userid)) {
        userid = parseInt(userid);
    }

    Ajax.call([{
        methodname: "local_shopping_cart_add_item",
        args: {
            'area': area,
            'component': component,
            'itemid': itemid,
            'userid': userid
        },
        done: function(data) {
            data.component = component;
            data.area = area;
            data.itemid = itemid;
            data.userid = userid; // For the mustache template, we need to obey structure.
            addItemShowNotification(data);
            notifyChange();
        },
        fail: function(ex) {
            // eslint-disable-next-line no-console
            console.log('error', ex);
        }
    }], true);
};

/**
 *
 * @param {*} userid
 * @param {*} usecredit 1 = enable it, 0 = disable it, -1 = no change
 * @param {*} useinstallments 1 = enable it, 0 = disable it, -1 = no change
 * @param {*} couponvalue
 * @param {boolean} refreshItemsAfter When true, reinit cart items after price label renders (used after explicit coupon apply).
 * @param {boolean} applycoupon Only an explicit apply by the user (button or enter) applies or removes a coupon.
 *                              Every other price refresh leaves the coupon in the cart as it is.
 */
export const updateTotalPrice = (
    userid = 0,
    usecredit = true,
    useinstallments = false,
    couponvalue = '',
    refreshItemsAfter = false,
    applycoupon = false
) => {

    // On cashier, update price must always be for cashier user.
    const oncashier = window.location.href.indexOf("cashier.php");

    if (oncashier > 0) {
        const params = new URLSearchParams(window.location.search);
        userid = params.get("userid") || CASHIERUSER;
    }

    if (!Number.isInteger(userid)) {
        userid = parseInt(userid);
    }

    // We must make sure the checkbox is only once visible on the site.
    const checkboxes = document.querySelectorAll(SELECTORS.PRICELABELCHECKBOX);

    // In the case that we need to get the price, we set usecredit to -1.
    if (usecredit != -1) {
        if (checkboxes.length == 1) {
            checkboxes.forEach(checkbox => {
                usecredit = checkbox.checked ? 1 : 0;
            });
        } else {
            usecredit = usecredit ? 1 : 0;
        }
    }

    const installmentcheckboxes = document.querySelectorAll(SELECTORS.INSTALLMENTSCHECKBOX);
    // In the case that we need to get the price, we set useinstallments to -1.
    if (useinstallments != -1) {
        if (installmentcheckboxes.length == 1) {
            installmentcheckboxes.forEach(installmentcheckboxe => {
                useinstallments = installmentcheckboxe.checked ? 1 : 0;
            });
        } else {
            useinstallments = useinstallments ? 1 : 0;
        }
    }
    // The web service parameter is called couponenabled, it means: apply or remove the coupon now.
    const couponenabled = applycoupon && document.querySelector(SELECTORS.COUPONINPUT) !== null;

    Ajax.call([{
        methodname: "local_shopping_cart_get_price",
        args: {
            userid,
            usecredit,
            useinstallments,
            couponvalue,
            couponenabled
        },
        done: function(data) {

            // We take the usecredit value we receive from the server.
            if (data.usecredit == 1) {
                data.usecreditvalue = 'checked';
            } else {
                data.usecreditvalue = '';
            }

            data.checkboxid = Math.random().toString(36).slice(2, 5);

            if (data.installments.length > 0) {
                data.installmentscheckboxid = 'i' + data.checkboxid;
            }

            data.userid = userid;

            const labelareas = document.querySelectorAll(SELECTORS.PRICELABELAREA);

            // Before rendering, we convert all prices to strings with 2 fixed decimals.
            convertPricesToNumberFormat(data);

            Templates.renderForPromise('local_shopping_cart/price_label', data).then(({html, js}) => {

                labelareas.forEach(labelarea => {

                    // There are labelareas we don't want to update.
                    if (!labelarea.dataset.noupdate) {
                        Templates.replaceNodeContents(labelarea, html, js);
                        addZeroPriceListener(data);
                    }
                });

                if (refreshItemsAfter) {
                    // The price label was rendered from the current server state just now. Only the items
                    // (e.g. their discounted prices) need a refresh, so the coupon message stays visible.
                    reinit(userid, {skippriceupdate: true});
                }

                return true;
            }).catch((e => {
                // eslint-disable-next-line no-console
                console.log(e);
            }));

            const checkoutButton = document.querySelector(SELECTORS.CHECKOUTBUTTON);
            const paymentbutton = document.querySelector(SELECTORS.PAYMENTREGIONBUTTON);
            if (data.count == 0) {
                if (checkoutButton) {
                    checkoutButton.classList.add("disabled");
                }
                if (paymentbutton) {
                    paymentbutton.style.display = "none";
                }
            } else {
                if (checkoutButton) {
                    checkoutButton.classList.remove("disabled");
                }
                if (paymentbutton) {
                    paymentbutton.style.display = "inline";
                }
            }
        },
        fail: function(ex) {
            // eslint-disable-next-line no-console
            console.log('error', ex);
        }
    }], true);
};

/**
 * Looks for the payment buttun, updates cost and adds the listener.
 * @param {*} data
 */
export function addZeroPriceListener(data) {

    let paymentbutton = document.querySelector(SELECTORS.PAYMENTREGIONBUTTON);

    if (paymentbutton) {

        if (paymentbutton.classList.contains('disabled')) {
            // eslint-disable-next-line no-console
            console.log('button disabled');
            return;
        }

        const price = data.price;
        const currency = data.currency;

        paymentbutton.dataset.cost = price + " " + currency;

        if (price == 0) {
            paymentbutton.addEventListener('click', dealWithZeroPrice);
        } else {
            paymentbutton.removeEventListener('click', dealWithZeroPrice);
        }
    }
}

/**
 * Adds a clicklistener to all elements closing the modal to refresh the page when payment process is interupted.
 */
export function addCheckoutModalListener() {
    document.body.addEventListener("click", function(event) {

        const target = event.target;
        // Check if click is on the modal backdrop
        const isModalBackground = target.dataset.region === "modal-container"
            && target.classList.contains("hide");

        // Find the closest button (important for 'hide' action inside a button)
        const closestButton = target.closest("button[data-action='hide']");
        // Check if click is on an element inside modal that triggers closing
        const isCloseAction =
            target.closest('[data-region="modal-container"]') &&
            (closestButton || target.dataset.action === "cancel");

        if (isModalBackground || isCloseAction) {
            setTimeout(() => {
                location.reload();
            }, 300); // Small delay to ensure modal closes before refresh
        }
    });
}

/**
 * Strings for the dialog when an item cannot be added because of its payment account (seller).
 * @param {*} data Answer of add_item_to_cart; itemname holds the seller name or the item name.
 * @param {number} noAccountCode Result code for an item without valid payment account.
 * @returns {Array}
 */
function paymentAccountErrorStrings(data, noAccountCode) {
    if (data.success === noAccountCode) {
        return [
            {key: 'error:nopaymentaccounttitle', component: 'local_shopping_cart'},
            {key: 'error:nopaymentaccount', component: 'local_shopping_cart', param: data.itemname},
            {key: 'ok', component: 'core'},
        ];
    }
    const seller = data.itemname || '';
    return [
        {key: 'error:paymentaccounttitle', component: 'local_shopping_cart'},
        seller !== ''
            ? {key: 'error:paymentaccountsdonotmatchseller', component: 'local_shopping_cart', param: seller}
            : {key: 'error:paymentaccountsdonotmatch', component: 'local_shopping_cart'},
        {key: 'ok', component: 'core'},
    ];
}

/**
 * Function to show notifications when items are added.
 * @param {*} data
 */
export function addItemShowNotification(data) {
    const CARTPARAM_ALREADYINCART = 0; // Already in cart.
    const CARTPARAM_SUCCESS = 1; // Item added to cart successfully.
    const CARTPARAM_CARTISFULL = 2; // Item added to cart successfully.
    const CARTPARAM_COSTCENTER = 3; // Item added to cart successfully.
    const CARTPARAM_FULLYBOOKED = 4; // Item not added because item is already fully booked.
    const CARTPARAM_ALREADYBOOKED = 5; // Item not added because item was already booked before.
    const CARTPARAM_PAYMENTACCOUNT = 6; // Item could not be added because of different payment accounts.
    const CARTPARAM_NOPAYMENTACCOUNT = 7; // Item could not be added because it has no valid payment account.

    switch (data.success) {
        case CARTPARAM_ALREADYINCART:
            reinit();
            return;
        case CARTPARAM_SUCCESS:
            getString('addedtocart', 'local_shopping_cart', data.itemname).then(message => {
                showNotification(message, 'success');
                return;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });

            if (Number(data.guestusercreated || 0) === 1) {
                window.location.reload();
                return;
            }

            reinit(data.userid);
            return;
        case CARTPARAM_CARTISFULL:
            getStrings([
                {key: 'cartisfull', component: 'local_shopping_cart'},
                {key: 'ok', component: 'core'},
            ]).then(strings => {
                // eslint-disable-next-line promise/no-nesting
                ModalSaveCancel.create({
                    body: strings[0],
                    buttons: {save: strings[1]},
                }).then(modal => {
                    modal.show();
                    return modal;
                }).catch(e => {
                    // eslint-disable-next-line no-console
                    console.log(e);
                });
                return true;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });
            return;
        case CARTPARAM_COSTCENTER:
            getStrings([
                {key: 'error:costcentertitle', component: 'local_shopping_cart'},
                {key: 'error:costcentersdonotmatch', component: 'local_shopping_cart'},
                {key: 'ok', component: 'core'},
            ]).then(strings => {
                // eslint-disable-next-line promise/no-nesting
                ModalSaveCancel.create({
                    title: strings[0],
                    body: strings[1],
                    buttons: {save: strings[2]},
                }).then(modal => {
                    modal.show();
                    return modal;
                }).catch(e => {
                    // eslint-disable-next-line no-console
                    console.log(e);
                });
                return true;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });
            return;
        case CARTPARAM_FULLYBOOKED:
            getStrings([
                {key: 'error:fullybookedtitle', component: 'local_shopping_cart'},
                {key: 'error:fullybooked', component: 'local_shopping_cart'},
                {key: 'ok', component: 'core'},
            ]).then(strings => {
                // eslint-disable-next-line promise/no-nesting
                ModalSaveCancel.create({
                    title: strings[0],
                    body: strings[1],
                    buttons: {save: strings[2]},
                }).then(modal => {
                    // Reload when OK button is clicked.
                    modal.getRoot().on(ModalEvents.save, function() {
                        window.location.reload();
                    });

                    modal.show();
                    return modal;
                }).catch(e => {
                    // eslint-disable-next-line no-console
                    console.log(e);
                });
                return true;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });
            return;
        case CARTPARAM_ALREADYBOOKED:
            getStrings([
                {key: 'error:alreadybookedtitle', component: 'local_shopping_cart'},
                {key: 'error:alreadybooked', component: 'local_shopping_cart'},
                {key: 'ok', component: 'core'},
            ]).then(strings => {
                // eslint-disable-next-line promise/no-nesting
                ModalSaveCancel.create({
                    title: strings[0],
                    body: strings[1],
                    buttons: {save: strings[2]},
                }).then(modal => {
                    // Reload when OK button is clicked.
                    modal.getRoot().on(ModalEvents.save, function() {
                        window.location.reload();
                    });

                    modal.show();
                    return modal;
                }).catch(e => {
                    // eslint-disable-next-line no-console
                    console.log(e);
                });
                return true;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });
            return;
        case CARTPARAM_PAYMENTACCOUNT:
        case CARTPARAM_NOPAYMENTACCOUNT:
            getStrings(paymentAccountErrorStrings(data, CARTPARAM_NOPAYMENTACCOUNT)).then(strings => {
                // eslint-disable-next-line promise/no-nesting
                ModalSaveCancel.create({
                    title: strings[0],
                    body: strings[1],
                    buttons: {save: strings[2]},
                }).then(modal => {
                    modal.show();
                    return modal;
                }).catch(e => {
                    // eslint-disable-next-line no-console
                    console.log(e);
                });
                return true;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });
            return;
        default:
            getStrings([
                {key: 'error:generalcarterror', component: 'local_shopping_cart'},
                {key: 'ok', component: 'core'},
            ]).then(strings => {
                // eslint-disable-next-line promise/no-nesting
                ModalSaveCancel.create({
                    body: strings[0],
                    buttons: {save: strings[1]},
                }).then(modal => {
                    modal.show();
                    return modal;
                }).catch(e => {
                    // eslint-disable-next-line no-console
                    console.log(e);
                });
                return true;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            });
            return;
    }

}

/**
 *
 * @param {*} event
 */
async function dealWithZeroPrice(event) {

    event.stopPropagation();
    event.preventDefault();

    confirmZeroPriceCheckoutModal(event.target);
}

/**
 * Start the timer.
 *
 * @param {integer} duration
 * @param {integer} display
 */
function startTimer(duration, display) {

    var timer = duration,
        minutes,
        seconds;
    interval = setInterval(function() {

        minutes = parseInt(timer / 60, 10);
        seconds = parseInt(timer % 60, 10);

        minutes = minutes < 10 ? "0" + minutes : minutes;
        seconds = seconds < 10 ? "0" + seconds : seconds;

        display.textContent = minutes + ":" + seconds;

        // The countdown itself (role="timer") is not announced, it changes every second.
        // Screen reader users get a few short messages instead (WCAG 4.1.3 and 2.2.1).
        if (timer === 300) {
            announceTime('cartexpiresinminutes', 5);
        } else if (timer === 60) {
            announceTime('cartexpiresinoneminute');
        }

        if (--timer < 0) {

            announceTime('cartexpired');

            // We so the expiration time has already kicked in on the server.
            setTimeout(() => {
                reinit(0);
            }, 2000);

            // We don't actually need to make this call.
            // deleteAllItems();

            clearInterval(interval);
        }
    }, 1000);
}

/**
 * Returns the hidden live region for messages about the remaining time of the cart.
 *
 * It is created once, at the end of the body, so that it is announced also when the
 * cart popover is closed.
 *
 * @return {HTMLElement}
 */
function getTimeStatusRegion() {
    let region = document.getElementById('local_shopping_cart-timestatus');
    if (!region) {
        region = document.createElement('div');
        region.id = 'local_shopping_cart-timestatus';
        region.className = 'sc-sr-only';
        region.setAttribute('role', 'status');
        region.setAttribute('aria-live', 'polite');
        region.setAttribute('aria-atomic', 'true');
        document.body.appendChild(region);
    }
    return region;
}

/**
 * Puts a message about the remaining time of the cart into the live region.
 *
 * @param {string} stringkey Language string of local_shopping_cart.
 * @param {*} a Parameter of the language string.
 */
function announceTime(stringkey, a = null) {
    getString(stringkey, 'local_shopping_cart', a).then((text) => {
        const region = getTimeStatusRegion();
        // Empty it first, so that the same message is announced again.
        region.textContent = '';
        setTimeout(() => {
            region.textContent = text;
        }, 100);
        return text;
    }).catch(() => null);
}

/**
 * Initialize Timer.
 *
 * @param {integer} expirationtime
 * @param {integer} nowdate
 *
 */
function initTimer(expirationtime = null, nowdate = null) {

    const countdownelement = document.querySelector(SELECTORS.COUNTDOWN);

    if (!countdownelement || !nowdate) {
        return;
    }

    // The live region must exist before a message is put into it.
    getTimeStatusRegion();

    if (interval) {
        clearInterval(interval);
    }
    let delta = 0;
    let now = nowdate;
    if (expirationtime) {
        delta = (expirationtime - now);
    }
    if (delta <= 0) {
        delta = 0;
        countdownelement.classList.add("hidden");
    } else if (delta > 0) {
        countdownelement.classList.remove("hidden");
        startTimer(delta, countdownelement);
    }
}

/**
 *
 * @param {*} element
 */
function confirmZeroPriceCheckoutModal(element) {

    getStrings([
        {key: 'confirmzeropricecheckouttitle', component: 'local_shopping_cart'},
        {key: 'confirmzeropricecheckoutbody', component: 'local_shopping_cart'},
        {key: 'confirmzeropricecheckout', component: 'local_shopping_cart'}
    ]
    ).then(strings => {
        // eslint-disable-next-line promise/no-nesting
        ModalSaveCancel.create({
            title: strings[0],
            body: strings[1],
            buttons: {save: strings[2]},
        }).then(modal => {
            modal.getRoot().on(ModalEvents.save, function() {

                const userid = element.dataset.userid;

                if (userid) {
                    // The second parameter designs the payment method.
                    // In the cart, the constant PAYMENT_METHOD_CREDITS translates to 2.
                    confirmPayment(userid, 2);
                }
            });

            modal.show();
            return modal;
        }).catch(e => {
            // eslint-disable-next-line no-console
            console.log(e);
        });
        return true;
    }).catch(e => {
        // eslint-disable-next-line no-console
        console.log(e);
    });
}

/**
 * Function to update the page in the nav bar.
 * @param {*} count
 */
function updateBadge(count) {

    const badge = document.querySelector(SELECTORS.BADGECOUNT);

    // There is no nav cart badge in every context, e.g. inside an embedded
    // listing iframe. Without this guard the null access throws and aborts the
    // rest of reinit (price refresh, button state), breaking add/delete there.
    if (!badge) {
        return;
    }

    if (count > 0) {
        badge.innerHTML = count;
        badge.classList.remove('hidden');
    } else {
        badge.innerHTML = count;
        badge.classList.add('hidden');
    }

    // The badge itself is aria-hidden - a bare number says nothing when read out. The name of the
    // cart toggle carries the count as a sentence instead and has to follow it. It has to be the
    // label, not extra content: an aria-label replaces everything inside the element.
    const toggle = document.querySelector(SELECTORS.POPOVERTOGGLE);

    if (!toggle) {
        return;
    }

    const label = count > 0
        ? getString('showcartwithcount', 'local_shopping_cart', count)
        : getString('showcart', 'local_shopping_cart');

    label.then(text => {
        toggle.setAttribute('aria-label', text);
        toggle.setAttribute('title', text);
        return true;
    }).catch(e => {
        // eslint-disable-next-line no-console
        console.log(e);
    });
}

/**
 * Function to toggle the active state.
 * @param {*} button
 */
function toggleActiveButtonState(button = null) {

    let selector = '';
    let component = null;
    let area = null;
    let itemid = null;

    // If we have a button, we only look for this particular itemid.
    if (button) {

        // We'll find the right variables in the DOM.
        itemid = button.dataset.itemid;
        component = button.dataset.component;
        area = button.dataset.area;

        selector =
            '[data-itemid="' + itemid + '"]'
            + '[data-component="' + component + '"]'
            + '[data-area="' + area + '"]'
            + '[data-objecttable="local_shopping_cart"]';
    } else {
        // As we might have more than one of these buttons, we always need to look for all of them in the document.
        // We will update for all the buttons we find.
        selector = SELECTORS.ADDTOCARTBUTTON;
    }

    const buttons = document.querySelectorAll(selector);

    // Make sure item is not yet in shopping cart. If so, add disabled class.
    let shoppingcart = document.querySelector(SELECTORS.CASHIERSCART);

    if (!shoppingcart) {
        shoppingcart = document.querySelector(SELECTORS.NAVBARCONTAINER);
    }

    // On a page without any cart container we cannot tell which items are in the cart. Leaving early
    // keeps the buttons in their rendered state; without this guard the loop below threw on the null
    // reference, and because this function runs before addItem in the click handler, that exception
    // stopped the click from ever adding anything.
    if (!shoppingcart) {
        return;
    }

    buttons.forEach(addtocartbutton => {

        component = addtocartbutton.dataset.component;
        area = addtocartbutton.dataset.area;
        itemid = addtocartbutton.dataset.itemid;

        const cartitem = shoppingcart.querySelector('[id="item-' + component + '-' + area + '-' + itemid + '"]');

        if (cartitem) {

            addtocartbutton.classList.add('disabled');
            // The "disabled" class alone is invisible to assistive technology, and the real
            // disabled attribute is deliberately not used: the button stays focusable so keyboard
            // users can still reach it and hear that the item is already in the cart.
            addtocartbutton.setAttribute('aria-disabled', 'true');
            setButtonLabel(addtocartbutton, true);
        } else {

            addtocartbutton.classList.remove('disabled');
            addtocartbutton.removeAttribute('aria-disabled');
            setButtonLabel(addtocartbutton, false);
        }
    });
}

/**
 * Show on the button itself whether the item sits in the cart already.
 *
 * Until now that state was carried by the green background alone, which is information by colour
 * only (WCAG 1.4.1) and says nothing to a screen reader. Label and accessible name are switched
 * together, otherwise the accessible name would no longer contain the visible label (WCAG 2.5.3).
 *
 * @param {HTMLElement} button the add-to-cart control
 * @param {boolean} incart whether the item is currently in the cart
 */
function setButtonLabel(button, incart) {

    // Has to happen before the early return below: the price-only variant has no label to switch,
    // but it can still have a checkout link that needs to follow the cart state.
    toggleCheckoutLink(button, incart);

    const label = button.querySelector('.addtocartstring');

    // The price-only variant has no label element, there is nothing to switch.
    if (!label) {
        return;
    }

    // Remember the rendered state once, so it can be restored when the item leaves the cart.
    if (button.dataset.defaultlabel === undefined) {
        button.dataset.defaultlabel = label.textContent.trim();
        button.dataset.defaultarialabel = button.getAttribute('aria-label') ?? '';
    }

    if (!incart) {
        label.textContent = button.dataset.defaultlabel;
        if (button.dataset.defaultarialabel) {
            button.setAttribute('aria-label', button.dataset.defaultarialabel);
        } else {
            button.removeAttribute('aria-label');
        }
        return;
    }

    const itemname = button.dataset.itemname;
    const request = itemname
        ? getString('incartitem', 'local_shopping_cart', itemname)
        : getString('incart', 'local_shopping_cart');

    Promise.all([getString('incart', 'local_shopping_cart'), request]).then(([visible, accessible]) => {
        label.textContent = visible;
        button.setAttribute('aria-label', accessible);
        return true;
    }).catch(e => {
        // eslint-disable-next-line no-console
        console.log(e);
    });
}

/**
 * Show or hide the route to the checkout that sits directly after the add-to-cart control.
 *
 * The cart icon lives in the navbar, so in document order it is *before* the page content and TAB
 * can never reach it from an item. This link gives keyboard and screen reader users a forward route
 * without moving focus or reordering the tab sequence: while hidden it is not focusable, so it only
 * appears in the tab path once there actually is something to check out.
 *
 * @param {HTMLElement} button the add-to-cart control
 * @param {boolean} incart whether the item is currently in the cart
 */
function toggleCheckoutLink(button, incart) {

    const link = document.getElementById(
        'checkoutlink-' + button.dataset.component + '-' + button.dataset.area + '-' + button.dataset.itemid
    );

    // Not every caller renders the link (price-only variant, cashier views).
    if (!link) {
        return;
    }

    link.hidden = !incart;
}

/**
 * Function to init Price Label and add Listener.
 * @param {*} userid
 */
export function initPriceLabel(userid) {

    if (userid < 1) {
        userid = 0;
    }

    initChangeListener(document.querySelector(SELECTORS.PRICELABELCHECKBOX), userid);
    initChangeListener(document.querySelector(SELECTORS.INSTALLMENTSCHECKBOX), userid);

    const triggerCouponApply = () => {
        const checkbox = document.querySelector(SELECTORS.PRICELABELCHECKBOX);
        const installmentscheckbox = document.querySelector(SELECTORS.INSTALLMENTSCHECKBOX);
        const couponinput = document.querySelector(SELECTORS.COUPONINPUT);
        const checkboxchecked = checkbox ? checkbox.checked : null;
        const installmentsvalue = installmentscheckbox ? installmentscheckbox.checked : false;
        const couponvalue = couponinput ? couponinput.value : '';
        updateTotalPrice(userid, checkboxchecked, installmentsvalue, couponvalue, true, true);
    };

    const applybtn = document.querySelector(SELECTORS.COUPONAPPLY);
    if (applybtn && !applybtn.initialized) {
        applybtn.initialized = true;
        applybtn.addEventListener('click', triggerCouponApply);
    }

    const couponinput = document.querySelector(SELECTORS.COUPONINPUT);
    if (couponinput && !couponinput.initialized) {
        couponinput.initialized = true;
        couponinput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                triggerCouponApply();
            }
        });
    }
}

/**
 * Debounce function to limit the rate of function calls.
 * @param {*} fn
 * @param {*} delay
 */
function debounce(fn, delay) {
    let timer;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
}

/**
 * Handles the price recalculation on change of the price label options.
 * @param {int} userid
 */
function handlePriceRecalc(userid) {
    // eslint-disable-next-line no-console
    console.log('triggered', userid);
    const checkbox = document.querySelector(SELECTORS.PRICELABELCHECKBOX);
    const installmentscheckbox = document.querySelector(SELECTORS.INSTALLMENTSCHECKBOX);
    const couponinput = document.querySelector(SELECTORS.COUPONINPUT);
    // eslint-disable-next-line no-console
    console.log('values', checkbox, installmentscheckbox, couponinput);

    const checkboxchecked = checkbox ? checkbox.checked : null;
    const installmentsvalue = installmentscheckbox ? installmentscheckbox.checked : false;
    const couponvalue = couponinput ? couponinput.value : '';

    // Changing credits or installments never applies or removes a coupon, only the apply button does.
    updateTotalPrice(userid, checkboxchecked, installmentsvalue, couponvalue);
}

/**
 * Handles the price recalculation on change of the price label options.
 * @param {*} el
 * @param {int} userid
 * @param {boolean} isCouponInput
 */
function initChangeListener(el, userid, isCouponInput = false) {
    if (!el || el.initialized) {
        return;
    }
    el.initialized = true;

    if (isCouponInput) {
        // React on every character, but debounce 500ms
        el.addEventListener('input', debounce(() => {
            handlePriceRecalc(userid);
        }, 500));

    } else {
        // Checkboxes
        el.addEventListener('change', () => handlePriceRecalc(userid));
    }
}

/**
 * Resolve a Moodle language code to a valid BCP 47 locale for the Intl API.
 *
 * Moodle language codes like "de_gs" or "en_us" are no valid BCP 47 language tags,
 * so Intl formatters would throw a RangeError. We normalize the code ("de-gs") and
 * fall back to the primary language ("de"). Returns undefined (browser default
 * locale) when no candidate is valid.
 *
 * @param {String} lang the Moodle language code
 * @returns {String|undefined}
 */
export function resolveLocale(lang) {
    const candidates = [];
    if (lang) {
        const normalized = String(lang).replace(/_/g, '-');
        candidates.push(normalized);
        candidates.push(normalized.split('-')[0]);
    }

    for (const candidate of candidates) {
        try {
            Intl.getCanonicalLocales(candidate);
            return candidate;
        } catch (e) {
            // Invalid language tag - try the next candidate.
        }
    }
    return undefined;
}

/**
 * Returns a number formatter for a Moodle language code.
 *
 * @param {String} lang the Moodle language code
 * @returns {Intl.NumberFormat}
 */
function getNumberFormatter(lang) {
    return new Intl.NumberFormat(resolveLocale(lang), {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

/**
 * Helper function to convert prices to number format before rendering.
 * @param {Object} data the data containing the price values
 */
function convertPricesToNumberFormat(data) {
    // Create a formatter based on the current language of the user.
    const formatter = getNumberFormatter(data.lang);
    /**
     * Formats a number using the Intl.NumberFormat instance.
     * @param {number} value - The value to format.
     * @returns {string} The formatted number.
     */
    function formatNumber(value) {
        // Convert the value to a number and then format it
        const numberValue = Number(value);
        return formatter.format(numberValue);
    }

    if (data.price) {
        data.price = formatNumber(data.price);
    }
    if (data.initialtotal) {
        data.initialtotal = formatNumber(data.initialtotal);
    }
    if (data.initialtotal_net) {
        data.initialtotal_net = formatNumber(data.initialtotal_net);
    }
    if (data.discount) {
        data.discount = formatNumber(data.discount);
    }
    if (data.deductible) {
        data.deductible = formatNumber(data.deductible);
    }
    if (data.credit) {
        data.credit = formatNumber(data.credit);
    }
    if (data.remainingcredit) {
        data.remainingcredit = formatNumber(data.remainingcredit);
    }
    if (data.coupondiscount) {
        data.coupondiscount = formatNumber(data.coupondiscount);
    }
    if (data.price) {
        data.price_net = formatNumber(data.price_net);
    }
    if (data.price_gross) {
        data.price_gross = formatNumber(data.price_gross);
    }
    if (data.items) {
        for (var i = 0; i < data.items.length; i++) {
            if (data.items[i].price) {
    if (data.discount !== undefined && data.discount !== null) {
        data.discount = formatNumber(data.discount);
    }
    if (data.coupondiscount !== undefined && data.coupondiscount !== null) {
        data.coupondiscount = formatNumber(data.coupondiscount);
    }
                data.items[i].price = formatNumber(data.items[i].price);
            }
            if (data.items[i].price_gross) {
                data.items[i].price_gross = formatNumber(data.items[i].price_gross);
            }
            if (data.items[i].price_net) {
                data.items[i].price_net = formatNumber(data.items[i].price_net);
            }
            if (data.items[i].originalprice) {
                data.items[i].originalprice = formatNumber(data.items[i].originalprice);
            }
        }
    }
}

/**
 * Add Accept terms listener to set the right class to payment region button.
 * @param {element} accepttermsbutton
 * @param {element} paymentbutton
 */
function addAcceptTermsListener(accepttermsbutton, paymentbutton) {

    accepttermsbutton.addEventListener('change', event => {
        if (event.currentTarget.checked) {
            paymentbutton.disabled = false;
        } else {
            paymentbutton.disabled = true;
        }
    });
}

/**
 * Triggers the ajax call to increase the number of items in the cart.
 *
 * @param {int} itemid
 * @param {string} component
 * @param {string} area
 * @param {int} userid
 *
 * @return [type]
 *
 */
function increaseItem(itemid, component, area, userid) {

    // eslint-disable-next-line no-console
    console.log(itemid, component, area, userid);

    Ajax.call([{
        methodname: "local_shopping_cart_increase_number_of_item",
        args: {
            'itemid': itemid,
            'component': component,
            'area': area,
            'userid': userid
        },
        done: function() {
            /* Commented out:
            function(data) {
            getString('item_deleted', 'local_shopping_cart', data.itemname).then(message => {
                showNotification(message, 'success');
                return;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            }); */
            reinit(userid);
        },
        fail: function() {
            // eslint-disable-next-line no-console
            console.log('fail');
            reinit(userid);
        },
    }]);
}

/**
 * Triggers the ajax call to decrease the number of items in the cart.
 *
 * @param {int} itemid
 * @param {string} component
 * @param {string} area
 * @param {int} userid
 *
 * @return [type]
 *
 */
function decreaseItem(itemid, component, area, userid) {

    Ajax.call([{
        methodname: "local_shopping_cart_decrease_number_of_item",
        args: {
            'itemid': itemid,
            'component': component,
            'area': area,
            'userid': userid
        },
        done: function() {
            /* Commented out:
            function(data) {
            getString('item_deleted', 'local_shopping_cart', data.itemname).then(message => {
                showNotification(message, 'success');
                return;
            }).catch(e => {
                // eslint-disable-next-line no-console
                console.log(e);
            }); */
            reinit(userid);
        },
        fail: function() {

            reinit(userid);
        },
    }]);
}