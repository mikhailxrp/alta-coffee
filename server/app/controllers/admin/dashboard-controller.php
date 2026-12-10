<?php

declare(strict_types=1);

function showAdminDashboard(): void
{
    $todayYmd = (new DateTimeImmutable('now'))->format('Y-m-d');

    renderAdminLayout('admin/dashboard', [
        'todayLabel' => (new DateTimeImmutable('now'))->format('d.m.Y'),
        'newOrdersTodayCount' => countNewOrdersForDate($todayYmd),
        'newQuestionsCount' => countNewQuestions(),
        'subscribersCount' => countSubscribers(),
    ], 'Сводка — Админка Альта-Кофе', 'dashboard');
}
