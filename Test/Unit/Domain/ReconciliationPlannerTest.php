<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Domain;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use Hryvinskyi\FreeGift\Domain\GiftLine;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlanner;
use Hryvinskyi\FreeGift\Test\Unit\Fake\ReconciliationPlanFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The gift lines of a cart are brought in line with the gifts it earns: a missing gift is added, a line with another
 * quantity gets the earned one, a line nobody earns or whose rule the shopper declined leaves, and of two lines of
 * one gift only the first stays
 */
class ReconciliationPlannerTest extends TestCase
{
    /**
     * Rows of earned gifts, current gift lines and declined rules, with the plan that reconciles them
     *
     * Earned gifts are [rule id, SKU, qty], lines are [line id, rule id, SKU, qty].
     *
     * @return array<string, array{
     *     0: list<array{0: int, 1: string, 2: int}>,
     *     1: list<array{0: int, 1: int, 2: string, 3: int}>,
     *     2: list<int>,
     *     3: list<array{0: int, 1: string, 2: int}>,
     *     4: array<int, int>,
     *     5: list<int>
     * }>
     */
    public static function carts(): array
    {
        return [
            'an earned gift without a line is added' => [
                [[7, 'G', 1]], [], [],
                [[7, 'G', 1]], [], [],
            ],
            'a line with another quantity gets the earned one' => [
                [[7, 'G', 2]], [[5, 7, 'G', 1]], [],
                [], [5 => 2], [],
            ],
            'a line that already matches what is earned is left alone' => [
                [[7, 'G', 1]], [[5, 7, 'G', 1]], [],
                [], [], [],
            ],
            'a line of a SKU the rule no longer gives leaves and the SKU it gives is added' => [
                [[7, 'G', 1]], [[6, 7, 'H', 1]], [],
                [[7, 'G', 1]], [], [6],
            ],
            'a line of the same SKU from another rule is not this rule\'s gift' => [
                [[7, 'G', 1]], [[5, 8, 'G', 1]], [],
                [[7, 'G', 1]], [], [5],
            ],
            'a declined rule adds nothing and its line leaves' => [
                [[7, 'G', 1]], [[5, 7, 'G', 1]], [7],
                [], [], [5],
            ],
            'of two lines of one gift the first gets the earned quantity and the other leaves' => [
                [[7, 'G', 2]], [[5, 7, 'G', 1], [6, 7, 'G', 1]], [],
                [], [5 => 2], [6],
            ],
            'a line whose SKU differs from the earned one only in letter case is the same gift' => [
                [[7, 'abc', 1]], [[5, 7, 'ABC', 1]], [],
                [], [], [],
            ],
        ];
    }

    /**
     * @param list<array{0: int, 1: string, 2: int}> $desired Earned gifts as [rule id, SKU, qty]
     * @param list<array{0: int, 1: int, 2: string, 3: int}> $current Gift lines as [line id, rule id, SKU, qty]
     * @param list<int> $declined Declined gift rule ids
     * @param list<array{0: int, 1: string, 2: int}> $additions Gifts to add as [rule id, SKU, qty]
     * @param array<int, int> $qtyChanges New quantity per line id
     * @param list<int> $removals Line ids to remove
     * @return void
     */
    #[DataProvider('carts')]
    public function testTheGiftLinesAreBroughtInLineWithTheGiftsEarned(
        array $desired,
        array $current,
        array $declined,
        array $additions,
        array $qtyChanges,
        array $removals
    ): void {
        $plan = (new ReconciliationPlanner(new ReconciliationPlanFactoryFake()))->plan(
            array_map(static fn (array $gift): DesiredGift => new DesiredGift(...$gift), $desired),
            array_map(static fn (array $line): GiftLine => new GiftLine(...$line), $current),
            $declined
        );

        self::assertSame(
            [
                'additions' => $additions,
                'qtyChanges' => $qtyChanges,
                'removals' => $removals,
                'isEmpty' => $additions === [] && $qtyChanges === [] && $removals === [],
            ],
            [
                'additions' => array_map(
                    static fn (DesiredGift $gift): array => [$gift->ruleId(), $gift->sku(), $gift->qty()],
                    $plan->additions()
                ),
                'qtyChanges' => $plan->qtyChanges(),
                'removals' => $plan->removals(),
                'isEmpty' => $plan->isEmpty(),
            ]
        );
    }
}
