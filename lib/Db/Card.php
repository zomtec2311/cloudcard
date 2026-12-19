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

use OCP\AppFramework\Db\Entity;

/**
 * @method string getToken()
 * @method void setToken(string $token)
 * @method string getSenderId()
 * @method void setSenderId(string $senderId)
 * @method string getRecipientEmail()
 * @method void setRecipientEmail(string $recipientEmail)
 * @method string getImageType()
 * @method void setImageType(string $imageType)
 * @method string getImageFilename()
 * @method void setImageFilename(string $imageFilename)
 * @method string getMessage()
 * @method void setMessage(string $message)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $createdAt)
 * @method int|null getExpiresAt()
 * @method void setExpiresAt(?int $expiresAt)
 */
class Card extends Entity {
    protected string $token = '';
    protected string $senderId = '';
    protected string $recipientEmail = '';
    protected string $imageType = 'template';
    protected string $imageFilename = '';
    protected string $message = '';
    protected int $createdAt = 0;
    protected ?int $expiresAt = null;

    public function __construct() {
        $this->addType('createdAt', 'integer');
        $this->addType('expiresAt', 'integer');
    }
}
