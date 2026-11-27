<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Reads the gift rule of a cart line from the line's gift option
 *
 * A gift line carries an option of its own that holds the id of the rule that added it. The option keeps the platform
 * from merging a gift line with a bought line of the same product. A line without the option, or whose option holds
 * anything but a positive whole number, is a line the shopper bought.
 */
class GiftItemIdentifier implements GiftItemIdentifierInterface
{
    /**
     * Code of the cart line option that holds the id of the gift rule that added the line
     */
    public const OPTION_CODE = 'free_gift_rule_id';

    /**
     * @inheritDoc
     */
    public function ruleIdOf(AbstractItem $item): ?int
    {
        $value = $item->getOptionByCode(self::OPTION_CODE)?->getValue();
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $ruleId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_int($ruleId) ? $ruleId : null;
    }

    /**
     * @inheritDoc
     */
    public function isGift(AbstractItem $item): bool
    {
        return $this->ruleIdOf($item) !== null;
    }
}
