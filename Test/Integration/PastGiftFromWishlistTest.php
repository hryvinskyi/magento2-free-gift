<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Model\Cart;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Wishlist\Model\Item as WishlistItem;
use Magento\Wishlist\Model\ItemFactory as WishlistItemFactory;
use Magento\Wishlist\Model\Wishlist;
use Magento\Wishlist\Test\Fixture\AddProductToWishlist as WishlistFixture;

/**
 * A wish list entry made from a gift line, which keeps the gift's rule in its request, is not moved to the cart: the
 * shopper reads why, the entry stays in the wish list, the cart gets no line of it and a bought line of the same
 * product in the cart stays as it is
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class PastGiftFromWishlistTest extends AbstractController
{
    use GiftCartTrait;
    use StorefrontCartTrait;

    private const GIFT = ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']];
    private const GIFT_RULE = [
        'simple_action' => GiftRuleActionInterface::CODE,
        'discount_amount' => 1,
        'discount_step' => 70,
        'free_gift_skus' => '$gift.sku$',
    ];

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->customerSession()->setCustomerId(null);

        parent::tearDown();
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(WishlistFixture::class, ['customer_id' => '$customer.id$'], 'wishlist')
    ]
    public function testAPastGiftStaysInTheWishListAndTheShopperReadsWhy(): void
    {
        $entryId = $this->addPastGiftToWishlist();
        $this->customerSession()->setCustomerId($this->fixtureId('customer'));

        $this->object(HttpRequest::class, $this->getRequest())
            ->setParams(['item' => $entryId, 'qty' => 1])
            ->setMethod(HttpRequest::METHOD_POST);
        $this->dispatch('wishlist/index/cart');

        $this->assertSessionMessages($this->equalTo([$this->refusal()]), MessageInterface::TYPE_NOTICE);
        $this->assertEntryStays($entryId);
        self::assertSame(
            [],
            $this->object(Cart::class, $this->_objectManager->get(Cart::class))->getQuote()->getAllVisibleItems(),
            'The cart holds no line of it.'
        );
    }

    /**
     * Moving the whole wish list to the cart deletes, after an entry is refused, the cart line that stands for the
     * refused product; for a simple product that is a bought line of it. A refused past gift therefore stands for no
     * line of the cart.
     *
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$gift.id$'])
    ]
    public function testARefusedPastGiftStandsForNoLineSoTheBoughtLineOfItsProductStays(): void
    {
        $cart = $this->storefrontCart($this->fixtureId('cart'));
        $request = ['qty' => 1, 'free_gift_rule_id' => $this->fixtureId('gift_rule')];
        $product = $this->object(
            Product::class,
            $this->object(
                ProductRepositoryInterface::class,
                $this->_objectManager->get(ProductRepositoryInterface::class)
            )->getById($this->fixtureId('gift'), false, null, true)
        );
        $product->addCustomOption(
            'info_buyRequest',
            (string)$this->object(Json::class, $this->_objectManager->get(Json::class))->serialize($request)
        );

        try {
            $cart->addProduct($product, new DataObject($request));
            self::fail('The past gift is refused.');
        } catch (LocalizedException $refusal) {
            self::assertSame($this->refusal(), $refusal->getMessage());
        }

        self::assertFalse($cart->getQuote()->getItemByProduct($product));
        self::assertSame(
            [[$this->fixtureValue('gift', 'sku'), false]],
            array_map(
                fn (Item $line): array => [(string)$line->getSku(), $this->giftItemIdentifier()->isGift($line)],
                $this->visibleLines($cart->getQuote())
            ),
            'The cart still holds the bought line of the product.'
        );
    }

    /**
     * Add the gift product to the fixture's wish list with the request of a gift line
     *
     * @return int Id of the wish list entry
     */
    private function addPastGiftToWishlist(): int
    {
        $wishlist = $this->object(Wishlist::class, DataFixtureStorageManager::getStorage()->get('wishlist'));
        $added = $wishlist->addNewItem(
            $this->fixtureId('gift'),
            new DataObject(['qty' => 1, 'free_gift_rule_id' => $this->fixtureId('gift_rule')])
        );

        $entryId = $this->object(WishlistItem::class, $added)->getId();
        self::assertIsNumeric($entryId);

        return (int)$entryId;
    }

    /**
     * Check that a wish list entry is still saved
     *
     * @param int $entryId Id of the wish list entry
     * @return void
     */
    private function assertEntryStays(int $entryId): void
    {
        $entry = $this->object(
            WishlistItemFactory::class,
            $this->_objectManager->get(WishlistItemFactory::class)
        )->create()->load($entryId);

        self::assertEquals($entryId, $entry->getId(), 'The entry stays in the wish list.');
    }

    /**
     * Get the sentence that refuses the past gift
     *
     * @return string
     */
    private function refusal(): string
    {
        return (string)__(
            '%1 was a free gift of an earlier order. The cart adds its free gift again when it earns one.',
            $this->fixtureValue('gift', 'name')
        );
    }

    /**
     * Get the session of the shopper
     *
     * @return CustomerSession
     */
    private function customerSession(): CustomerSession
    {
        return $this->object(CustomerSession::class, $this->_objectManager->get(CustomerSession::class));
    }
}
