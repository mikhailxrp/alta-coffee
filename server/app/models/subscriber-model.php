<?php

declare(strict_types=1);

function countSubscribers(): int
{
    $statement = getDatabaseConnection()->prepare('SELECT COUNT(*) FROM subscribers');
    $statement->execute();

    return (int) $statement->fetchColumn();
}
