<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGiftApi\Api\PastGiftMarkInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Reads the past gift's rule from a request to add a product, or from a line's stored request, the `info_buyRequest`
 * option
 *
 * Every registered mark is asked: the mark of this module's own gift lines and any mark another module contributes.
 * A line without a stored request, or whose request cannot be read, names no gift rule.
 */
class GiftBuyRequest implements GiftBuyRequestInterface
{
    /**
     * Code of the cart line option that holds the request the line was added with
     */
    private const BUY_REQUEST_OPTION = 'info_buyRequest';

    /**
     * @param SerializerInterface $serializer Decodes the stored request
     * @param PastGiftMarkInterface $pastGiftMark Finds a past gift's mark in the fields of a request
     */
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly PastGiftMarkInterface $pastGiftMark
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

        return is_array($request) ? $this->pastGiftMark->ruleIdIn($request) : null;
    }

    /**
     * @inheritDoc
     */
    public function ruleIdOfRequest(DataObject $request): ?int
    {
        $fields = $request->getData();

        return is_array($fields) ? $this->pastGiftMark->ruleIdIn($fields) : null;
    }
}
