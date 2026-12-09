<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlan;
use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;

/**
 * Adds, resizes and removes gift lines on a cart
 *
 * A gift line is a line of the gift product that carries the gift rule's id in an option of its own, so it never
 * merges with a bought line of the same product, and in its buy request, so the order item keeps it. It costs nothing.
 * Its quantity is the quantity earned; a quantity the stock cannot hold falls back to the line's previous quantity,
 * and a line that still carries an error leaves the cart, so a gift never blocks the checkout.
 *
 * The totals collection runs inside the shopper's own add, update and checkout actions: a gift that cannot be added
 * leaves no exception, no message and no error behind.
 *
 * A cart is given one gift once per request, however many objects hold the cart: the second object reads the cart's
 * lines as they were before the first object added the gift, so without that memory both would add it.
 */
class GiftLineWriter implements GiftLineWriterInterface
{
    /**
     * @param SalableGiftProductInterface $salableGiftProduct Gives the product of a gift the cart can be given
     * @param DataObjectFactory $dataObjectFactory Creates the buy request of a gift line
     * @param ReconciliationGuardInterface $guard Marks the removals as the reconciliation's own
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells gift lines from bought lines
     * @param GiftsAddedInRequestInterface $giftsAddedInRequest Knows the gifts the cart was given in this request
     */
    public function __construct(
        private readonly SalableGiftProductInterface $salableGiftProduct,
        private readonly DataObjectFactory $dataObjectFactory,
        private readonly ReconciliationGuardInterface $guard,
        private readonly GiftItemIdentifierInterface $giftItemIdentifier,
        private readonly GiftsAddedInRequestInterface $giftsAddedInRequest
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(Quote $quote, ReconciliationPlan $plan, array $lines): bool
    {
        $changed = false;
        foreach ($plan->removals() as $lineId) {
            if (isset($lines[$lineId])) {
                $this->remove($quote, $lines[$lineId]);
                unset($lines[$lineId]);
                $changed = true;
            }
        }
        foreach ($plan->qtyChanges() as $lineId => $qty) {
            if (isset($lines[$lineId]) && $this->changeQty($quote, $lines[$lineId], $qty)) {
                $changed = true;
            }
        }
        foreach ($plan->additions() as $gift) {
            if ($this->add($quote, $gift)) {
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function keepGiftLinesFree(Quote $quote): void
    {
        foreach ($quote->getAllVisibleItems() as $line) {
            if ($this->giftItemIdentifier->isGift($line)) {
                $this->keepFree($line);
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function remove(Quote $quote, Item $line): void
    {
        $errors = $line->getErrorInfos();
        $this->guard->removingLines(static fn (): Quote => $quote->deleteItem($line));

        foreach ($errors as $error) {
            $code = is_array($error) ? $error['code'] ?? null : null;
            if ($code === null || $this->anyLineCarries($quote, $code)) {
                continue;
            }
            // An empty error type reaches the errors of every type.
            $quote->removeErrorInfosByParams('', ['origin' => $error['origin'] ?? null, 'code' => $code]);
        }
    }

    /**
     * Set a gift line to the quantity earned
     *
     * @param Quote $quote Cart
     * @param Item $line Gift line
     * @param int $qty Quantity earned
     * @return bool Whether the line changed: resized, or removed because no quantity fits the stock
     */
    private function changeQty(Quote $quote, Item $line, int $qty): bool
    {
        $previousQty = $line->getQty();
        $line->setQty($qty);
        if (!$this->hasError($line)) {
            return true;
        }

        $line->setQty($previousQty);
        if (!$this->hasError($line)) {
            return false;
        }

        $this->remove($quote, $line);

        return true;
    }

    /**
     * Add an earned gift as a new line at no charge, when its product can be sold and the cart has not been given it
     * earlier in this request
     *
     * @param Quote $quote Cart
     * @param DesiredGift $gift Earned gift
     * @return bool Whether the line was added
     */
    private function add(Quote $quote, DesiredGift $gift): bool
    {
        $cartId = is_numeric($quote->getId()) ? (int)$quote->getId() : null;
        if ($cartId !== null && $this->giftsAddedInRequest->has($cartId, $gift->ruleId(), $gift->sku())) {
            return false;
        }

        $product = $this->salableGiftProduct->forCart($quote, $gift->sku());
        if ($product === null) {
            return false;
        }

        $product->addCustomOption(GiftItemIdentifier::OPTION_CODE, (string)$gift->ruleId());
        $buyRequest = $this->dataObjectFactory->create([
            'data' => [
                'qty' => $gift->qty(),
                GiftItemIdentifier::OPTION_CODE => $gift->ruleId(),
            ],
        ]);

        $messages = $quote->getData('messages');
        $hadError = $this->hasError($quote);
        try {
            $line = $quote->addProduct($product, $buyRequest);
        } catch (LocalizedException) {
            $line = null;
        }

        if (!$line instanceof Item) {
            $this->forgetFailedAdd($quote, $messages, $hadError);

            return false;
        }

        $line->setCustomPrice(0);
        $line->setOriginalCustomPrice(0);
        if ($cartId !== null) {
            $this->giftsAddedInRequest->remember($cartId, $gift->ruleId(), $gift->sku());
        }

        return true;
    }

    /**
     * Take back what a failed add reported on the cart: its messages, and its errors when the cart had none before
     *
     * @param Quote $quote Cart
     * @param mixed $messages Messages the cart held before the add
     * @param bool $hadError Whether the cart carried an error before the add
     * @return void
     */
    private function forgetFailedAdd(Quote $quote, mixed $messages, bool $hadError): void
    {
        $quote->setData('messages', $messages);
        if (!$hadError) {
            $quote->setHasError(false);
        }
    }

    /**
     * Keep a gift line at no charge, touching it only when its price is not zero already
     *
     * @param Item $line Gift line
     * @return void
     */
    private function keepFree(Item $line): void
    {
        if ($this->isZero($line->getCustomPrice()) && $this->isZero($line->getOriginalCustomPrice())) {
            return;
        }

        $line->setCustomPrice(0);
        $line->setOriginalCustomPrice(0);
    }

    /**
     * Check whether a stored price is zero
     *
     * @param mixed $price Price as stored, null when none is set
     * @return bool
     */
    private function isZero(mixed $price): bool
    {
        return is_numeric($price) && (float)$price === 0.0;
    }

    /**
     * Check whether a cart or a cart line carries an error
     *
     * @param Quote|Item $subject Cart or cart line
     * @return bool
     */
    private function hasError(Quote|Item $subject): bool
    {
        return (bool)$subject->getData('has_error');
    }

    /**
     * Check whether a line still in the cart carries an error of the given code
     *
     * @param Quote $quote Cart
     * @param mixed $code Error code
     * @return bool
     */
    private function anyLineCarries(Quote $quote, mixed $code): bool
    {
        foreach ($quote->getAllItems() as $item) {
            if (!$item instanceof Item) {
                continue;
            }
            foreach ($item->getErrorInfos() as $error) {
                if (is_array($error) && ($error['code'] ?? null) == $code) {
                    return true;
                }
            }
        }

        return false;
    }
}
