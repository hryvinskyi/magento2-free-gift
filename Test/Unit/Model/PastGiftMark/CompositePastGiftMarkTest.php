<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Model\PastGiftMark;

use Hryvinskyi\FreeGift\Model\PastGiftMark\CompositePastGiftMark;
use Hryvinskyi\FreeGiftApi\Api\PastGiftMarkInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A request is the request of a past gift when any registered mark finds one in it; when several do, the mark
 * registered first decides the rule
 */
class CompositePastGiftMarkTest extends TestCase
{
    /**
     * Rows of what each registered mark finds in the request, in their order, and the rule the request names
     *
     * @return array<string, array{0: list<int|null>, 1: int|null}>
     */
    public static function marks(): array
    {
        return [
            'no mark finds a past gift' => [[null, null], null],
            'only a mark registered later finds one' => [[null, 12], 12],
            'two marks find one: the first registered decides' => [[7, 12], 7],
        ];
    }

    /**
     * @param list<int|null> $found What each registered mark finds in the request, in their order
     * @param int|null $expectedRuleId Gift rule the request names
     * @return void
     */
    #[DataProvider('marks')]
    public function testTheFirstRegisteredMarkThatFindsAPastGiftNamesItsRule(array $found, ?int $expectedRuleId): void
    {
        $request = ['qty' => 1, 'options' => ['some_mark' => 'x']];
        $marks = [];
        foreach ($found as $index => $ruleId) {
            $mark = $this->createMock(PastGiftMarkInterface::class);
            $mark->method('ruleIdIn')->with($request)->willReturn($ruleId);
            $marks['mark_' . $index] = $mark;
        }

        self::assertSame($expectedRuleId, (new CompositePastGiftMark($marks))->ruleIdIn($request));
    }
}
