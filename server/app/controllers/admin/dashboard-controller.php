<?php

declare(strict_types=1);

function getAdminDashboardStats(): array
{
    $now = new DateTimeImmutable('now');
    $todayYmd = $now->format('Y-m-d');

    return [
        'todayLabel' => $now->format('d.m.Y'),
        'newOrdersTodayCount' => countNewOrdersForDate($todayYmd),
        'newQuestionsCount' => countNewQuestions(),
        'subscribersCount' => countSubscribers(),
    ];
}

function showAdminDashboard(): void
{
    renderAdminLayout('admin/dashboard', getAdminDashboardStats(), 'Сводка — Админка Альта-Кофе', 'dashboard');
}

function getAdminDashboardLiveData(): void
{
    session_write_close();
    sendJson(['success' => true, 'data' => getAdminDashboardStats()], 200);
}
