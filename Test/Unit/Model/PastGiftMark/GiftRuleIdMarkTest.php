<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Model\PastGiftMark;

use Hryvinskyi\FreeGift\Model\PastGiftMark\GiftRuleIdMark;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A request is the request of a past gift of this module when its `free_gift_rule_id` field holds a positive whole
 * number, the id of the rule that gave the gift; any other value, or no such field, names no past gift
 */
class GiftRuleIdMarkTest extends TestCase
{
    /**
     * Rows of the request's fields and the gift rule they name
     *
     * @return array<string, array{0: array<string, mixed>, 1: int|null}>
     */
    public static function requests(): array
    {
        return [
            'the smallest positive whole number names its rule' => [['qty' => 1, 'free_gift_rule_id' => 1], 1],
            'zero names no rule' => [['qty' => 1, 'free_gift_rule_id' => 0], null],
            'a number that is not whole names no rule' => [['qty' => 1, 'free_gift_rule_id' => '1.5'], null],
            'a request without the field names no rule' => [['qty' => 1], null],
        ];
    }

    /**
     * @param array<string, mixed> $request Fields of the request
     * @param int|null $expectedRuleId Gift rule the request names
     * @return void
     */
    #[DataProvider('requests')]
    public function testTheRequestNamesThePastGiftsRuleOnlyWithAPositiveWholeNumber(
        array $request,
        ?int $expectedRuleId
    ): void {
        self::assertSame($expectedRuleId, (new GiftRuleIdMark())->ruleIdIn($request));
    }
}
