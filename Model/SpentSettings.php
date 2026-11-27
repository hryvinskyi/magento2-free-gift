<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * How the spent amount is counted, read from the website's `free_gift/spent/*` settings
 */
class SpentSettings implements SpentSettingsInterface
{
    private const XML_PATH_INCLUDE_TAX = 'free_gift/spent/include_tax';
    private const XML_PATH_SUBTRACT_DISCOUNT = 'free_gift/spent/subtract_discount';

    /**
     * @param ScopeConfigInterface $scopeConfig Reads the settings
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @inheritDoc
     */
    public function includesTax(int $websiteId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_INCLUDE_TAX, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function subtractsDiscount(int $websiteId): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_SUBTRACT_DISCOUNT,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }
}
