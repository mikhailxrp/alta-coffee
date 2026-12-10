<?php

declare(strict_types=1);

function getCampaignStatusLabels(): array
{
    return [
        'draft' => 'Черновик',
        'sending' => 'Отправляется',
        'sent' => 'Отправлена',
    ];
}

function getAllCampaigns(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            template_id,
            name,
            style,
            subject,
            status,
            recipients_total,
            sent_count,
            failed_count,
            created_at,
            updated_at,
            started_at,
            finished_at
        FROM campaigns
        ORDER BY id DESC'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function findCampaignById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            template_id,
            name,
            style,
            subject,
            preheader,
            badge,
            heading,
            body,
            button_text,
            button_url,
            status,
            recipients_total,
            sent_count,
            failed_count,
            batch_locked_until,
            created_at,
            updated_at,
            started_at,
            finished_at
        FROM campaigns
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $campaign = $statement->fetch();

    return is_array($campaign) ? $campaign : null;
}

function createCampaignFromTemplate(array $template): int
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $pdo = getDatabaseConnection();
    $statement = $pdo->prepare(
        'INSERT INTO campaigns (
            template_id,
            name,
            style,
            subject,
            preheader,
            badge,
            heading,
            body,
            button_text,
            button_url,
            status,
            recipients_total,
            sent_count,
            failed_count,
            created_at,
            updated_at
        ) VALUES (
            :template_id,
            :name,
            :style,
            :subject,
            :preheader,
            :badge,
            :heading,
            :body,
            :button_text,
            :button_url,
            :status,
            0,
            0,
            0,
            :created_at,
            :updated_at
        )'
    );
    $statement->execute([
        ':template_id' => (int) $template['id'],
        ':name' => (string) $template['name'],
        ':style' => (string) $template['style'],
        ':subject' => (string) $template['subject'],
        ':preheader' => (string) $template['preheader'],
        ':badge' => (string) $template['badge'],
        ':heading' => (string) $template['heading'],
        ':body' => (string) $template['body'],
        ':button_text' => (string) $template['button_text'],
        ':button_url' => (string) $template['button_url'],
        ':status' => 'draft',
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    return (int) $pdo->lastInsertId();
}

function updateCampaignDraft(int $id, array $data): bool
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE campaigns
        SET
            name = :name,
            style = :style,
            subject = :subject,
            preheader = :preheader,
            badge = :badge,
            heading = :heading,
            body = :body,
            button_text = :button_text,
            button_url = :button_url,
            updated_at = :updated_at
        WHERE id = :id AND status = :status'
    );
    $statement->execute([
        ':name' => $data['name'],
        ':style' => $data['style'],
        ':subject' => $data['subject'],
        ':preheader' => $data['preheader'],
        ':badge' => $data['badge'],
        ':heading' => $data['heading'],
        ':body' => $data['body'],
        ':button_text' => $data['button_text'],
        ':button_url' => $data['button_url'],
        ':updated_at' => $now,
        ':id' => $id,
        ':status' => 'draft',
    ]);

    return $statement->rowCount() > 0;
}

function deleteCampaignDraftById(int $id): bool
{
    $statement = getDatabaseConnection()->prepare(
        'DELETE FROM campaigns WHERE id = :id AND status = :status'
    );
    $statement->execute([
        ':id' => $id,
        ':status' => 'draft',
    ]);

    return $statement->rowCount() > 0;
}

