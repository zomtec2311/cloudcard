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

namespace OCA\CloudCard\BackgroundJob;

use OCA\CloudCard\Db\Card;
use OCA\CloudCard\Db\CardMapper;
use OCA\CloudCard\Service\ImageService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
use OCP\IAppConfig;
use Psr\Log\LoggerInterface;

class CleanupExpiredCardsJob extends TimedJob {
    public function __construct(
        ITimeFactory $timeFactory,
        private IAppConfig $config,
        private CardMapper $cardMapper,
        private ImageService $imageService,
        private LoggerInterface $logger
    ) {
        parent::__construct($timeFactory);
        $this->setInterval(24 * 3600);
        $this->setTimeSensitivity(self::TIME_INSENSITIVE);
    }

    protected function run(mixed $argument): void {
        $days = max(0, (int)$this->config->getValueString('cloudcard', 'retention_days', '30'));
        if ($days <= 0) {
            return;
        }

        $now = time();
        $cutoff = $now - ($days * 86400);
        $expiredCards = $this->cardMapper->findExpiredBefore($cutoff);

        foreach ($expiredCards as $card) {
            $this->cleanupCard($card);
        }
    }

    private function cleanupCard(Card $card): void {
        $fileDeleted = true;

        if ($card->getImageType() === 'custom') {
            $filename = $card->getImageFilename();
            if ($filename !== '') {
                try {
                    $this->imageService->deleteCardFile($filename);
                } catch (\Throwable $e) {
                    $fileDeleted = false;
                    $this->logger->warning(
                        'CloudCard cleanup: Konnte Kartenbild ' . $filename . ' für Karte ' . $card->getId() . ' nicht löschen: ' . $e->getMessage(),
                        [
                            'app' => 'cloudcard',
                            'exception' => $e,
                        ]
                    );
                }
            }
        }

        if (!$fileDeleted) {
            return;
        }

        try {
            $this->cardMapper->delete($card);
        } catch (\Throwable $e) {
            $this->logger->error(
                'CloudCard cleanup: Konnte Karte ' . $card->getId() . ' nicht löschen: ' . $e->getMessage(),
                [
                    'app' => 'cloudcard',
                    'exception' => $e,
                ]
            );
        }
    }
}
