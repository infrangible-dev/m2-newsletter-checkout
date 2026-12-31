# Infrangible Newsletter Checkout

Lets customers subscribe to the newsletter with a checkbox in the checkout. The checkbox is an optional agreement of
[Infrangible Checkout Agreements](https://www.infrangible.dev/modules/checkout-agreement), so the consent is stored with
the order, together with the text that the customer saw.

## How it works

- The customer selects the checkbox in the checkout. It is never selected in advance.
- After the order, the customer is subscribed with the email address of the order: guests with their address, customers
  with their account.
- The settings of Magento under Stores > Configuration > Customers > Newsletter apply. If a confirmation is needed, the
  customer gets the mail with the confirmation link first (double opt-in). If guests must not subscribe, they are not
  subscribed.
- Subscribed customers stay subscribed and get no further mail.
- An error during the subscription is written to the log and does not affect the order.

## Setup

1. Create an agreement for the newsletter under Stores > Settings > Terms and Conditions with **Applied: Optionally**, for
   each store view with its own text if needed. The checkbox text could be "I want to receive the newsletter. I can
   unsubscribe at any time."
2. Enable the agreements in the checkout: Stores > Configuration > Sales > Checkout > Checkout Options > Enable Terms and
   Conditions.
3. Select the agreement under Stores > Configuration > Infrangible Solutions > Newsletter in the Checkout, per store
   view. Without selection, the module does nothing.

In many countries, a newsletter needs the double opt-in: Stores > Configuration > Customers > Newsletter > Subscription
Options > Need to Confirm.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-newsletter-checkout
bin/magento module:enable Infrangible_NewsletterCheckout
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Newsletter Checkout is licensed under the MIT License - see the LICENSE file for details.