function startCampaignTransaction(int $id): int
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $pdo = getDatabaseConnection();
    $pdo->beginTransaction();

    try {
        $check = $pdo->prepare('SELECT status FROM campaigns WHERE id = :id LIMIT 1');
        $check->execute([':id' => $id]);
        $status = $check->fetchColumn();
        if ($status !== 'draft') {
            $pdo->rollBack();
            return -1;
        }

        $insertRecipients = $pdo->prepare(
            "INSERT OR IGNORE INTO campaign_recipients (campaign_id, subscriber_id, email, status, error, sent_at)
            SELECT :campaign_id, id, email, 'pending', '', NULL
            FROM subscribers
            WHERE unsubscribed_at IS NULL
            ORDER BY id ASC"
        );
        $insertRecipients->execute([':campaign_id' => $id]);

        $countStatement = $pdo->prepare(
            'SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id = :campaign_id'
        );
        $countStatement->execute([':campaign_id' => $id]);
        $total = (int) $countStatement->fetchColumn();

        if ($total === 0) {
            $pdo->rollBack();
            return 0;
        }

        $updateCampaign = $pdo->prepare(
            "UPDATE campaigns
            SET
                status = 'sending',
                recipients_total = :total,
                sent_count = 0,
                failed_count = 0,
                batch_locked_until = NULL,
                started_at = :started_at,
                updated_at = :updated_at
            WHERE id = :id AND status = 'draft'"
        );
        $updateCampaign->execute([
            ':total' => $total,
            ':started_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
        ]);

        $pdo->commit();

        return $total;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function acquireCampaignBatchLock(int $id, int $ttlSeconds = 120): bool
{
    $nowDt = new DateTimeImmutable('now');
    $now = $nowDt->format('Y-m-d H:i:s');
    $lockUntil = $nowDt->modify('+' . $ttlSeconds . ' seconds')->format('Y-m-d H:i:s');

    $statement = getDatabaseConnection()->prepare(
        "UPDATE campaigns
        SET batch_locked_until = :lock_until
        WHERE id = :id
          AND status = 'sending'
          AND (batch_locked_until IS NULL OR batch_locked_until < :now)"
    );
    $statement->execute([
        ':lock_until' => $lockUntil,
        ':id' => $id,
        ':now' => $now,
    ]);

    return $statement->rowCount() === 1;
}

function releaseCampaignBatchLock(int $id): void
{
    $statement = getDatabaseConnection()->prepare(
        'UPDATE campaigns SET batch_locked_until = NULL WHERE id = :id'
    );
    $statement->execute([':id' => $id]);
}

function getPendingCampaignRecipients(int $campaignId, int $limit): array
{
    $statement = getDatabaseConnection()->prepare(
        "SELECT
            cr.id,
            cr.campaign_id,
            cr.subscriber_id,
            cr.email,
            s.unsubscribe_token,
            s.unsubscribed_at
        FROM campaign_recipients cr
        LEFT JOIN subscribers s ON s.id = cr.subscriber_id
        WHERE cr.campaign_id = :campaign_id AND cr.status = 'pending'
        ORDER BY cr.id ASC
        LIMIT :limit"
    );
    $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
    $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function markCampaignRecipientStatus(int $recipientId, string $status, string $error = '', ?string $sentAt = null): void
{
    $statement = getDatabaseConnection()->prepare(
        'UPDATE campaign_recipients
        SET status = :status, error = :error, sent_at = :sent_at
        WHERE id = :id'
    );
    $statement->execute([
        ':status' => $status,
        ':error' => $error,
        ':sent_at' => $sentAt,
        ':id' => $recipientId,
    ]);
}

function getCampaignProgressStats(int $campaignId): array
{
    $statement = getDatabaseConnection()->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
            SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) AS skipped,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending
        FROM campaign_recipients
        WHERE campaign_id = :campaign_id"
    );
    $statement->execute([':campaign_id' => $campaignId]);
    $row = $statement->fetch();

    $campaign = findCampaignById($campaignId);
    $status = is_array($campaign) ? (string) $campaign['status'] : 'draft';

    return [
        'sent' => (int) ($row['sent'] ?? 0),
        'failed' => (int) ($row['failed'] ?? 0),
        'skipped' => (int) ($row['skipped'] ?? 0),
        'pending' => (int) ($row['pending'] ?? 0),
        'total' => (int) ($row['total'] ?? 0),
        'status' => $status,
    ];
}

function refreshCampaignStats(int $campaignId): array
{
    $stats = getCampaignProgressStats($campaignId);
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    if ($stats['pending'] === 0 && $stats['status'] === 'sending') {
        $statement = getDatabaseConnection()->prepare(
            "UPDATE campaigns
            SET
                sent_count = :sent_count,
                failed_count = :failed_count,
                status = 'sent',
                finished_at = :finished_at,
                updated_at = :updated_at
            WHERE id = :id"
        );
        $statement->execute([
            ':sent_count' => $stats['sent'],
            ':failed_count' => $stats['failed'],
            ':finished_at' => $now,
            ':updated_at' => $now,
            ':id' => $campaignId,
        ]);
        $stats['status'] = 'sent';
    } else {
        $statement = getDatabaseConnection()->prepare(
            'UPDATE campaigns
            SET
                sent_count = :sent_count,
                failed_count = :failed_count,
                updated_at = :updated_at
            WHERE id = :id'
        );
        $statement->execute([
            ':sent_count' => $stats['sent'],
            ':failed_count' => $stats['failed'],
            ':updated_at' => $now,
            ':id' => $campaignId,
        ]);
    }

    return $stats;
}

function getFailedCampaignRecipients(int $campaignId): array
{
    $statement = getDatabaseConnection()->prepare(
        "SELECT email, error
        FROM campaign_recipients
        WHERE campaign_id = :campaign_id AND status = 'failed'
        ORDER BY id ASC"
    );
    $statement->execute([':campaign_id' => $campaignId]);

    return $statement->fetchAll();
}
