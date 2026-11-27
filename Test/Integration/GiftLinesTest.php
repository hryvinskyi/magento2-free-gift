<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Checkout\Api\Data\TotalsInformationInterface;
use Magento\Checkout\Api\TotalsInformationManagementInterface;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Test\Fixture\TaxRate as TaxRateFixture;
use Magento\Tax\Test\Fixture\TaxRule as TaxRuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The gift lines of a guest cart as the shopper changes it: a rule gives one gift of 14.99 for every 70.00 spent,
 * the cart ships by a flat rate of 5.00 per item, and prices carry no tax unless a test says otherwise. Each test runs
 * on a fresh application: the shared sales rule validator keeps the rules it read per address, and another test's
 * cart can carry the same address key.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class GiftLinesTest extends TestCase
{
    use GiftCartTrait;

    private const GIFT = ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']];
    private const TEN_POUNDS = ['price' => 10, 'custom_attributes' => ['tax_class_id' => '0']];
    private const GIFT_RULE = [
        'simple_action' => GiftRuleActionInterface::CODE,
        'discount_amount' => 1,
        'discount_step' => 70,
        'stop_rules_processing' => 0,
        'free_gift_skus' => '$gift.sku$',
    ];

    /**
     * @return void
     */
    #[
        Config('carriers/flatrate/active', '1', 'store', 'default'),
        Config('carriers/flatrate/type', 'I', 'store', 'default'),
        Config('carriers/flatrate/price', '5', 'store', 'default'),
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 6]),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testACartThatReachesTheStepHoldsTheGiftAtNoChargeAndShippedFree(): void
    {
        $cartId = $this->fixtureId('cart');
        $quote = $this->activeCart($cartId);
        $this->updateQty($quote, $this->onlyBoughtLine($quote), 7);

        $stored = $this->storedCart($cartId);
        $gift = $this->onlyGiftLine($stored);
        self::assertSame(1.0, (float)$gift->getQty());
        self::assertSame(0.0, $this->amount($gift->getPrice()));
        self::assertNotNull($this->amount($gift->getData('row_total')), 'The gift line carries a row total.');
        self::assertSame(0.0, $this->amount($gift->getData('row_total')));
        self::assertSame(105.0, $this->amount($stored->getShippingAddress()->getGrandTotal()));
        self::assertSame(105.0, $this->amount($stored->getGrandTotal()));
    }

    /**
     * @return void
     */
    #[
        Config('carriers/flatrate/active', '1', 'store', 'default'),
        Config('carriers/flatrate/type', 'I', 'store', 'default'),
        Config('carriers/flatrate/price', '5', 'store', 'default'),
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testTheGiftLineLeavesWhenTheCartFallsBelowTheStep(): void
    {
        $cartId = $this->fixtureId('cart');
        $quote = $this->activeCart($cartId);
        self::assertCount(1, $this->giftLines($quote), 'The cart starts with the gift line.');
        $this->updateQty($quote, $this->onlyBoughtLine($quote), 6);

        $stored = $this->storedCart($cartId);
        self::assertSame([], $this->giftLines($stored));
        self::assertSame(6.0, (float)$this->onlyBoughtLine($stored)->getQty());
        self::assertSame(60.0, $this->amount($stored->getSubtotal()));
        self::assertSame(90.0, $this->amount($stored->getShippingAddress()->getGrandTotal()));
        self::assertSame(90.0, $this->amount($stored->getGrandTotal()));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::GIFT, 'other_gift'),
        DataFixture(ProductFixture::class, ['price' => 100, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
        DataFixture(RuleFixture::class, ['customer_group_ids' => [1]] + self::GIFT_RULE, 'gift_rule'),
        DataFixture(RuleFixture::class, ['free_gift_skus' => '$other_gift.sku$'] + self::GIFT_RULE, 'other_gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGuestCartGetsNoGiftFromARuleForAnotherCustomerGroup(): void
    {
        $stored = $this->storedCart($this->fixtureId('cart'));

        self::assertSame([$this->fixtureValue('other_gift', 'sku')], $this->skusOf($this->giftLines($stored)));
    }

    /**
     * @return void
     */
    #[
        DataFixture(
            ProductFixture::class,
            ['extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]]] + self::GIFT,
            'gift'
        ),
        DataFixture(ProductFixture::class, self::GIFT, 'other_gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(
            RuleFixture::class,
            ['free_gift_skus' => '$gift.sku$,$other_gift.sku$'] + self::GIFT_RULE,
            'gift_rule'
        ),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 6]),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAnOutOfStockGiftIsLeftOutWithoutAnErrorAndTheOrderIsPlaced(): void
    {
        $cartId = $this->fixtureId('cart');
        $otherGiftSku = $this->fixtureValue('other_gift', 'sku');
        $quote = $this->activeCart($cartId);
        $this->updateQty($quote, $this->onlyBoughtLine($quote), 7);

        self::assertSame([$otherGiftSku], $this->skusOf($this->giftLines($quote)));
        self::assertFalse((bool)$quote->getData('has_error'), 'The cart carries no error.');
        self::assertSame(
            [$this->fixtureValue('product', 'sku'), $otherGiftSku],
            $this->orderedSkus($this->placeOrder($cartId)->getItems())
        );
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::GIFT, 'other_gift'),
        DataFixture(ProductFixture::class, ['price' => 100, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
        DataFixture(
            RuleFixture::class,
            ['conditions' => [['attribute' => 'base_subtotal', 'operator' => '>=', 'value' => 1000]]] + self::GIFT_RULE,
            'gift_rule'
        ),
        DataFixture(RuleFixture::class, ['free_gift_skus' => '$other_gift.sku$'] + self::GIFT_RULE, 'other_gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testACartThatFailsAGiftRulesConditionsStoresNoSpentAmountForIt(): void
    {
        $stored = $this->storedCart($this->fixtureId('cart'));

        self::assertSame([$this->fixtureId('other_gift_rule') => 10000], $this->giftState()->spentOf($stored));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testACartShippedToSeveralAddressesHoldsNoGiftUntilItShipsToOneAddressAgain(): void
    {
        $cartId = $this->fixtureId('cart');
        $quote = $this->activeCart($cartId);
        $quote->setIsMultiShipping(1);
        $this->updateQty($quote, $this->onlyGiftLine($quote), 10);

        $stored = $this->storedCart($cartId);
        self::assertSame(
            [[$this->fixtureValue('product', 'sku'), 10.0]],
            array_map(
                fn (Item $line): array => [(string)$line->getSku(), $this->amount($line->getPrice())],
                $this->visibleLines($stored)
            ),
            'The cart holds only the bought line, at its price.'
        );
        self::assertSame([], $this->giftState()->spentOf($stored));

        $quote = $this->activeCart($cartId);
        $quote->setIsMultiShipping(0);
        $quote->setData('totals_collected_flag', false);
        $this->cartRepository()->save($quote);

        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testACartOfAStoreViewWithoutFreeGiftsHoldsNoGiftUntilTheStoreViewGivesThemAgain(): void
    {
        $cartId = $this->fixtureId('cart');
        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty(), 'The cart earns a gift.');

        $this->switchFreeGifts(false);
        $quote = $this->activeCart($cartId);
        $quote->setData('totals_collected_flag', false);
        $this->cartRepository()->save($quote);

        $stored = $this->storedCart($cartId);
        self::assertSame(
            [[$this->fixtureValue('product', 'sku'), 10.0]],
            array_map(
                fn (Item $line): array => [(string)$line->getSku(), $this->amount($line->getPrice())],
                $this->visibleLines($stored)
            ),
            'The cart holds only the bought line, at its price.'
        );
        self::assertSame([], $this->giftState()->spentOf($stored));

        $this->switchFreeGifts(true);
        $quote = $this->activeCart($cartId);
        $quote->setData('totals_collected_flag', false);
        $this->cartRepository()->save($quote);

        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty());
    }

    /**
     * @return void
     */
    #[
        Config('tax/calculation/price_includes_tax', '1', 'store', 'default'),
        Config('tax/calculation/discount_tax', '1', 'store', 'default'),
        DataFixture(TaxRateFixture::class, ['rate' => 20, 'tax_country_id' => 'US'], 'tax_rate'),
        DataFixture(
            TaxRuleFixture::class,
            ['customer_tax_class_ids' => [3], 'product_tax_class_ids' => [2], 'tax_rate_ids' => ['$tax_rate.id$']]
        ),
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, ['price' => 80], 'product'),
        DataFixture(
            RuleFixture::class,
            [
                'simple_action' => Rule::BY_PERCENT_ACTION,
                'discount_amount' => 10,
                'stop_rules_processing' => 0,
                'sort_order' => 0,
            ]
        ),
        DataFixture(RuleFixture::class, ['sort_order' => 10] + self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testTheCartStoresTheSpentAmountLessTheDiscountAndHoldsTheGiftItEarns(): void
    {
        $stored = $this->storedCart($this->fixtureId('cart'));

        self::assertSame([$this->fixtureId('gift_rule') => 7200], $this->giftState()->spentOf($stored));
        self::assertCount(1, $this->giftLines($stored));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftLineTheShopperRaisesGoesBackToTheQuantityEarned(): void
    {
        $cartId = $this->fixtureId('cart');
        $quote = $this->activeCart($cartId);
        $this->updateQty($quote, $this->onlyGiftLine($quote), 5);

        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 70] + self::GIFT, 'gift'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$gift.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testABoughtLineOfTheGiftProductStaysApartFromTheGiftLine(): void
    {
        $stored = $this->storedCart($this->fixtureId('cart'));
        $giftSku = $this->fixtureValue('gift', 'sku');

        $bought = $this->onlyBoughtLine($stored);
        $gift = $this->onlyGiftLine($stored);
        self::assertSame([$giftSku, 70.0], [$bought->getSku(), $this->amount($bought->getData('row_total'))]);
        self::assertSame([$giftSku, 0.0], [$gift->getSku(), $this->amount($gift->getData('row_total'))]);
        self::assertSame([$this->fixtureId('gift_rule') => 7000], $this->giftState()->spentOf($stored));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftThatWentOutOfStockLeavesAtTheNextCollectionAndTheOrderIsPlaced(): void
    {
        $cartId = $this->fixtureId('cart');
        self::assertCount(1, $this->giftLines($this->storedCart($cartId)), 'The cart starts with the gift line.');
        $giftSku = $this->fixtureValue('gift', 'sku');
        $stockRegistry = $this->object(
            StockRegistryInterface::class,
            Bootstrap::getObjectManager()->get(StockRegistryInterface::class)
        );
        $stockItem = $stockRegistry->getStockItemBySku($giftSku);
        $stockItem->setQty(0);
        $stockItem->setIsInStock(false);
        $stockRegistry->updateStockItemBySku($giftSku, $stockItem);

        $this->nextRequest();
        $quote = $this->activeCart($cartId);
        $quote->collectTotals();

        self::assertSame([], $this->giftLines($quote));
        self::assertFalse((bool)$quote->getData('has_error'), 'The cart carries no error.');
        self::assertSame(
            [$this->fixtureValue('product', 'sku')],
            $this->orderedSkus($this->placeOrder($cartId)->getItems())
        );
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, ['price' => 70, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
        DataFixture(RuleFixture::class, ['is_active' => 0] + self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testATotalsEstimateThatAddsTheGiftSavesItWithTheCart(): void
    {
        $cartId = $this->fixtureId('cart');
        $rule = $this->object(Rule::class, DataFixtureStorageManager::getStorage()->get('gift_rule'));
        $rule->setIsActive(1);
        $rule->save();
        $this->nextRequest();

        $this->estimateTotals($cartId);
        $giftLineId = $this->onlyGiftLine($this->storedCart($cartId))->getId();
        self::assertNotNull($giftLineId, 'The gift line is saved with the cart.');

        $this->estimateTotals($cartId);
        self::assertSame($giftLineId, $this->onlyGiftLine($this->storedCart($cartId))->getId());
    }

    /**
     * Estimate the cart's totals for its shipping address and the flat rate, as the checkout does
     *
     * @param int $cartId Cart id
     * @return void
     */
    private function estimateTotals(int $cartId): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $address = $this->object(AddressInterface::class, $objectManager->create(AddressInterface::class));
        $address->setCountryId('US');
        $address->setRegionId(1);
        $address->setPostcode('36104');
        $totalsInformation = $this->object(
            TotalsInformationInterface::class,
            $objectManager->create(TotalsInformationInterface::class)
        );
        $totalsInformation->setAddress($address);
        $totalsInformation->setShippingCarrierCode('flatrate');
        $totalsInformation->setShippingMethodCode('flatrate');

        $this->object(
            TotalsInformationManagementInterface::class,
            $objectManager->get(TotalsInformationManagementInterface::class)
        )->calculate($cartId, $totalsInformation);
    }

    /**
     * A cart whose totals are collected before it has any address earns no gift on that collection, and the
     * collection completes: no address had its discount collected, so no rule was read for the cart.
     *
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
    ]
    public function testACartWithoutAddressesCollectsItsTotalsWithoutAGift(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $quote = $this->object(Quote::class, $objectManager->create(Quote::class));
        $quote->setStoreId(1);
        $products = $this->object(
            ProductRepositoryInterface::class,
            $objectManager->get(ProductRepositoryInterface::class)
        );
        $product = $this->object(Product::class, $products->get($this->fixtureValue('product', 'sku')));
        $quote->addProduct($product, 7);
        self::assertSame([], $quote->getAllAddresses(), 'The cart starts without an address.');

        $quote->collectTotals();

        self::assertSame([], $this->giftLines($quote));
        self::assertCount(1, $this->boughtLines($quote));
    }

    /**
     * Get the SKUs of an order's items
     *
     * @param OrderItemInterface[]|null $items Order items
     * @return list<string>
     */
    private function orderedSkus(?array $items): array
    {
        $skus = [];
        foreach ($items ?? [] as $item) {
            $skus[] = (string)$item->getSku();
        }

        return $skus;
    }

    /**
     * Get the SKUs of cart lines
     *
     * @param list<Item> $lines Cart lines
     * @return list<string>
     */
    private function skusOf(array $lines): array
    {
        return array_map(static fn (Item $line): string => (string)$line->getSku(), $lines);
    }

    /**
     * Get the reader of a cart's gift state
     *
     * @return QuoteGiftStateInterface
     */
    private function giftState(): QuoteGiftStateInterface
    {
        return $this->object(
            QuoteGiftStateInterface::class,
            Bootstrap::getObjectManager()->get(QuoteGiftStateInterface::class)
        );
    }

    /**
     * Switch free gifts on or off for the default store view
     *
     * @param bool $enabled Whether the store view gives free gifts
     * @return void
     */
    private function switchFreeGifts(bool $enabled): void
    {
        $this->object(
            MutableScopeConfigInterface::class,
            Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class)
        )->setValue('free_gift/general/enabled', $enabled ? '1' : '0', ScopeInterface::SCOPE_STORE, 'default');
    }
}
