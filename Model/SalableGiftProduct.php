<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Quote\Model\Quote;

/**
 * Loads a gift product only when the gift can be sold, and remembers for the rest of the request which gifts cannot
 *
 * A cart past a rule's step plans the gift again on every totals collection while the gift is out of stock, disabled
 * or outside the website. So the stock status of the gift in the cart's website is read first, one indexed lookup by
 * SKU, and the product is loaded in full only when that lookup says it can be sold. The stock registry answers for
 * the stock that serves the website, whether the store keeps one stock or several. A gift found unsellable, by the
 * lookup or by the full load, is not asked about again in the same request.
 */
class SalableGiftProduct implements SalableGiftProductInterface, ResetAfterRequestInterface
{
    /**
     * Stock status of a product that can be sold
     */
    private const IN_STOCK = 1;

    /**
     * @var array<int, array<string, true>> SKUs found unsellable in this request, per website id
     */
    private array $unsellable = [];

    /**
     * @param StockRegistryInterface $stockRegistry Reads the stock status of a SKU in a website
     * @param ProductRepositoryInterface $productRepository Loads gift products
     */
    public function __construct(
        private readonly StockRegistryInterface $stockRegistry,
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forCart(Quote $quote, string $sku): ?Product
    {
        $websiteId = (int)$quote->getStore()->getWebsiteId();
        if (isset($this->unsellable[$websiteId][$sku])) {
            return null;
        }

        $product = $this->isInStock($sku, $websiteId) ? $this->load($sku, (int)$quote->getStoreId(), $websiteId) : null;
        if ($product === null) {
            $this->unsellable[$websiteId][$sku] = true;
        }

        return $product;
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->unsellable = [];
    }

    /**
     * Check the indexed stock status of a SKU in a website
     *
     * @param string $sku Gift SKU
     * @param int $websiteId Website id
     * @return bool Whether the stock says the product can be sold; false for a SKU the catalog does not know
     */
    private function isInStock(string $sku, int $websiteId): bool
    {
        try {
            return (int)$this->stockRegistry->getProductStockStatusBySku($sku, $websiteId) === self::IN_STOCK;
        } catch (LocalizedException) {
            return false;
        }
    }

    /**
     * Load a fresh instance of a gift product for a store, when it is enabled, in the website and salable
     *
     * @param string $sku Gift SKU
     * @param int $storeId Store id of the cart
     * @param int $websiteId Website id of the cart
     * @return Product|null
     */
    private function load(string $sku, int $storeId, int $websiteId): ?Product
    {
        try {
            $product = $this->productRepository->get($sku, false, $storeId, true);
        } catch (NoSuchEntityException) {
            return null;
        }

        if (!$product instanceof Product || (int)$product->getStatus() !== Status::STATUS_ENABLED) {
            return null;
        }

        $websiteIds = array_map(
            static fn (mixed $id): int => is_numeric($id) ? (int)$id : 0,
            (array)$product->getWebsiteIds()
        );

        return in_array($websiteId, $websiteIds, true) && $product->isSalable() ? $product : null;
    }
}
