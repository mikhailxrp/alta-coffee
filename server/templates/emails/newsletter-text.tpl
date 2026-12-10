<?= $heading ?>

<?= $body ?>
<?php if ($buttonText !== '' && $buttonFullUrl !== ''): ?>

<?= $buttonText ?>: <?= $buttonFullUrl ?>
<?php endif; ?>

---
Ты получил(а) это письмо, потому что подписался(-ась) на скидку на сайте Альта-Кофе.
<?= $addressLine ?>

Отписаться от рассылки: <?= $unsubscribeUrl ?>
