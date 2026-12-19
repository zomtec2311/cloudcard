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

namespace OCA\CloudCard\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000001Date20261216 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('cloudcard_cards')) {
            $table = $schema->createTable('cloudcard_cards');
            $table->addColumn('id', Types::BIGINT, [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('token', Types::STRING, [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('sender_id', Types::STRING, [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('recipient_email', Types::STRING, [
                'notnull' => true,
                'length' => 255,
            ]);
            $table->addColumn('image_type', Types::STRING, [
                'notnull' => true,
                'length' => 16, // 'template' or 'custom'
                'default' => 'template',
            ]);
            $table->addColumn('image_filename', Types::STRING, [
                'notnull' => true,
                'length' => 255,
            ]);
            $table->addColumn('message', Types::TEXT, [
                'notnull' => true,
            ]);
            $table->addColumn('created_at', Types::BIGINT, [
                'notnull' => true,
            ]);
            $table->addColumn('expires_at', Types::BIGINT, [
                'notnull' => false,
            ]);

            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['token'], 'cloudcard_token_idx');
            $table->addIndex(['sender_id'], 'cloudcard_sender_idx');
        }

        return $schema;
    }
}
