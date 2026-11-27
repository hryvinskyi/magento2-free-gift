<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Framework\DataObject;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Reads the gift rule from a request to add a product, or from a line's stored request, the `info_buyRequest` option
 *
 * The gift rule travels in the request under the same key as the gift line's own option. A line without a stored
 * request, or whose request cannot be read, names no gift rule.
 */
class GiftBuyRequest implements GiftBuyRequestInterface
{
    /**
     * Code of the cart line option that holds the request the line was added with
     */
    private const BUY_REQUEST_OPTION = 'info_buyRequest';

    /**
     * @param SerializerInterface $serializer Decodes the stored request
     */
    public function __construct(
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ruleIdOf(AbstractItem $item): ?int
    {
        $stored = $item->getOptionByCode(self::BUY_REQUEST_OPTION)?->getValue();
        if (!is_string($stored) || $stored === '') {
            return null;
        }

        try {
            $request = $this->serializer->unserialize($stored);
        } catch (\InvalidArgumentException) {
            return null;
        }

        return is_array($request) ? $this->ruleIdIn($request) : null;
    }

    /**
     * @inheritDoc
     */
    public function ruleIdOfRequest(DataObject $request): ?int
    {
        $fields = $request->getData();

        return is_array($fields) ? $this->ruleIdIn($fields) : null;
    }

    /**
     * Read the gift rule from the fields of a request
     *
     * @param array<mixed> $request Fields of the request
     * @return int|null The rule id, or null when the request names none or names anything but a positive whole number
     */
    private function ruleIdIn(array $request): ?int
    {
        $value = $request[GiftItemIdentifier::OPTION_CODE] ?? null;
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $ruleId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_int($ruleId) ? $ruleId : null;
    }
}
