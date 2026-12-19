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

use OCA\CloudCard\Db\CardMapper;
use OCA\CloudCard\Service\ImageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\TemplateResponse;
use Psr\Log\LoggerInterface;
use OCP\IRequest;

class PublicController extends Controller {
    private LoggerInterface $logger;

    public function __construct(
        string $appName,
        IRequest $request,
        private CardMapper $cardMapper,
        private ImageService $imageService,
        LoggerInterface $logger
    ) {
        parent::__construct($appName, $request);
        $this->logger = $logger;
    }

    #[PublicPage]
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function view(string $token): TemplateResponse {
        try {
            $card = $this->cardMapper->findByToken($token);
            return new TemplateResponse('cloudcard', 'publicCard', [
                'card' => $card,
            ], 'guest');
        } catch (\Throwable $e) {
            $this->logger->error('CloudCard public view failed: ' . $e->getMessage(), [
                'app' => 'cloudcard',
                'exception' => $e,
            ]);
            $response = new TemplateResponse('cloudcard', 'publicCard', [
                'card' => null,
            ], 'guest');
            $response->setStatus(Http::STATUS_NOT_FOUND);
            return $response;
        }
    }

    #[PublicPage]
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function image(string $token): DataDisplayResponse {
        try {
            $card = $this->cardMapper->findByToken($token);
            $file = $card->getImageType() === 'custom'
                ? $this->imageService->getCardFile($card->getImageFilename())
                : $this->imageService->getTemplateFile($card->getImageFilename());

            return new DataDisplayResponse($file->getContent(), Http::STATUS_OK, [
                'Content-Type' => $file->getMimeType(),
                'Cache-Control' => 'public, max-age=86400',
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('CloudCard public image failed for token ' . $token . ': ' . $e->getMessage(), [
                'app' => 'cloudcard',
                'exception' => $e,
            ]);
            return new DataDisplayResponse('', Http::STATUS_NOT_FOUND);
        }
    }
}
