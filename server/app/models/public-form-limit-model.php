<?php

declare(strict_types=1);

function consumePublicFormLimit(string $formType, string $ip, int $limit, int $windowSeconds): bool
{
    $pdo = getDatabaseConnection();
    $now = time();
    $cutoff = $now - $windowSeconds;
    $prune = $pdo->prepare('DELETE FROM public_form_limits WHERE window_started_at <= :cutoff');
    $prune->execute([':cutoff' => $cutoff]);

    // Один UPSERT проверяет и увеличивает счётчик даже при параллельных запросах.
    $statement = $pdo->prepare(
        'INSERT INTO public_form_limits (form_type, ip_hash, window_started_at, attempts)
        VALUES (:form_type, :ip_hash, :now, 1)
        ON CONFLICT (form_type, ip_hash) DO UPDATE SET
            attempts = CASE WHEN window_started_at <= :cutoff THEN 1 ELSE attempts + 1 END,
            window_started_at = CASE WHEN window_started_at <= :cutoff THEN :now ELSE window_started_at END
        WHERE window_started_at <= :cutoff OR attempts < :limit'
    );
    $statement->bindValue(':form_type', $formType);
    $statement->bindValue(':ip_hash', hash('sha256', $ip));
    $statement->bindValue(':now', $now, PDO::PARAM_INT);
    $statement->bindValue(':cutoff', $cutoff, PDO::PARAM_INT);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();

    return $statement->rowCount() === 1;
}
