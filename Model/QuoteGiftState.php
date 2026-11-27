<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Api\QuoteGiftStateWriterInterface;
use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Api\Data\CartInterface;

/**
 * The gift state of a cart, kept as JSON in the cart's own `free_gift_state` column
 *
 * The column holds `{"spent": {"<rule id>": <minor units>}, "declined": [<rule id>]}`, so it is loaded with the cart
 * row and costs no query of its own. A column that is empty or cannot be read is an empty state, and an empty state is
 * stored as an empty column. The state is always encoded the same way (rules in ascending id order, each declined
 * rule once), so writing the state the cart already holds leaves the cart's data, and its changed flag, untouched.
 */
class QuoteGiftState implements QuoteGiftStateInterface, QuoteGiftStateWriterInterface
{
    /**
     * Cart column that holds the encoded state
     */
    public const COLUMN = 'free_gift_state';

    private const SPENT = 'spent';
    private const DECLINED = 'declined';

    /**
     * @param SerializerInterface $serializer Encodes and decodes the state as JSON
     */
    public function __construct(
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function spentOf(CartInterface $quote): array
    {
        $spent = [];
        foreach ($this->section($this->stored($quote), self::SPENT) as $ruleId => $amount) {
            if (is_int($ruleId) && $ruleId > 0 && is_int($amount)) {
                $spent[$ruleId] = $amount;
            }
        }

        return $spent;
    }

    /**
     * @inheritDoc
     */
    public function declinedRuleIds(CartInterface $quote): array
    {
        $declined = [];
        foreach ($this->section($this->stored($quote), self::DECLINED) as $ruleId) {
            if (is_int($ruleId) && $ruleId > 0) {
                $declined[] = $ruleId;
            }
        }

        return array_values(array_unique($declined));
    }

    /**
     * @inheritDoc
     */
    public function write(CartInterface $quote, array $spent, array $declined): void
    {
        if (!$quote instanceof DataObject) {
            return;
        }

        $encoded = $this->encode($spent, $declined);
        if ($quote->getData(self::COLUMN) === $encoded) {
            return;
        }

        $quote->setData(self::COLUMN, $encoded);
    }

    /**
     * @inheritDoc
     */
    public function decline(CartInterface $quote, int $ruleId): void
    {
        $declined = $this->declinedRuleIds($quote);
        $declined[] = $ruleId;

        $this->write($quote, $this->spentOf($quote), $declined);
    }

    /**
     * Encode a state in its one canonical form, or null for an empty state
     *
     * @param array<int, int> $spent Spent amount per gift rule id
     * @param list<int> $declined Declined gift rule ids
     * @return string|null
     */
    private function encode(array $spent, array $declined): ?string
    {
        if ($spent === [] && $declined === []) {
            return null;
        }

        ksort($spent);
        $declined = array_values(array_unique($declined));
        sort($declined);

        $encoded = $this->serializer->serialize([
            self::SPENT => $spent === [] ? (object) [] : $spent,
            self::DECLINED => $declined,
        ]);

        return is_string($encoded) ? $encoded : null;
    }

    /**
     * Decode the state stored on a cart
     *
     * @param CartInterface $quote Cart
     * @return array<mixed> Decoded state; empty when nothing readable is stored
     */
    private function stored(CartInterface $quote): array
    {
        if (!$quote instanceof DataObject) {
            return [];
        }

        $json = $quote->getData(self::COLUMN);
        if (!is_string($json) || $json === '') {
            return [];
        }

        try {
            $decoded = $this->serializer->unserialize($json);
        } catch (\InvalidArgumentException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Get one section of a decoded state
     *
     * @param array<mixed> $state Decoded state
     * @param string $name Section name
     * @return array<mixed> The section, or an empty array when it is missing or not a JSON object or list
     */
    private function section(array $state, string $name): array
    {
        $section = $state[$name] ?? null;

        return is_array($section) ? $section : [];
    }
}
