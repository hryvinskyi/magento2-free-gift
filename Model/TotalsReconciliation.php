<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;

/**
 * Collects a cart's totals a second time when its gift lines changed, and saves the change
 *
 * - Every gift line of a cart that may hold gift lines is set back to no charge before the collection, since a price
 *   the collection has counted stays in what it keeps on the line. A cart that may hold none gets no line kept free:
 *   its reconciliation removes them.
 * - The second collection runs once: the cart counts as being reconciled until it ends.
 * - Before it, every address forgets the lines it cached on its first read, so the added line is counted and the
 *   removed one is not, and the shipping rates are asked again for the new lines.
 * - The changed cart is then saved, so a flow that collects totals without saving, such as a totals estimate, does
 *   not add the gift again on every request. It is not saved when it has no id yet (the flow that creates it saves
 *   it), when it is flagged to recollect its totals on load (the load saves it right after), or when the collection
 *   runs inside the cart repository's own save.
 * - It is saved as it stands, through its resource model. The cart repository's save leaves every line's product
 *   options on the line, and a later repository save in the same request, such as the storefront's own after an add,
 *   takes them for a request to update the line: it may replace the line with a new one, after the totals are
 *   collected, so the new line would be stored without its price.
 * - A cart whose gift lines already match costs nothing more: no second collection and no save.
 */
class TotalsReconciliation implements TotalsReconciliationInterface
{
    /**
     * @param GiftReconcilerInterface $giftReconciler Reconciles the gift lines
     * @param GiftLineWriterInterface $giftLineWriter Keeps the gift lines at no charge
     * @param ReconciliationGuardInterface $guard Marks the cart as being reconciled, knows the repository's save
     * @param QuoteResource $quoteResource Saves the changed cart
     */
    public function __construct(
        private readonly GiftReconcilerInterface $giftReconciler,
        private readonly GiftLineWriterInterface $giftLineWriter,
        private readonly ReconciliationGuardInterface $guard,
        private readonly QuoteResource $quoteResource
    ) {
    }

    /**
     * @inheritDoc
     */
    public function beforeCollect(Quote $quote): void
    {
        if ($this->giftReconciler->acceptsGiftLines($quote)) {
            $this->giftLineWriter->keepGiftLinesFree($quote);
        }
    }

    /**
     * @inheritDoc
     */
    public function afterCollect(Quote $quote): void
    {
        $this->guard->reconciling($quote, function () use ($quote): void {
            if (!$this->giftReconciler->reconcile($quote)) {
                return;
            }

            foreach ($quote->getAllAddresses() as $address) {
                $address->unsetData('cached_items_all');
            }
            $quote->getShippingAddress()->setCollectShippingRates(true);
            $quote->setData('totals_collected_flag', false);
            $quote->collectTotals();

            if ($this->mustSave($quote)) {
                $this->quoteResource->save($quote);
            }
        });
    }

    /**
     * Check whether the changed cart is saved here rather than by the flow that holds it
     *
     * @param Quote $quote Changed cart
     * @return bool
     */
    private function mustSave(Quote $quote): bool
    {
        return $quote->getId() !== null
            && $quote->getData('trigger_recollect') != 1
            && !$this->guard->isRepositorySaving();
    }
}
