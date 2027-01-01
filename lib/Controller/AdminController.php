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

namespace OCA\CloudCard\Controller;

use OCA\CloudCard\Service\ImageService;
use OCA\CloudCard\Db\Category;
use OCA\CloudCard\Db\CategoryMapper;
use OCA\CloudCard\Db\TemplateCategoryMapper;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\IRequest;
use OCP\AppFramework\Db\DoesNotExistException;

class AdminController extends Controller {
    public function __construct(
        string $appName,
        IRequest $request,
        private IConfig $iconfig,
        private ImageService $imageService,
        private CategoryMapper $categoryMapper,
        private TemplateCategoryMapper $templateCategoryMapper,
        private IAppConfig $config
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    public function getSettings(): DataResponse {
        return new DataResponse([
            'retentionDays' => (int)$this->config->getValueString('cloudcard', 'retention_days', '30'),
            'templates' => $this->imageService->listTemplates(),
            'catmenu' => (boolean)$this->config->getValueBool('cloudcard', 'catmenu', false),
        ]);
    }

    public function getAppFolder(): DataResponse {
        return new DataResponse([
            'templatepath' => $this->iconfig->getSystemValue('datadirectory') . '/appdata_' . $this->iconfig->getSystemValue('instanceid') . '/cloudcard/img/',
        ]);
    }

    public function saveSettings(int $retentionDays): DataResponse {
        $days = max(0, min(3650, $retentionDays));
        $this->config->setValueString('cloudcard', 'retention_days', (string)$days);

        return new DataResponse(['retentionDays' => $days]);
    }

    public function saveSetting(string $who, string $what, $value): DataResponse {
        switch ($what) {
            case 'boolean':
                $value = ($value === 'true') ? true:false;
                $this->config->setValueBool('cloudcard', $who, $value);
                break;
            case 'integer':
                $value = (int)$value;
                $this->config->setValueInt('cloudcard', $who, $value);
                break;
            default:
                return new DataResponse([
                    'message' => 'invalid call',
        ]);
            }

        return new DataResponse([
            'who' => $who,
            'what' => $what,
            'value' => $value,
        ]);
    }

    public function listTemplates(): DataResponse {
        $map = $this->templateCategoryMapper->getMap();
        $items = array_map(
            static fn(string $filename) => [
                'filename' => $filename,
                'categoryId' => $map[$filename] ?? null,
            ],
            $this->imageService->listTemplates()
        );
        return new DataResponse($items);
    }

    public function uploadTemplate(): DataResponse {
        $file = $this->request->getUploadedFile('file');
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return new DataResponse(['error' => 'Invalid file upload'], Http::STATUS_BAD_REQUEST);
        }

        $content = file_get_contents($file['tmp_name']);
        if ($content === false) {
            return new DataResponse(['error' => 'Could not read uploaded file'], Http::STATUS_INTERNAL_SERVER_ERROR);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($content) ?: ($file['type'] ?? 'application/octet-stream');

        try {
            $savedName = $this->imageService->saveTemplate(
                $file['name'],
                $content,
                $mimeType
            );
            return new DataResponse([
                'filename' => $savedName,
                'templates' => $this->imageService->listTemplates(),
            ], Http::STATUS_CREATED);
        } catch (\Throwable $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }
    }

    public function deleteTemplate(string $filename): DataResponse {
        try {
            $this->imageService->deleteTemplate($filename);
            return new DataResponse([
                'status' => 'deleted',
                'templates' => $this->imageService->listTemplates(),
            ]);
        } catch (\Throwable $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_NOT_FOUND);
        }
    }

    public function listCategories(): DataResponse {
        return new DataResponse($this->serializeCategories());
    }

    public function createCategory(string $name, int $sortOrder = 0): DataResponse {
        $cleanName = trim($name);
        if ($cleanName === '') {
            return new DataResponse(['error' => 'Kategoriename darf nicht leer sein'], Http::STATUS_BAD_REQUEST);
        }

        $category = new Category();
        $category->setName($cleanName);
        $category->setSortOrder($sortOrder);
        $this->categoryMapper->insert($category);

        return new DataResponse([
            'category' => [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'sortOrder' => $category->getSortOrder(),
            ],
            'categories' => $this->serializeCategories(),
        ], Http::STATUS_CREATED);
    }

    public function deleteCategory(int $id): DataResponse {
        try {
            $this->categoryMapper->findById($id);
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'Kategorie nicht gefunden'], Http::STATUS_NOT_FOUND);
        }

        $this->templateCategoryMapper->deleteByCategoryId($id);
        $this->categoryMapper->deleteById($id);

        return new DataResponse([
            'status' => 'deleted',
            'categories' => $this->serializeCategories(),
        ]);
    }

    public function assignTemplateCategory(string $filename, ?int $categoryId = null): DataResponse {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename) {
            return new DataResponse(['error' => 'Ungültiger Dateiname'], Http::STATUS_BAD_REQUEST);
        }

        $this->templateCategoryMapper->setCategoryForFilename($safeName, $categoryId);
        return new DataResponse([
            'filename' => $safeName,
            'categoryId' => $categoryId,
        ]);
    }

    private function serializeCategories(): array {
        return array_map(
            static fn(Category $cat) => [
                'id' => $cat->getId(),
                'name' => $cat->getName(),
                'sortOrder' => $cat->getSortOrder(),
            ],
            $this->categoryMapper->findAllOrdered()
        );
    }

    /**
    * @param int[] $orderedIds
    */
    public function reorderCategories(array $orderedIds): DataResponse {
        if (empty($orderedIds)) {
            return new DataResponse(['error' => 'Keine IDs übergeben'], Http::STATUS_BAD_REQUEST);
        }

        $this->categoryMapper->updateOrder($orderedIds);

        return new DataResponse([
            'status' => 'reordered',
            'categories' => $this->serializeCategories(),
        ]);
    }
}
