<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\ResourceModel;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The gift SKUs of cart price rules, in the `hryvinskyi_free_gift_rule_sku` table
 *
 * Each row is one SKU of one rule with its position in the rule's list; the rows leave with their rule through the
 * table's foreign key. The SKUs read for a rule are kept for the rest of the request, so a cart collected several times
 * in one request reads them once; replacing a rule's SKUs forgets what was kept for that rule, and the whole memory is
 * cleared between the requests an application server serves.
 */
class GiftRuleSkus implements GiftRuleSkusInterface, ResetAfterRequestInterface
{
    private const TABLE = 'hryvinskyi_free_gift_rule_sku';

    /**
     * @var array<int, list<string>> SKUs read in this request, per rule id
     */
    private array $read = [];

    /**
     * @param ResourceConnection $resourceConnection Gives the connection and the table name
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * @inheritDoc
     */
    public function skusOf(int $ruleId): array
    {
        return $this->skusOfRules([$ruleId])[$ruleId] ?? [];
    }

    /**
     * @inheritDoc
     */
    public function skusOfRules(array $ruleIds): array
    {
        $missing = array_values(array_unique(array_diff($ruleIds, array_keys($this->read))));
        if ($missing !== []) {
            $this->load($missing);
        }

        $skus = [];
        foreach ($ruleIds as $ruleId) {
            $skus[$ruleId] = $this->read[$ruleId] ?? [];
        }

        return $skus;
    }

    /**
     * @inheritDoc
     */
    public function replace(int $ruleId, array $skus): void
    {
        unset($this->read[$ruleId]);
        $rows = [];
        foreach ($this->cleaned($skus) as $position => $sku) {
            $rows[] = ['rule_id' => $ruleId, 'sku' => $sku, 'position' => $position];
        }

        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);
        $connection->beginTransaction();
        try {
            $connection->delete($table, ['rule_id = ?' => $ruleId]);
            if ($rows !== []) {
                $connection->insertMultiple($table, $rows);
            }
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw new CouldNotSaveException(
                __('The gift SKUs of cart price rule %1 could not be saved.', $ruleId),
                $exception
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->read = [];
    }

    /**
     * Read the SKUs of rules not read yet in one query and keep them, an empty list for a rule without gifts
     *
     * @param non-empty-list<int> $ruleIds Rule ids
     * @return void
     */
    private function load(array $ruleIds): void
    {
        $connection = $this->resourceConnection->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->resourceConnection->getTableName(self::TABLE), ['rule_id', 'sku'])
                ->where('rule_id IN (?)', $ruleIds)
                ->order(['rule_id ASC', 'position ASC'])
        );

        foreach ($ruleIds as $ruleId) {
            $this->read[$ruleId] = [];
        }
        foreach ($rows as $row) {
            $ruleId = is_array($row) ? $row['rule_id'] ?? null : null;
            $sku = is_array($row) ? $row['sku'] ?? null : null;
            if (is_numeric($ruleId) && is_string($sku)) {
                $this->read[(int)$ruleId][] = $sku;
            }
        }
    }

    /**
     * Trim the SKUs and drop empty ones and repeats, keeping the first occurrence of each in its place
     *
     * SKUs that differ only in letter case are repeats: the table compares them without regard to case.
     *
     * @param list<string> $skus SKUs as given
     * @return list<string>
     */
    private function cleaned(array $skus): array
    {
        $cleaned = [];
        foreach ($skus as $sku) {
            $sku = trim($sku);
            $key = mb_strtolower($sku);
            if ($sku !== '' && !isset($cleaned[$key])) {
                $cleaned[$key] = $sku;
            }
        }

        return array_values($cleaned);
    }
}
