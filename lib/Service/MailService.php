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

use OCA\CloudCard\Db\Card;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\Mail\IMailer;

class MailService {
    public function __construct(
        private IMailer $mailer,
        private IURLGenerator $urlGenerator,
        private IUserManager $userManager,
        private ImageService $imageService
    ) {}

    public function sendCard(Card $card, string $mode = 'link'): void {
        $sender = $this->userManager->get($card->getSenderId());
        $senderName = $sender ? $sender->getDisplayName() : $card->getSenderId();

        $cardUrl = $this->urlGenerator->linkToRouteAbsolute('cloudcard.public.view', [
            'token' => $card->getToken(),
        ]);

        $message = $this->mailer->createMessage();
        $message->setTo([$card->getRecipientEmail()]);
        $message->setSubject(sprintf('Du hast eine Grußkarte von %s erhalten!', $senderName));

        if ($mode === 'html') {
            $file = $card->getImageType() === 'template'
                ? $this->imageService->getTemplateFile($card->getImageFilename())
                : $this->imageService->getCardFile($card->getImageFilename());

            $cid = $message->attachInline(
                $file->getContent(),
                $file->getName(),
                $file->getMimeType()
            );

            $imageSrc = is_string($cid) && $cid !== '' ? $cid : ('cid:' . $file->getName());

            $htmlBody = $this->buildFullHtmlCard($senderName, $card->getMessage(), $imageSrc, $cardUrl);
            $plainBody = sprintf(
                "Hallo!\n\n%s hat dir eine Grußkarte geschickt:\n\n%s\n\nIm Browser ansehen: %s",
                $senderName,
                $card->getMessage(),
                $cardUrl
            );
        } else {
            $htmlBody = $this->buildLinkHtmlMail($senderName, $cardUrl);
            $plainBody = sprintf(
                "Hallo!\n\n%s hat dir eine persönliche Grußkarte geschickt.\n\nHier öffnen: %s",
                $senderName,
                $cardUrl
            );
        }

        $message->setHtmlBody($htmlBody);
        $message->setPlainBody($plainBody);

        $failed = $this->mailer->send($message);
        if (!empty($failed)) {
            throw new \RuntimeException('E-Mail konnte nicht zugestellt werden an: ' . implode(', ', $failed));
        }
    }

    private function buildLinkHtmlMail(string $senderName, string $cardUrl): string {
        $safeSender = htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; background-color: #f4f5f7; padding: 30px; margin: 0;">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
    <tr>
      <td style="padding: 32px; text-align: center;">
        <h2 style="margin-top: 0; color: #222;">Eine Grußkarte für dich!</h2>
        <p style="color: #555; font-size: 16px; line-height: 1.5;">
          <strong>{$safeSender}</strong> hat dir eine persönliche Grußkarte über CloudCard gesendet.
        </p>
        <p style="margin: 28px 0;">
          <a href="{$safeUrl}" style="background-color: #0082c9; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;">
            Grußkarte öffnen
          </a>
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    private function buildFullHtmlCard(string $senderName, string $text, string $imageSrc, string $cardUrl): string {
        $safeSender = htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8');
        $safeText = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        $safeImg = htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; background-color: #f4f5f7; padding: 30px; margin: 0;">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.1);">
    <tr>
      <td>
        <img src="{$safeImg}" alt="Grußkarte" style="width: 100%; height: auto; display: block;">
      </td>
    </tr>
    <tr>
      <td style="padding: 28px 32px; color: #222; font-size: 16px; line-height: 1.6;">
        <p style="margin-top: 0;">{$safeText}</p>
        <p style="margin-bottom: 0; color: #666; font-size: 14px;">Herzliche Grüße,<br><strong>{$safeSender}</strong></p>
      </td>
    </tr>
    <tr>
      <td style="padding: 16px 32px; background-color: #fafafa; text-align: center; font-size: 12px; color: #888;">
        Wird das Bild nicht angezeigt? <a href="{$safeUrl}" style="color: #0082c9;">Karte im Browser öffnen</a>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}
