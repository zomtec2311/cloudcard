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

use OCA\CloudCard\Db\Card;
use OCA\CloudCard\Db\CardMapper;
use OCA\CloudCard\Db\Category;
use OCA\CloudCard\Db\CategoryMapper;
use OCA\CloudCard\Db\TemplateCategoryMapper;
use OCA\CloudCard\Service\ImageService;
use OCA\CloudCard\Service\MailService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\Files\File;
use OCP\Files\IRootFolder;
use OCP\IRequest;
use OCP\Security\ISecureRandom;
use OCP\IAppConfig;

class CardController extends Controller {
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function __construct(
        string $appName,
        IRequest $request,
        private ?string $userId,
        private IRootFolder $rootFolder,
        private ImageService $imageService,
        private CardMapper $cardMapper,
        private CategoryMapper $categoryMapper,
        private TemplateCategoryMapper $templateCategoryMapper,
        private MailService $mailService,
        private ISecureRandom $random,
        private IAppConfig $config,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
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

    #[NoAdminRequired]
    public function listCategories(): DataResponse {
        $rows = array_map(
            static fn(Category $cat) => [
                'id' => $cat->getId(),
                'name' => $cat->getName(),
                'sortOrder' => $cat->getSortOrder(),
            ],
            $this->categoryMapper->findAllOrdered()
        );
        return new DataResponse($rows);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function getTemplateImage(string $filename): DataDisplayResponse|DataResponse {
        try {
            $file = $this->imageService->getTemplateFile($filename);
            return new DataDisplayResponse($file->getContent(), Http::STATUS_OK, [
                'Content-Type' => $file->getMimeType(),
            ]);
        } catch (\Throwable $e) {
            return new DataResponse(['error' => 'Not found'], Http::STATUS_NOT_FOUND);
        }
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function getUserPhotoPreview(int $fileId): DataDisplayResponse|DataResponse {
        if ($this->userId === null || $fileId <= 0) {
            return new DataResponse(['error' => 'Invalid request'], Http::STATUS_BAD_REQUEST);
        }

        try {
            $userFolder = $this->rootFolder->getUserFolder($this->userId);
            $nodes = $userFolder->getById($fileId);

            if (empty($nodes) || !($nodes[0] instanceof File)) {
                return new DataResponse(['error' => 'Photo not found'], Http::STATUS_NOT_FOUND);
            }

            /** @var File $file */
            $file = $nodes[0];
            if (!in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
                return new DataResponse(['error' => 'Unsupported image format'], Http::STATUS_UNSUPPORTED_MEDIA_TYPE);
            }

            return new DataDisplayResponse($file->getContent(), Http::STATUS_OK, [
                'Content-Type' => $file->getMimeType(),
                'Cache-Control' => 'private, max-age=300',
            ]);
        } catch (\Throwable $e) {
            return new DataDisplayResponse(['error' => 'Could not load photo'], Http::STATUS_NOT_FOUND);
        }
    }

    #[NoAdminRequired]
    public function send(
        string $recipientEmail,
        string $message,
        string $imageType,
        string $sendMode = 'link',
        ?string $templateFilename = null,
        ?int $userFileId = null
    ): DataResponse {
        $recipientEmail = trim($recipientEmail);
        $message = trim($message);

        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return new DataResponse(['error' => 'Invalid e-mail address'], Http::STATUS_BAD_REQUEST);
        }

        if ($message === '') {
            return new DataResponse(['error' => 'Please enter a greeting text'], Http::STATUS_BAD_REQUEST);
        }

        if (!in_array($imageType, ['template', 'custom'], true)) {
            return new DataResponse(['error' => 'Invalid motive type'], Http::STATUS_BAD_REQUEST);
        }

        if (!in_array($sendMode, ['link', 'html'], true)) {
            $sendMode = 'link';
        }

        $token = $this->random->generate(32, ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS);

        try {
            if ($imageType === 'custom' && $userFileId !== null && $userFileId > 0) {
                $storedFilename = $this->imageService->copyUserPhotoForCard($this->userId, $userFileId, $token);
            } elseif ($imageType === 'template' && $templateFilename !== null && trim($templateFilename) !== '') {
                $this->imageService->getTemplateFile($templateFilename);
                $storedFilename = basename($templateFilename);
            } else {
                return new DataResponse(['error' => 'No valid motive selected'], Http::STATUS_BAD_REQUEST);
            }

            $retentionDays = max(0, (int)$this->config->getValueString('cloudcard', 'retention_days', '30'));
            //$retentionDays = max(0, 30);
            $now = time();

            $card = new Card();
            $card->setToken($token);
            $card->setSenderId($this->userId);
            $card->setRecipientEmail($recipientEmail);
            $card->setImageType($imageType);
            $card->setImageFilename($storedFilename);
            $card->setMessage($message);
            $card->setCreatedAt($now);
            $card->setExpiresAt($retentionDays > 0 ? $now + ($retentionDays * 86400) : null);

            $this->cardMapper->insert($card);
            $this->mailService->sendCard($card, $sendMode);

            return new DataResponse([
                'status' => 'sent',
                'token' => $token,
            ], Http::STATUS_CREATED);
        } catch (\Throwable $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }
}
