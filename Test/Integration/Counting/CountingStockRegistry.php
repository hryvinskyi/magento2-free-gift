<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration\Counting;

use Magento\CatalogInventory\Api\Data\StockItemInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;

/**
 * The platform's stock registry, counting the stock status lookups of one SKU by SKU
 */
class CountingStockRegistry implements StockRegistryInterface
{
    /**
     * @var string SKU whose lookups are counted
     */
    public string $watchedSku = '';

    /**
     * @var int Stock status lookups of the watched SKU
     */
    public int $watchedLookups = 0;

    /**
     * @param StockRegistryInterface $inner Registry that answers every call
     */
    public function __construct(
        private readonly StockRegistryInterface $inner
    ) {
    }

    /**
     * Count a lookup of the watched SKU, then look its stock status up
     *
     * @param string $productSku Product SKU
     * @param int|null $scopeId Website id
     * @return int
     */
    public function getProductStockStatusBySku($productSku, $scopeId = null)
    {
        if ($this->watchedSku !== '' && mb_strtolower((string)$productSku) === mb_strtolower($this->watchedSku)) {
            ++$this->watchedLookups;
        }

        return $this->inner->getProductStockStatusBySku($productSku, $scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getStock($scopeId = null)
    {
        return $this->inner->getStock($scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getStockItem($productId, $scopeId = null)
    {
        return $this->inner->getStockItem($productId, $scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getStockItemBySku($productSku, $scopeId = null)
    {
        return $this->inner->getStockItemBySku($productSku, $scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getStockStatus($productId, $scopeId = null)
    {
        return $this->inner->getStockStatus($productId, $scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getStockStatusBySku($productSku, $scopeId = null)
    {
        return $this->inner->getStockStatusBySku($productSku, $scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getProductStockStatus($productId, $scopeId = null)
    {
        return $this->inner->getProductStockStatus($productId, $scopeId);
    }

    /**
     * @inheritDoc
     */
    public function getLowStockItems($scopeId, $qty, $currentPage = 1, $pageSize = 0)
    {
        return $this->inner->getLowStockItems($scopeId, $qty, $currentPage, $pageSize);
    }

    /**
     * @inheritDoc
     */
    public function updateStockItemBySku($productSku, StockItemInterface $stockItem)
    {
        return $this->inner->updateStockItemBySku($productSku, $stockItem);
    }
}
