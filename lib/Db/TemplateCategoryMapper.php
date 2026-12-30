<?php
/**
 *
 * CloudCard APP (Nextcloud)
 *
 * @author Wolfgang Tödt <wtoedt@gmail.com>
 *
 * @copyright Copyright (c) 2026 Wolfgang Tödt
 *
 * @license GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */

declare(strict_types=1);

namespace OCA\CloudCard\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<TemplateCategory>
 */
class TemplateCategoryMapper extends QBMapper {
    public function __construct(IDBConnection $db) {
        parent::__construct($db, 'cloudcard_tpl_cats', TemplateCategory::class);
    }

    /**
     * @return array<string, int> filename => categoryId
     */
    public function getMap(): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('filename', 'category_id')
            ->from($this->getTableName());

        $result = $qb->executeQuery();
        $map = [];
        while ($row = $result->fetch()) {
            $map[(string)$row['filename']] = (int)$row['category_id'];
        }
        $result->closeCursor();
        return $map;
    }

    public function setCategoryForFilename(string $filename, ?int $categoryId): void {
        if ($categoryId === null || $categoryId <= 0) {
            $this->deleteByFilename($filename);
            return;
        }

        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from($this->getTableName())
                ->where($qb->expr()->eq('filename', $qb->createNamedParameter($filename)));
            /** @var TemplateCategory $existing */
            $existing = $this->findEntity($qb);
            $existing->setCategoryId($categoryId);
            $this->update($existing);
        } catch (DoesNotExistException) {
            $entry = new TemplateCategory();
            $entry->setFilename($filename);
            $entry->setCategoryId($categoryId);
            $this->insert($entry);
        }
    }

    public function deleteByFilename(string $filename): void {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('filename', $qb->createNamedParameter($filename)));
        $qb->executeStatement();
    }

    public function deleteByCategoryId(int $categoryId): void {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('category_id', $qb->createNamedParameter($categoryId, IQueryBuilder::PARAM_INT)));
        $qb->executeStatement();
    }
}
