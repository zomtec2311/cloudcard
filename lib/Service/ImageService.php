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

namespace OCA\CloudCard\Service;

use OCP\Files\File;
use OCP\Files\IAppData;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;

class ImageService {
    private const TEMPLATES_FOLDER = 'img';
    private const CARDS_FOLDER = 'cards';
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function __construct(
        private IAppData $appData,
        private IRootFolder $rootFolder
    ) {}

    private function getOrCreateFolder(string $name): ISimpleFolder {
        try {
            return $this->appData->getFolder($name);
        } catch (NotFoundException $e) {
            return $this->appData->newFolder($name);
        }
    }

    /**
     * @return string[]
     */
    public function listTemplates(): array {
        $folder = $this->getOrCreateFolder(self::TEMPLATES_FOLDER);
        $names = [];
        foreach ($folder->getDirectoryListing() as $node) {
            if ($node instanceof ISimpleFile) {
                $names[] = $node->getName();
            }
        }
        sort($names);
        return $names;
    }

    public function getTemplateFile(string $filename): ISimpleFile {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename) {
            throw new \InvalidArgumentException('Ungültiger Vorlagen-Dateiname');
        }

        $folder = $this->getOrCreateFolder(self::TEMPLATES_FOLDER);
        return $folder->getFile($safeName);
    }

    public function getCardFile(string $filename): ISimpleFile {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename) {
            throw new \InvalidArgumentException('Ungültiger Kartenbild-Dateiname');
        }

        $folder = $this->getOrCreateFolder(self::CARDS_FOLDER);
        return $folder->getFile($safeName);
    }

    public function copyUserPhotoForCard(string $userId, int $fileId, string $token): string {
        $userFolder = $this->rootFolder->getUserFolder($userId);
        $nodes = $userFolder->getById($fileId);

        if (empty($nodes) || !($nodes[0] instanceof File)) {
            throw new NotFoundException('Ausgewähltes Foto nicht gefunden');
        }

        /** @var File $sourceFile */
        $sourceFile = $nodes[0];
        $mime = $sourceFile->getMimeType();
        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new \InvalidArgumentException('Nicht unterstütztes Bildformat: ' . $mime);
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };

        $targetFilename = $token . '.' . $ext;
        $cardsFolder = $this->getOrCreateFolder(self::CARDS_FOLDER);

        try {
            $targetFile = $cardsFolder->newFile($targetFilename);
            $targetFile->putContent($sourceFile->getContent());
        } catch (NotPermittedException $e) {
            throw new \RuntimeException('Kartenbild konnte nicht gespeichert werden: ' . $e->getMessage(), 0, $e);
        }

        return $targetFilename;
    }

    public function saveTemplate(string $filename, string $content, string $mimeType): string {
    if (!in_array($mimeType, self::ALLOWED_MIMES, true)) {
        throw new \InvalidArgumentException('Nicht unterstütztes Bildformat: ' . $mimeType);
    }

    $ext = match ($mimeType) {
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => 'jpg',
    };

    $base = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
    $safeName = ($base !== '' ? $base : 'template') . '.' . $ext;

    $folder = $this->getOrCreateFolder(self::TEMPLATES_FOLDER);
    try {
        $existing = $folder->getFile($safeName);
        $existing->putContent($content);
    } catch (NotFoundException $e) {
        $file = $folder->newFile($safeName);
        $file->putContent($content);
    }

    return $safeName;
}

public function deleteTemplate(string $filename): void {
    $safeName = basename($filename);
    if ($safeName === '' || $safeName !== $filename) {
        throw new \InvalidArgumentException('Ungültiger Vorlagen-Dateiname');
    }

    $folder = $this->getOrCreateFolder(self::TEMPLATES_FOLDER);
    try {
        $folder->getFile($safeName)->delete();
    } catch (NotFoundException $e) {
    }
}

public function deleteCardFile(string $filename): void {
    $safeName = basename($filename);
    if ($safeName === '' || $safeName !== $filename) {
        return;
    }

    $folder = $this->getOrCreateFolder(self::CARDS_FOLDER);
    try {
        $folder->getFile($safeName)->delete();
    } catch (NotFoundException $e) {
    }
}
}
