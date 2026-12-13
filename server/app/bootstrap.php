<?php

declare(strict_types=1);

define('APP_CONFIG', require dirname(__DIR__) . '/config/app.php');

date_default_timezone_set(APP_CONFIG['timezone']);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$logDirectory = dirname(APP_CONFIG['log_path']);
if (!is_dir($logDirectory)) {
    mkdir($logDirectory, 0775, true);
}
ini_set('error_log', APP_CONFIG['log_path']);

require_once __DIR__ . '/core/view.php';
require_once __DIR__ . '/helpers/html.php';
require_once __DIR__ . '/helpers/request.php';
require_once __DIR__ . '/helpers/response.php';

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $exception): void {
    error_log((string) $exception);
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo renderTemplate('pages/error', [
        'status' => 500,
        'title' => 'Не удалось открыть страницу',
        'message' => 'Попробуй обновить страницу позже.',
    ]);
});

require_once __DIR__ . '/core/database.php';
require_once __DIR__ . '/core/session.php';
require_once __DIR__ . '/helpers/csrf.php';
require_once __DIR__ . '/helpers/flash.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/core/router.php';
require_once __DIR__ . '/models/settings-model.php';
require_once __DIR__ . '/models/product-model.php';
require_once __DIR__ . '/models/faq-model.php';
require_once __DIR__ . '/models/review-model.php';
require_once __DIR__ . '/models/admin-model.php';
require_once __DIR__ . '/models/login-attempt-model.php';
require_once __DIR__ . '/models/public-form-limit-model.php';
require_once __DIR__ . '/models/order-model.php';
require_once __DIR__ . '/models/order-comment-model.php';
require_once __DIR__ . '/models/question-model.php';
require_once __DIR__ . '/models/subscriber-model.php';
require_once __DIR__ . '/models/content-block-model.php';
require_once __DIR__ . '/models/mail-settings-model.php';
require_once __DIR__ . '/models/mail-log-model.php';
require_once __DIR__ . '/models/mail-template-model.php';
require_once __DIR__ . '/models/campaign-model.php';
require_once __DIR__ . '/models/migration-model.php';
require_once __DIR__ . '/validators/login-validator.php';
require_once __DIR__ . '/validators/settings-validator.php';
require_once __DIR__ . '/validators/mail-settings-validator.php';
require_once __DIR__ . '/validators/mail-template-validator.php';
require_once __DIR__ . '/validators/product-validator.php';
require_once __DIR__ . '/validators/faq-validator.php';
require_once __DIR__ . '/validators/review-validator.php';
require_once __DIR__ . '/validators/order-validator.php';
require_once __DIR__ . '/validators/question-validator.php';
require_once __DIR__ . '/validators/subscriber-validator.php';
require_once __DIR__ . '/validators/content-block-validator.php';
require_once __DIR__ . '/services/image-service.php';
require_once __DIR__ . '/services/pickup-slot-service.php';
require_once __DIR__ . '/services/landing-data-service.php';
require_once __DIR__ . '/services/mail-secret-service.php';
require_once __DIR__ . '/services/mailer-service.php';
require_once __DIR__ . '/services/notification-service.php';
require_once __DIR__ . '/services/newsletter-service.php';
require_once __DIR__ . '/services/database-status-service.php';
require_once __DIR__ . '/services/database-backup-service.php';
require_once __DIR__ . '/controllers/landing-controller.php';
require_once __DIR__ . '/controllers/form-controller.php';
require_once __DIR__ . '/controllers/unsubscribe-controller.php';
require_once __DIR__ . '/controllers/admin/auth-controller.php';
require_once __DIR__ . '/controllers/admin/dashboard-controller.php';
require_once __DIR__ . '/controllers/admin/settings-controller.php';
require_once __DIR__ . '/controllers/admin/mail-controller.php';
require_once __DIR__ . '/controllers/admin/mail-template-controller.php';
require_once __DIR__ . '/controllers/admin/campaign-controller.php';
require_once __DIR__ . '/controllers/admin/product-controller.php';
require_once __DIR__ . '/controllers/admin/faq-controller.php';
require_once __DIR__ . '/controllers/admin/review-controller.php';
require_once __DIR__ . '/controllers/admin/order-controller.php';
require_once __DIR__ . '/controllers/admin/question-controller.php';
require_once __DIR__ . '/controllers/admin/subscriber-controller.php';
require_once __DIR__ . '/controllers/admin/content-editor-controller.php';
require_once __DIR__ . '/controllers/admin/database-controller.php';
require_once __DIR__ . '/core/app.php';
