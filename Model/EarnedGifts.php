<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use Hryvinskyi\FreeGift\Domain\DesiredGiftFactoryInterface;
use Hryvinskyi\FreeGift\Domain\GiftEntitlement;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\Quote\Model\Quote\Address;
use Magento\SalesRule\Model\Rule;

/**
 * Reads the gift rules of an address from what its totals collection loaded, and turns each rule's spent amount into
 * gifts: the rule's discount amount is the gifts per step, its quantity step the amount to spend per step, and its
 * maximum quantity the most gifts it gives (none for no cap)
 *
 * The spent amount is kept only for the gift rules that apply to the address, so a cart that fails a rule's conditions
 * shows no progress towards that rule's gift. The SKUs of all earned rules are read in one call; a cart that earns
 * nothing reads none.
 */
class EarnedGifts implements EarnedGiftsInterface
{
    /**
     * @param AppliedGiftRulesInterface $appliedGiftRules Gift rules of the address and whether each applied
     * @param SpentAmountInterface $spentAmount Amount spent towards a rule
     * @param GiftEntitlement $giftEntitlement Gifts earned for an amount spent
     * @param GiftRuleSkusInterface $giftRuleSkus Gift SKUs of the rules
     * @param DesiredGiftFactoryInterface $desiredGiftFactory Creates the earned gifts
     */
    public function __construct(
        private readonly AppliedGiftRulesInterface $appliedGiftRules,
        private readonly SpentAmountInterface $spentAmount,
        private readonly GiftEntitlement $giftEntitlement,
        private readonly GiftRuleSkusInterface $giftRuleSkus,
        private readonly DesiredGiftFactoryInterface $desiredGiftFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forAddress(Address $address): array
    {
        $spent = [];
        $earned = [];
        foreach ($this->appliedGiftRules->forAddress($address) as $rule) {
            $ruleId = (int)($this->number($rule->getData('rule_id')) ?? 0);
            if ($ruleId <= 0) {
                continue;
            }

            if (!$this->appliedGiftRules->isApplied($rule, $address)) {
                continue;
            }

            $spent[$ruleId] = $this->spentAmount->of($rule, $address);

            $gifts = $this->giftEntitlement->giftsEarned(
                $spent[$ruleId],
                $this->giftEntitlement->toMinor($this->number($rule->getData('discount_step')) ?? 0.0),
                $this->number($rule->getData('discount_amount')) ?? 0.0,
                $this->number($rule->getData('discount_qty'))
            );
            if ($gifts > 0) {
                $earned[$ruleId] = $gifts;
            }
        }

        return ['spent' => $spent, 'desired' => $this->desired($earned)];
    }

    /**
     * Create one earned gift per SKU of every earned rule
     *
     * @param array<int, int> $earned Gifts earned per rule id
     * @return list<DesiredGift>
     */
    private function desired(array $earned): array
    {
        if ($earned === []) {
            return [];
        }

        $desired = [];
        foreach ($this->giftRuleSkus->skusOfRules(array_keys($earned)) as $ruleId => $skus) {
            foreach ($skus as $sku) {
                $desired[] = $this->desiredGiftFactory->create($ruleId, $sku, $earned[$ruleId]);
            }
        }

        return $desired;
    }

    /**
     * Read a number a rule stores
     *
     * @param mixed $value Stored value
     * @return float|null The number, or null when none is stored
     */
    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float)$value : null;
    }
}
