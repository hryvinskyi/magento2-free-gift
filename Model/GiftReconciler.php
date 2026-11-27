<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Api\QuoteGiftStateWriterInterface;
use Hryvinskyi\FreeGift\Domain\GiftLine;
use Hryvinskyi\FreeGift\Domain\GiftLineFactoryInterface;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlanner;
use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftsEnabledInterface;
use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;

/**
 * Reconciles the gift lines of a cart with what its address earns
 *
 * The address is the billing address of a virtual cart and the shipping address of any other. A cart shipped to several
 * addresses, and a cart of a store view where free gifts are off, earns no gift: every gift line, and every line that
 * carries a past gift's mark, leaves it, whatever quantity it was given, and the cart stores no spent amount; once it
 * ships to one address again, or its store view gives free gifts again, it earns as any other cart does. A cart
 * without lines stores no spent amount either. A gift line whose product can no longer be sold, or that carries an
 * error, leaves first, so it never blocks the checkout; it comes back only when the gift can be added again. A line
 * that carries a past gift's mark leaves too, so a past gift is never charged: such a request is refused when it is
 * added, and a line that reached the cart another way still goes. The cart gets its own gift line when it earns one.
 * Such a line is not taken as a gift line: without the gift option, a later add of the same product by the shopper
 * would merge into it. No removal counts as a gift the shopper declined. A gift of a rule the shopper declined is not added again. The spent amounts and the declined rules are
 * stored on the cart whether or not its lines change.
 */
class GiftReconciler implements GiftReconcilerInterface
{
    /**
     * @param EarnedGiftsInterface $earnedGifts Spent amounts and earned gifts of an address
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells gift lines from bought lines
     * @param GiftBuyRequestInterface $giftBuyRequest Tells a line that carries a past gift's mark
     * @param QuoteGiftStateInterface $giftState Reads the declined gift rules of the cart
     * @param QuoteGiftStateWriterInterface $giftStateWriter Stores the gift state of the cart
     * @param GiftLineFactoryInterface $giftLineFactory Creates the planner's view of a gift line
     * @param ReconciliationPlanner $planner Plans the changes to the gift lines
     * @param GiftLineWriterInterface $giftLineWriter Applies the changes to the cart
     * @param GiftsEnabledInterface $giftsEnabled Tells whether the cart's store view gives free gifts
     */
    public function __construct(
        private readonly EarnedGiftsInterface $earnedGifts,
        private readonly GiftItemIdentifierInterface $giftItemIdentifier,
        private readonly GiftBuyRequestInterface $giftBuyRequest,
        private readonly QuoteGiftStateInterface $giftState,
        private readonly QuoteGiftStateWriterInterface $giftStateWriter,
        private readonly GiftLineFactoryInterface $giftLineFactory,
        private readonly ReconciliationPlanner $planner,
        private readonly GiftLineWriterInterface $giftLineWriter,
        private readonly GiftsEnabledInterface $giftsEnabled
    ) {
    }

    /**
     * @inheritDoc
     */
    public function acceptsGiftLines(Quote $quote): bool
    {
        return !$quote->getIsMultiShipping() && $this->giftsEnabled->inStore((int)$quote->getStoreId());
    }

    /**
     * @inheritDoc
     */
    public function reconcile(Quote $quote): bool
    {
        if (!$this->acceptsGiftLines($quote)) {
            $changed = $this->removeEveryGiftLine($quote);
            $this->giftStateWriter->write($quote, [], $this->giftState->declinedRuleIds($quote));

            return $changed;
        }
        if ($quote->getAllVisibleItems() === []) {
            $this->giftStateWriter->write($quote, [], $this->giftState->declinedRuleIds($quote));

            return false;
        }

        $earned = $this->earnedGifts->forAddress(
            $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress()
        );

        $changed = false;
        $lines = [];
        $current = [];
        $unsavedLineId = 0;
        foreach ($quote->getAllVisibleItems() as $item) {
            $ruleId = $this->giftItemIdentifier->ruleIdOf($item);
            if ($ruleId === null) {
                if ($this->giftBuyRequest->ruleIdOf($item) !== null) {
                    $this->giftLineWriter->remove($quote, $item);
                    $changed = true;
                }
                continue;
            }
            if ($item->getData('has_error') || !$item->getProduct()->isSalable()) {
                $this->giftLineWriter->remove($quote, $item);
                $changed = true;
                continue;
            }

            $lineId = is_numeric($item->getId()) ? (int)$item->getId() : --$unsavedLineId;
            $lines[$lineId] = $item;
            $current[] = $this->giftLine($lineId, $ruleId, $item);
        }

        $declined = $this->giftState->declinedRuleIds($quote);
        $plan = $this->planner->plan($earned['desired'], $current, $declined);
        if ($this->giftLineWriter->apply($quote, $plan, $lines)) {
            $changed = true;
        }
        $this->giftStateWriter->write($quote, $earned['spent'], $declined);

        return $changed;
    }

    /**
     * Remove every gift line of the cart and every line that carries a past gift's mark
     *
     * @param Quote $quote Cart
     * @return bool Whether a line was removed
     */
    private function removeEveryGiftLine(Quote $quote): bool
    {
        $changed = false;
        foreach ($quote->getAllVisibleItems() as $item) {
            if ($this->giftItemIdentifier->isGift($item) || $this->giftBuyRequest->ruleIdOf($item) !== null) {
                $this->giftLineWriter->remove($quote, $item);
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * Create the planner's view of a gift line
     *
     * @param int $lineId Line id; negative for a line not saved yet
     * @param int $ruleId Id of the gift rule that added the line
     * @param Item $item Gift line of the cart
     * @return GiftLine
     */
    private function giftLine(int $lineId, int $ruleId, Item $item): GiftLine
    {
        return $this->giftLineFactory->create($lineId, $ruleId, (string)$item->getSku(), (int)$item->getQty());
    }
}
