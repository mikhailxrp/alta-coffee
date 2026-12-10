<?php

declare(strict_types=1);

/**
 * Возвращает сохранённые переопределения статических текстов лендинга.
 *
 * @return array<string, string>
 */
function getContentBlockOverrides(): array
{
    $pdo = getDatabaseConnection();
    $statement = $pdo->query('SELECT content_key, value FROM content_blocks');
    $rows = $statement->fetchAll();

    $overrides = [];
    foreach ($rows as $row) {
        $overrides[(string) $row['content_key']] = (string) $row['value'];
    }

    return $overrides;
}

/**
 * Сохраняет и удаляет переопределения статических текстов лендинга в одной транзакции.
 *
 * @param array<string, string> $values
 * @param array<int, string> $keysToDelete
 */
function saveContentBlockOverrides(array $values, array $keysToDelete): void
{
    if ($values === [] && $keysToDelete === []) {
        return;
    }

    $pdo = getDatabaseConnection();
    $now = date('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        if ($values !== []) {
            $upsertStatement = $pdo->prepare(
                'INSERT INTO content_blocks (content_key, value, updated_at)
                 VALUES (:content_key, :value, :updated_at)
                 ON CONFLICT(content_key) DO UPDATE SET
                     value = excluded.value,
                     updated_at = excluded.updated_at'
            );

            foreach ($values as $key => $value) {
                $upsertStatement->execute([
                    ':content_key' => $key,
                    ':value' => $value,
                    ':updated_at' => $now,
                ]);
            }
        }

        if ($keysToDelete !== []) {
            $deleteStatement = $pdo->prepare(
                'DELETE FROM content_blocks WHERE content_key = :content_key'
            );

            foreach ($keysToDelete as $key) {
                $deleteStatement->execute([
                    ':content_key' => $key,
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
