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

/** @var array $_ */
$card = $_['card'] ?? null;
$urlGenerator = \OCP\Server::get(\OCP\IURLGenerator::class);
?>
<div style="max-width: 680px; margin: 40px auto; background: var(--color-main-background); border-radius: 12px; box-shadow: 0 6px 24px rgba(0,0,0,0.12); overflow: hidden;">
    <?php if ($card === null): ?>
        <div style="padding: 40px; text-align: center; color: #000000">
            <h2>Greeting card not found</h2>
            <p>This link is invalid or the card has already expired.</p>
        </div>
    <?php else: ?>
        <?php
        $imageUrl = $urlGenerator->linkToRoute('cloudcard.public.image', [
            'token' => $card->getToken(),
        ]);
        ?>
        <img src="<?= p($imageUrl) ?>"
             alt="Grußkarte"
             style="width: 100%; height: auto; display: block;">
        <div style="background: var(--color-main-background); padding: 32px; font-size: 1.15em; line-height: 1.6; white-space: pre-wrap; color: var(--color-main-text);">
            <?= p($card->getMessage()) ?>
        </div>
    <?php endif; ?>
</div>
