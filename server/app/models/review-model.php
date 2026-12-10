<?php

declare(strict_types=1);

function getPublishedReviews(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            author_name,
            text,
            rating,
            photo_path,
            photo_alt,
            photo_width,
            photo_height,
            sort_order
        FROM reviews
        WHERE is_published = :is_published
        ORDER BY sort_order, id'
    );
    $statement->execute([':is_published' => 1]);

    return $statement->fetchAll();
}

function getAllReviews(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            author_name,
            text,
            rating,
            photo_path,
            photo_alt,
            photo_width,
            photo_height,
            sort_order,
            is_published,
            created_at,
            updated_at
        FROM reviews
        ORDER BY sort_order, id'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function findReviewById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            author_name,
            text,
            rating,
            photo_path,
            photo_alt,
            photo_width,
            photo_height,
            sort_order,
            is_published,
            created_at,
            updated_at
        FROM reviews
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $review = $statement->fetch();

    return is_array($review) ? $review : null;
}

function getNextReviewSortOrder(PDO $pdo): int
{
    $statement = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM reviews');
    $statement->execute();

    return (int) $statement->fetchColumn();
}

function createReview(array $data): int
{
    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $sortOrder = getNextReviewSortOrder($pdo);
        $statement = $pdo->prepare(
            'INSERT INTO reviews (
                author_name,
                text,
                rating,
                photo_path,
                photo_alt,
                photo_width,
                photo_height,
                sort_order,
                is_published,
                created_at,
                updated_at
            ) VALUES (
                :author_name,
                :text,
                :rating,
                :photo_path,
                :photo_alt,
                :photo_width,
                :photo_height,
                :sort_order,
                :is_published,
                :created_at,
                :updated_at
            )'
        );
        $statement->execute([
            ':author_name' => $data['author_name'],
            ':text' => $data['text'],
            ':rating' => $data['rating'],
            ':photo_path' => $data['photo_path'],
            ':photo_alt' => $data['photo_alt'],
            ':photo_width' => $data['photo_width'],
            ':photo_height' => $data['photo_height'],
            ':sort_order' => $sortOrder,
            ':is_published' => $data['is_published'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $reviewId = (int) $pdo->lastInsertId();
        $pdo->commit();

        return $reviewId;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function updateReview(int $id, array $data): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE reviews
        SET
            author_name = :author_name,
            text = :text,
            rating = :rating,
            photo_path = :photo_path,
            photo_alt = :photo_alt,
            photo_width = :photo_width,
            photo_height = :photo_height,
            is_published = :is_published,
            updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':author_name' => $data['author_name'],
        ':text' => $data['text'],
        ':rating' => $data['rating'],
        ':photo_path' => $data['photo_path'],
        ':photo_alt' => $data['photo_alt'],
        ':photo_width' => $data['photo_width'],
        ':photo_height' => $data['photo_height'],
        ':is_published' => $data['is_published'],
        ':updated_at' => $now,
        ':id' => $id,
    ]);
}

function deleteReviewById(int $id): void
{
    $statement = getDatabaseConnection()->prepare('DELETE FROM reviews WHERE id = :id');
    $statement->execute([':id' => $id]);
}

function toggleReviewPublished(int $id): ?int
{
    $review = findReviewById($id);
    if ($review === null) {
        return null;
    }

    $nextState = (int) $review['is_published'] === 1 ? 0 : 1;
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $statement = getDatabaseConnection()->prepare(
        'UPDATE reviews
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

function moveReview(int $id, string $direction, ?int $targetId = null): bool
{
    $allowedDirections = $targetId === null ? ['up', 'down'] : ['before', 'after'];
    if (!in_array($direction, $allowedDirections, true) || ($targetId !== null && $targetId < 1)) {
        return false;
    }

    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $listStatement = $pdo->prepare('SELECT id FROM reviews ORDER BY sort_order, id');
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
            'UPDATE reviews
            SET sort_order = :sort_order, updated_at = :updated_at
            WHERE id = :id'
        );
        foreach ($orderedIds as $index => $reviewId) {
            $updateStatement->execute([
                ':sort_order' => $index + 1,
                ':updated_at' => $now,
                ':id' => $reviewId,
            ]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
