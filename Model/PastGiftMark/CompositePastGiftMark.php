<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\PastGiftMark;

use Hryvinskyi\FreeGiftApi\Api\PastGiftMarkInterface;

/**
 * Finds a past gift with every registered mark
 *
 * The marks are asked in the order they are registered, and the first one that finds a past gift names its rule. A
 * module adds the mark it writes with one item in the `marks` argument of this class in its `di.xml`.
 *
 * @api
 */
class CompositePastGiftMark implements PastGiftMarkInterface
{
    /**
     * @param array<string, PastGiftMarkInterface> $marks Registered marks, by name, in the order they are asked
     */
    public function __construct(
        private readonly array $marks = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ruleIdIn(array $buyRequest): ?int
    {
        foreach ($this->marks as $mark) {
            $ruleId = $mark->ruleIdIn($buyRequest);
            if ($ruleId !== null) {
                return $ruleId;
            }
        }

        return null;
    }
}
