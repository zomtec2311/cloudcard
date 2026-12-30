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
use OCP\IL10N;
use OCP\IAppConfig;

class MailService {
    public function __construct(
        private IMailer $mailer,
        private IURLGenerator $urlGenerator,
        private IUserManager $userManager,
        private ImageService $imageService,
        private IL10N $l,
        private IAppConfig $config,
    ) {
      $this->l = $l;
    }

    public function sendCard(Card $card, string $mode = 'link'): void {
        $sender = $this->userManager->get($card->getSenderId());
        $senderName = $sender ? $sender->getDisplayName() : $card->getSenderId();

        $cardUrl = $this->urlGenerator->linkToRouteAbsolute('cloudcard.public.view', [
            'token' => $card->getToken(),
        ]);

        $message = $this->mailer->createMessage();
        $message->setTo([$card->getRecipientEmail()]);
        //$message->setSubject(sprintf('Du hast eine Grußkarte von %s erhalten', $senderName));
        $message->setSubject($this->l->t('You received a greeting card from %1$s', [$senderName]));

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
            $plainBody = $this->l->t('Hello! \n\n%1$s has sent you a greeting card: \n\n%2$s\n\n View in the browser: %3$s', [$senderName, $card->getMessage(), $cardUrl]);
            //
        } else {
            $htmlBody = $this->buildLinkHtmlMail($senderName, $cardUrl);
            /*
            $plainBody = sprintf(
                "Hallo!\n\n%s hat dir eine persönliche Grußkarte geschickt.\n\nHier öffnen: %s",
                $senderName,
                $cardUrl
            );
            */
            $plainBody = $this->l->t('Hello! \n\n%1$s sent you a personal greeting card. \n\n Open here: %2$s', [$senderName, $cardUrl]);

        }

        $message->setHtmlBody($htmlBody);
        $message->setPlainBody($plainBody);

        $failed = $this->mailer->send($message);
        if (!empty($failed)) {
            throw new \RuntimeException('E-mail could not be delivered to: ' . implode(', ', $failed));
        }
    }

    private function buildLinkHtmlMail(string $senderName, string $cardUrl): string {
        $days = max(0, (int)$this->config->getValueString('cloudcard', 'retention_days', '30'));
        $now = time();
        $expired = $now + ($days * 86400);
        $safeSender = htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; background-color: #f4f5f7; padding: 30px; margin: 0;">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
    <tr>
      <td style="padding: 32px; text-align: center;">
        <h2 style="margin-top: 0; color: #222;">{$this->l->t('A greeting card for you!')}</h2>
        <p style="color: #555; font-size: 16px; line-height: 1.5;">
         {$this->l->t('%1$s%2$s%3$s sent you a personal greeting card via CloudCard.', ['<strong>', $safeSender, '</strong>'])}
        </p>
        <p style="margin: 28px 0;">
          <a href="{$safeUrl}" style="background-color: #0082c9; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;">
          {$this->l->t('Open greeting card')}
          </a>
        </p>
        <p style="margin: 28px 0;">
          {$this->l->t('This greeting card is available until %1$s%2$s%3$s. Then this card will be  deleted.', ['<strong>', $this->l->l('date', $expired), '</strong>'])}
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    private function buildFullHtmlCard(string $senderName, string $text, string $imageSrc, string $cardUrl): string {
        $days = max(0, (int)$this->config->getValueString('cloudcard', 'retention_days', '30'));
        $now = time();
        $expired = $now + ($days * 86400);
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
        <img src="{$safeImg}" alt="{$this->l->t('Greeting card')}" title="{$this->l->t('Greeting card')}" style="width: 100%; height: auto; display: block;">
      </td>
    </tr>
    <tr>
      <td style="padding: 28px 32px; color: #222; font-size: 16px; line-height: 1.6;">
        <p style="margin-top: 0;">{$safeText}</p>
        <p style="margin-bottom: 0; color: #666; font-size: 14px;">{$this->l->t('This greeting card was sent from %1$s%2$s%3$s via CloudCard.', ['<strong>', $safeSender, '</strong>'])}</p>
      </td>
    </tr>
    <tr>
      <td style="padding:16px 32px 4px 32px; background-color: #fafafa; text-align: center; font-size: 12px; color: #888;">
        {$this->l->t('Is the image not displayed? %1$s%2$s%3$s Open card in browser%4$s', ['<a href="', $safeUrl, '" style="color: #0082c9;">', '</a>'])}
      </td>
    </tr>
    <tr>
      <td style="padding: 4px 32px 16px 32px; background-color: #fafafa; text-align: center; font-size: 12px; color: #888;">
        {$this->l->t('This greeting card is available until %1$s%2$s%3$s. Then this card will be  deleted.', ['<strong>', $this->l->l('date', $expired), '</strong>'])}
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}
