<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\Domain;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use Hryvinskyi\FreeGift\Domain\DesiredGiftFactory;
use Hryvinskyi\FreeGift\Domain\DesiredGiftFactoryInterface;

/**
 * The typed earned-gift factory, delegating to the factory Magento generates for the class
 */
class DesiredGiftFactoryAdapter implements DesiredGiftFactoryInterface
{
    /**
     * @param DesiredGiftFactory $generated Factory Magento generates for earned gifts
     */
    public function __construct(
        private readonly DesiredGiftFactory $generated
    ) {
    }

    /**
     * @inheritDoc
     */
    public function create(int $ruleId, string $sku, int $qty): DesiredGift
    {
        return $this->generated->create(['ruleId' => $ruleId, 'sku' => $sku, 'qty' => $qty]);
    }
}
