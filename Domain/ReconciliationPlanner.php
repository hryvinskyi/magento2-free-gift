<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * Works out how to bring a cart's gift lines in line with the gifts it earns
 *
 * A gift is one rule and one SKU; SKUs are compared without regard to letter case, as the catalog compares them.
 * - A gift of a rule the shopper declined is never added, and every line of that rule leaves.
 * - An earned gift with no line is added.
 * - A line of an earned gift gets the earned quantity; a line that already holds it is left alone.
 * - Of several lines of one gift, the first keeps the gift and the others leave.
 * - A line of a gift the cart does not earn leaves.
 */
class ReconciliationPlanner
{
    /**
     * @param ReconciliationPlanFactoryInterface $planFactory Creates the plan
     */
    public function __construct(
        private readonly ReconciliationPlanFactoryInterface $planFactory
    ) {
    }

    /**
     * Plan the changes that bring the current gift lines in line with the earned gifts
     *
     * @param list<DesiredGift> $desired Gifts the cart earns
     * @param list<GiftLine> $current Gift lines the cart holds
     * @param list<int> $declinedRuleIds Ids of the gift rules whose gift the shopper declined
     * @return ReconciliationPlan
     */
    public function plan(array $desired, array $current, array $declinedRuleIds): ReconciliationPlan
    {
        $declined = array_fill_keys($declinedRuleIds, true);
        $earned = [];
        foreach ($desired as $gift) {
            if (isset($declined[$gift->ruleId()])) {
                continue;
            }
            $earned[$this->key($gift->ruleId(), $gift->sku())] ??= $gift;
        }

        $held = [];
        $qtyChanges = [];
        $removals = [];
        foreach ($current as $line) {
            $key = $this->key($line->ruleId(), $line->sku());
            $gift = $earned[$key] ?? null;
            if ($gift === null || isset($held[$key])) {
                $removals[] = $line->lineId();
                continue;
            }

            $held[$key] = true;
            if ($line->qty() !== $gift->qty()) {
                $qtyChanges[$line->lineId()] = $gift->qty();
            }
        }

        return $this->planFactory->create(array_values(array_diff_key($earned, $held)), $qtyChanges, $removals);
    }

    /**
     * Key that names one gift: its rule and its SKU in any letter case
     *
     * @param int $ruleId Gift rule id
     * @param string $sku Gift SKU
     * @return string
     */
    private function key(int $ruleId, string $sku): string
    {
        return $ruleId . "\n" . mb_strtolower($sku);
    }
}
