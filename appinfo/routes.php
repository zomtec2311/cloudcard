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
return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'admin#getSettings', 'url' => '/api/admin/settings', 'verb' => 'GET'],
        ['name' => 'admin#saveSettings', 'url' => '/api/admin/settings/{retentionDays}', 'verb' => 'PUT'],
        ['name' => 'admin#listTemplates', 'url' => '/api/admin/templates', 'verb' => 'GET'],
        ['name' => 'admin#uploadTemplate', 'url' => '/api/admin/templates', 'verb' => 'POST'],
        ['name' => 'admin#deleteTemplate', 'url' => '/api/admin/templates/{filename}', 'verb' => 'DELETE'],
        ['name' => 'admin#getAppFolder', 'url' => '/api/admin/templatepath', 'verb' => 'GET'],
        ['name' => 'card#listTemplates', 'url' => '/api/templates', 'verb' => 'GET'],
        ['name' => 'card#getTemplateImage', 'url' => '/api/templates/{filename}', 'verb' => 'GET'],
        ['name' => 'card#getUserPhotoPreview', 'url' => '/api/photo/{fileId}', 'verb' => 'GET'],
        ['name' => 'card#send', 'url' => '/api/cards/send', 'verb' => 'POST'],
        ['name' => 'public#view', 'url' => '/card/{token}', 'verb' => 'GET'],
        ['name' => 'public#image', 'url' => '/card/{token}/image', 'verb' => 'GET'],

        ['name' => 'admin#listCategories', 'url' => '/api/admin/categories', 'verb' => 'GET'],
        ['name' => 'admin#createCategory', 'url' => '/api/admin/categories', 'verb' => 'POST'],
        ['name' => 'admin#deleteCategory', 'url' => '/api/admin/categories/{id}', 'verb' => 'DELETE'],
        ['name' => 'admin#assignTemplateCategory', 'url' => '/api/admin/templates/{filename}/category', 'verb' => 'PUT'],
        ['name' => 'card#listCategories', 'url' => '/api/categories', 'verb' => 'GET'],
        ['name' => 'admin#reorderCategories', 'url' => '/api/admin/categories/reorder', 'verb' => 'PUT'],
        ['name' => 'admin#saveSetting', 'url' => '/api/admin/setsetting/{who}/{what}/{value}', 'verb' => 'PUT'],
    ],
];
