<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\NewsletterCheckout\Observer;

use Exception;
use Infrangible\NewsletterCheckout\Model\Subscription;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;

/**
 * Subscribes the customer after an order. An error must not affect the order.
 */
class OrderPlaced implements ObserverInterface
{
    /**
     * @param Subscription $subscription
     * @param LoggerInterface $logging
     */
    public function __construct(protected Subscription $subscription, protected LoggerInterface $logging)
    {
    }

    /**
     * Subscribes the customer.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $quote = $observer->getData('quote');
        $orders = $observer->getData('orders') ?? [$observer->getData('order')];
        $order = is_array($orders) ? reset($orders) : null;

        if (! $quote instanceof Quote || ! $order instanceof Order) {
            return;
        }

        try {
            $this->subscription->subscribe($order, $quote);
        } catch (Exception $exception) {
            $this->logging->error($exception);
        }
    }
}
