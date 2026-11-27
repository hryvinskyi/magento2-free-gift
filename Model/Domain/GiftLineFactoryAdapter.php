<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\Domain;

use Hryvinskyi\FreeGift\Domain\GiftLine;
use Hryvinskyi\FreeGift\Domain\GiftLineFactory;
use Hryvinskyi\FreeGift\Domain\GiftLineFactoryInterface;

/**
 * The typed gift line factory, delegating to the factory Magento generates for the class
 */
class GiftLineFactoryAdapter implements GiftLineFactoryInterface
{
    /**
     * @param GiftLineFactory $generated Factory Magento generates for gift lines
     */
    public function __construct(
        private readonly GiftLineFactory $generated
    ) {
    }

    /**
     * @inheritDoc
     */
    public function create(int $lineId, int $ruleId, string $sku, int $qty): GiftLine
    {
        return $this->generated->create(['lineId' => $lineId, 'ruleId' => $ruleId, 'sku' => $sku, 'qty' => $qty]);
    }
}
