<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\NewsletterCheckout\Test\Unit\Model;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CheckoutAgreement\Model\ResourceModel\Selection;
use Infrangible\Core\Helper\Stores;
use Infrangible\NewsletterCheckout\Model\Subscription;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests who is subscribed after an order.
 */
class SubscriptionTest extends TestCase
{
    /**
     * Only customers who selected the agreement are subscribed, and only once.
     *
     * @param int[]|null $agreementIds
     * @param int|null $customerId
     * @param bool $isGuestAllowed
     * @param int $customerCalls
     * @param int $guestCalls
     *
     * @dataProvider getOrders
     * @return void
     * @throws Exception
     */
    #[DataProvider('getOrders')]
    public function testSubscribe(
        ?array $agreementIds,
        ?int $customerId,
        bool $isGuestAllowed,
        int $customerCalls,
        int $guestCalls
    ): void {
        $selection = $this->createStub(Selection::class);
        $selection->method('getAgreementIds')->willReturn($agreementIds);

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfig')->willReturn('5');
        $storeHelper->method('getStoreConfigFlag')->willReturnCallback(
            static fn (string $path): bool => $path === 'newsletter/general/active' || $isGuestAllowed
        );

        $subscriptionManager = $this->createMock(SubscriptionManagerInterface::class);
        $subscriptionManager->expects($this->exactly($customerCalls))->method('subscribeCustomer')->with(7, 1);
        $subscriptionManager->expects($this->exactly($guestCalls))->method('subscribe')->with('guest@example.com', 1);

        $order = $this->createStub(Order::class);
        $order->method('getStoreId')->willReturn('1');
        $order->method('getCustomerId')->willReturn($customerId);
        $order->method('getCustomerEmail')->willReturn('guest@example.com');

        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn('3');

        $subscription = new Subscription($selection, $subscriptionManager, $storeHelper, new Variables());

        $subscription->subscribe($order, $quote);
        $subscription->subscribe($order, $quote);
    }

    /**
     * Returns the selected agreements, the customer, the permission of guests and the expected subscriptions.
     *
     * @return array<string, array{int[]|null, int|null, bool, int, int}>
     */
    public static function getOrders(): array
    {
        return [
            'customer'          => [[4, 5], 7, false, 1, 0],
            'guest'             => [[5], null, true, 0, 1],
            'guest not allowed' => [[5], null, false, 0, 0],
            'other agreement'   => [[4], 7, true, 0, 0],
            'nothing selected'  => [[], 7, true, 0, 0],
            'unknown'           => [null, null, true, 0, 0]
        ];
    }
}
