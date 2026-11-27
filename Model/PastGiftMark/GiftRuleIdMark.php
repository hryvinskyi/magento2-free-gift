<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\PastGiftMark;

use Hryvinskyi\FreeGift\Model\GiftItemIdentifier;
use Hryvinskyi\FreeGiftApi\Api\PastGiftMarkInterface;

/**
 * The mark this module writes into the request of every gift line: the id of the gift rule, under the same key as the
 * gift line's own option
 *
 * Only a positive whole number names a rule; any other value, or no such field, is no mark.
 */
class GiftRuleIdMark implements PastGiftMarkInterface
{
    /**
     * @inheritDoc
     */
    public function ruleIdIn(array $buyRequest): ?int
    {
        $value = $buyRequest[GiftItemIdentifier::OPTION_CODE] ?? null;
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $ruleId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_int($ruleId) ? $ruleId : null;
    }
}
