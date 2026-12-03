@local @local_shopping_cart @javascript
Feature: Screen readers hear when the time of the shopping cart runs out
  In order to finish my purchase in time
  As a screen reader user
  I need a message before and when the reservation time of my cart ends

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | user1    | Username  | 1        |
    And the following "core_payment > payment accounts" exist:
      | name     |
      | Account1 |
    And the following "local_shopping_cart > payment gateways" exist:
      | account  | gateway | enabled | config                                                                                |
      | Account1 | paypal  | 1       | {"brandname":"Test paypal","clientid":"Test","secret":"Test","environment":"sandbox"} |
    And the following "local_shopping_cart > plugin setup" exist:
      | account  |
      | Account1 |
    And the following config values are set as admin:
      | config         | value | plugin              |
      | expirationtime | 2     | local_shopping_cart |

  Scenario: A status message tells the remaining time and the end of the cart time
    Given I log in as "user1"
    And I visit "/local/shopping_cart/demo.php"
    And I wait until the page is ready
    And I click on "#btn-local_shopping_cart-main-1" "css_element"
    And I wait "1" seconds
    Then "#local_shopping_cart-timestatus[role='status'][aria-live='polite']" "css_element" should exist
    And the "role" attribute of "#nav-shopping_cart-popover-container span.expirationtime" "css_element" should contain "timer"
    When I wait "65" seconds
    Then I should see "Your shopping cart expires in 1 minute." in the "#local_shopping_cart-timestatus" "css_element"
    When I wait "65" seconds
    Then I should see "The time for your shopping cart has expired." in the "#local_shopping_cart-timestatus" "css_element"
