<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\NewsletterCheckout\Model;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CheckoutAgreement\Model\ResourceModel\Selection;
use Infrangible\Core\Helper\Stores;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;

/**
 * Subscribes the customers who selected the agreement of the newsletter in the checkout.
 */
class Subscription
{
    private const CONFIG_PATH_AGREEMENT = 'infrangible_newslettercheckout/general/agreement';

    private const CONFIG_PATH_NEWSLETTER = 'newsletter/general/active';

    /**
     * @var array
     * @phpstan-var array<int, true> IDs of the carts that are finished
     */
    private array $quoteIds = [];

    /**
     * @param Selection $selection
     * @param SubscriptionManagerInterface $subscriptionManager
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(
        protected Selection $selection,
        protected SubscriptionManagerInterface $subscriptionManager,
        protected Stores $storeHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Subscribes the customer of an order.
     *
     * Several events or orders of the same cart only count once, because each time Magento would
     * send the mail with the confirmation link again.
     *
     * @param Order $order
     * @param Quote $quote
     *
     * @return void
     * @throws Exception
     */
    public function subscribe(Order $order, Quote $quote): void
    {
        $quoteId = $this->variables->intValue($quote->getId());

        if (array_key_exists($quoteId, $this->quoteIds)) {
            return;
        }

        $this->quoteIds[ $quoteId ] = true;

        $storeId = $this->variables->intValue($order->getStoreId());
        $agreementId = $this->getAgreementId($storeId);

        if ($agreementId === 0 || ! in_array($agreementId, $this->selection->getAgreementIds($quoteId) ?? [], true)) {
            return;
        }

        $customerId = $this->variables->intValue($order->getCustomerId() ?? 0);

        if ($customerId > 0) {
            $this->subscriptionManager->subscribeCustomer($customerId, $storeId);
        } elseif ($this->storeHelper->getStoreConfigFlag(
            Subscriber::XML_PATH_ALLOW_GUEST_SUBSCRIBE_FLAG,
            false,
            $storeId
        )) {
            $this->subscriptionManager->subscribe((string)$order->getCustomerEmail(), $storeId);
        }
    }

    /**
     * Returns the ID of the agreement of the newsletter.
     *
     * @param int $storeId
     *
     * @return int 0 without agreement or if the newsletter is disabled
     */
    private function getAgreementId(int $storeId): int
    {
        if (! $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH_NEWSLETTER, true, $storeId)) {
            return 0;
        }

        $agreementId = $this->storeHelper->getStoreConfig(self::CONFIG_PATH_AGREEMENT, '', false, $storeId);

        return is_numeric($agreementId) ? (int)$agreementId : 0;
    }
}
