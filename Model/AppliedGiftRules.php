<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Quote\Model\Quote\Address;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\Validator;

/**
 * The gift rules of a cart address, read from the rules the sales rule validator loaded for the address's discount
 *
 * The validator is the shared instance the discount total uses and keeps the rules it loaded per website, customer
 * group, coupon and address, so reading them after the totals were collected costs no query. A rule counts as applied
 * when one of the address's lines carries its id: the discount total clears the lines' rule ids on every collection,
 * while the address's own list of rule ids keeps the ids of earlier collections of the same address object.
 */
class AppliedGiftRules implements AppliedGiftRulesInterface
{
    /**
     * @param Validator $validator Sales rule validator the discount total collected with
     */
    public function __construct(
        private readonly Validator $validator
    ) {
    }

    /**
     * @inheritDoc
     *
     * An address without lines is skipped before the validator is asked: the discount total does not set the
     * validator up for such an address, so the validator may still hold another cart's website, group and coupon.
     * A validator that no discount total set up in this request has no website and reads no rule: a cart collected
     * before it holds an address gives none to the discount total.
     */
    public function forAddress(Address $address): array
    {
        if ($address->getAllItems() === [] || !is_numeric($this->validator->getData('website_id'))) {
            return [];
        }

        $giftRules = [];
        foreach ($this->validator->getRules($address) as $rule) {
            if ($rule instanceof Rule && $rule->getSimpleAction() === GiftRuleActionInterface::CODE) {
                $giftRules[] = $rule;
            }
        }

        return $giftRules;
    }

    /**
     * @inheritDoc
     */
    public function isApplied(Rule $rule, Address $address): bool
    {
        $ruleId = (string)$rule->getRuleId();
        foreach ($address->getAllItems() as $item) {
            $appliedRuleIds = $item->getData('applied_rule_ids');
            if (is_string($appliedRuleIds) && in_array($ruleId, explode(',', $appliedRuleIds), true)) {
                return true;
            }
        }

        return false;
    }
}
