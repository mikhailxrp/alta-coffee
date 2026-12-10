<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?= e($subject) ?></title>
</head>
<body style="margin: 0; padding: 0; background-color: <?= e($layout['page_bg']) ?>; font-family: Arial, Helvetica, sans-serif; color: <?= e($layout['text_primary']) ?>; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;">
<?php if ($preheader !== ''): ?>
	<div style="display: none; max-height: 0; max-width: 0; overflow: hidden; opacity: 0; font-size: 1px; line-height: 1px; color: <?= e($layout['page_bg']) ?>;">
		<?= e($preheader) ?>
	</div>
<?php endif; ?>
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; background-color: <?= e($layout['page_bg']) ?>;">
		<tr>
			<td align="center" style="padding: 24px 12px;">
				<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: <?= e($layout['card_bg']) ?>; border: 1px solid <?= e($layout['border_color']) ?>; border-radius: 12px; overflow: hidden;">
<?php if ($styleConfig['accent_bar'] !== ''): ?>
					<tr>
						<td height="4" style="height: 4px; font-size: 0; line-height: 0; background-color: <?= e($styleConfig['accent_bar']) ?>;">&nbsp;</td>
					</tr>
<?php endif; ?>
					<tr>
						<td style="padding: 24px 32px 16px 32px; border-bottom: 1px solid <?= e($layout['border_color']) ?>;">
							<table role="presentation" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td align="center" valign="middle" width="32" height="32" style="width: 32px; height: 32px; background-color: <?= e($layout['logo_bg']) ?>; color: <?= e($layout['logo_color']) ?>; border-radius: 8px; font-family: Arial, Helvetica, sans-serif; font-size: 16px; font-weight: 700; line-height: 32px; text-align: center;">
										A
									</td>
									<td style="padding-left: 10px; font-family: Arial, Helvetica, sans-serif; font-size: 18px; font-weight: 700; color: <?= e($layout['text_primary']) ?>; line-height: 1.2;">
										Альта-Кофе
									</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td style="padding: 28px 32px 32px 32px;">
<?php if ($style !== 'plain' && $badge !== '' && $styleConfig['badge_bg'] !== ''): ?>
							<p style="margin: 0 0 14px 0;">
								<span style="display: inline-block; padding: 4px 12px; border-radius: 999px; background-color: <?= e($styleConfig['badge_bg']) ?>; color: <?= e($styleConfig['badge_color']) ?>; font-family: Arial, Helvetica, sans-serif; font-size: 12px; font-weight: 700; line-height: 1.4; letter-spacing: 0.04em; text-transform: uppercase;">
									<?= e($badge) ?>
								</span>
							</p>
<?php endif; ?>
							<h1 style="margin: 0 0 18px 0; font-family: Arial, Helvetica, sans-serif; font-size: 26px; font-weight: 700; line-height: 1.25; color: <?= e($layout['text_primary']) ?>;">
								<?= e($heading) ?>
							</h1>
<?php foreach ($bodyParagraphs as $lines): ?>
							<p style="margin: 0 0 16px 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; line-height: 1.6; color: <?= e($layout['text_primary']) ?>;">
<?php foreach ($lines as $lineIndex => $line): ?>
<?php if ($lineIndex > 0): ?><br /><?php endif; ?><?= e($line) ?>
<?php endforeach; ?>
							</p>
<?php endforeach; ?>
<?php if ($buttonText !== '' && $buttonFullUrl !== ''): ?>
							<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 24px 0 4px 0;">
								<tr>
									<td align="center" style="border-radius: 999px; background-color: <?= e($styleConfig['button_bg']) ?>;">
										<a href="<?= e($buttonFullUrl) ?>" target="_blank" rel="noopener noreferrer" style="display: inline-block; padding: 13px 26px; font-family: Arial, Helvetica, sans-serif; font-size: 15px; font-weight: 700; line-height: 1.2; color: <?= e($styleConfig['button_color']) ?>; text-decoration: none; border-radius: 999px;">
											<?= e($buttonText) ?>
										</a>
									</td>
								</tr>
							</table>
<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td style="padding: 20px 32px 24px 32px; background-color: <?= e($layout['footer_bg']) ?>; border-top: 1px solid <?= e($layout['border_color']) ?>;">
							<p style="margin: 0 0 8px 0; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.5; color: <?= e($layout['text_secondary']) ?>;">
								Ты получил(а) это письмо, потому что подписался(-ась) на скидку на сайте Альта-Кофе.
							</p>
							<p style="margin: 0 0 10px 0; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.5; color: <?= e($layout['text_secondary']) ?>;">
								<?= e($addressLine) ?>
							</p>
							<p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.5;">
								<a href="<?= e($unsubscribeUrl) ?>" style="color: <?= e($layout['text_secondary']) ?>; text-decoration: underline;">Отписаться от рассылки</a>
							</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
