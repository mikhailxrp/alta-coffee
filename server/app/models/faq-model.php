<?php

declare(strict_types=1);

function getPublishedFaqItems(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            question,
            answer,
            sort_order
        FROM faq_items
        WHERE is_published = :is_published
        ORDER BY sort_order, id'
    );
    $statement->execute([':is_published' => 1]);

    return $statement->fetchAll();
}

function getAllFaqItems(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            question,
            answer,
            sort_order,
            is_published,
            created_at,
            updated_at
        FROM faq_items
        ORDER BY sort_order, id'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function findFaqItemById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            question,
            answer,
            sort_order,
            is_published,
            created_at,
            updated_at
        FROM faq_items
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $item = $statement->fetch();

    return is_array($item) ? $item : null;
}

function getNextFaqSortOrder(PDO $pdo): int
{
    $statement = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM faq_items');
    $statement->execute();

    return (int) $statement->fetchColumn();
}

function createFaqItem(array $data): int
{
    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $sortOrder = getNextFaqSortOrder($pdo);
        $statement = $pdo->prepare(
            'INSERT INTO faq_items (
                question,
                answer,
                sort_order,
                is_published,
                created_at,
                updated_at
            ) VALUES (
                :question,
                :answer,
                :sort_order,
                :is_published,
                :created_at,
                :updated_at
            )'
        );
        $statement->execute([
            ':question' => $data['question'],
            ':answer' => $data['answer'],
            ':sort_order' => $sortOrder,
            ':is_published' => $data['is_published'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $itemId = (int) $pdo->lastInsertId();
        $pdo->commit();

        return $itemId;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function updateFaqItem(int $id, array $data): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE faq_items
        SET
            question = :question,
            answer = :answer,
            is_published = :is_published,
            updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':question' => $data['question'],
        ':answer' => $data['answer'],
        ':is_published' => $data['is_published'],
        ':updated_at' => $now,
        ':id' => $id,
    ]);
}

function deleteFaqItemById(int $id): void
{
    $statement = getDatabaseConnection()->prepare('DELETE FROM faq_items WHERE id = :id');
    $statement->execute([':id' => $id]);
}

function toggleFaqItemPublished(int $id): ?int
{
    $item = findFaqItemById($id);
    if ($item === null) {
        return null;
    }

    $nextState = (int) $item['is_published'] === 1 ? 0 : 1;
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $statement = getDatabaseConnection()->prepare(
        'UPDATE faq_items
        SET is_published = :is_published, updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':is_published' => $nextState,
        ':updated_at' => $now,
        ':id' => $id,
    ]);

    return $nextState;
}

function moveFaqItem(int $id, string $direction, ?int $targetId = null): bool
{
    $allowedDirections = $targetId === null ? ['up', 'down'] : ['before', 'after'];
    if (!in_array($direction, $allowedDirections, true) || ($targetId !== null && $targetId < 1)) {
        return false;
    }

    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $listStatement = $pdo->prepare('SELECT id FROM faq_items ORDER BY sort_order, id');
        $listStatement->execute();
        $orderedIds = array_map('intval', $listStatement->fetchAll(PDO::FETCH_COLUMN));

        $currentIndex = array_search($id, $orderedIds, true);
        if ($currentIndex === false) {
            $pdo->commit();
            return false;
        }

        if ($targetId !== null) {
            if ($targetId === $id || !in_array($targetId, $orderedIds, true)) {
                $pdo->commit();
                return false;
            }

            array_splice($orderedIds, $currentIndex, 1);
            $targetIndex = array_search($targetId, $orderedIds, true);
            array_splice($orderedIds, $targetIndex + ($direction === 'after' ? 1 : 0), 0, [$id]);
        } else {
            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (!isset($orderedIds[$targetIndex])) {
                $pdo->commit();
                return false;
            }

            [$orderedIds[$currentIndex], $orderedIds[$targetIndex]] = [
                $orderedIds[$targetIndex],
                $orderedIds[$currentIndex],
            ];
        }

        $updateStatement = $pdo->prepare(
            'UPDATE faq_items
            SET sort_order = :sort_order, updated_at = :updated_at
            WHERE id = :id'
        );
        foreach ($orderedIds as $index => $itemId) {
            $updateStatement->execute([
                ':sort_order' => $index + 1,
                ':updated_at' => $now,
                ':id' => $itemId,
            ]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
