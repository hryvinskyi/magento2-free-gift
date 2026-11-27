<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration\Counting;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\ProductRepository;

/**
 * The platform's product repository, counting the loads of one SKU by SKU
 */
class CountingProductRepository extends ProductRepository
{
    /**
     * @var string SKU whose loads are counted
     */
    public string $watchedSku = '';

    /**
     * @var int Loads of the watched SKU
     */
    public int $watchedLoads = 0;

    /**
     * Count a load of the watched SKU, then load the product
     *
     * @param string $sku Product SKU
     * @param bool $editMode Whether the product is loaded for editing
     * @param int|null $storeId Store id
     * @param bool $forceReload Whether a product already loaded is read again
     * @return ProductInterface
     */
    public function get($sku, $editMode = false, $storeId = null, $forceReload = false)
    {
        if ($this->watchedSku !== '' && mb_strtolower((string)$sku) === mb_strtolower($this->watchedSku)) {
            ++$this->watchedLoads;
        }

        return parent::get($sku, $editMode, $storeId, $forceReload);
    }
}
