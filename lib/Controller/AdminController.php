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
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\IRequest;

class AdminController extends Controller {
    public function __construct(
        string $appName,
        IRequest $request,
        private IConfig $iconfig,
        private ImageService $imageService,
        private IAppConfig $config
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    public function getSettings(): DataResponse {
        return new DataResponse([
            'retentionDays' => (int)$this->config->getValueString('cloudcard', 'retention_days', '30'),
            'templates' => $this->imageService->listTemplates(),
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

    public function listTemplates(): DataResponse {
        return new DataResponse($this->imageService->listTemplates());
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
}
