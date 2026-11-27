<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftsEnabledInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Whether a store view gives free gifts, read from its `free_gift/general/enabled` setting
 */
class GiftsEnabled implements GiftsEnabledInterface
{
    private const XML_PATH_ENABLED = 'free_gift/general/enabled';

    /**
     * @param ScopeConfigInterface $scopeConfig Reads the setting
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @inheritDoc
     */
    public function inStore(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
