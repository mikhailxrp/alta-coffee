<?php

declare(strict_types=1);

function validatePickupSlot(
    string $category,
    string $pickupDate,
    string $pickupTime,
    array $settings,
    ?DateTimeImmutable $now = null
): array {
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $current = $now ?? new DateTimeImmutable('now', $timezone);
    $pickupConfig = APP_CONFIG['pickup'];
    $stepMinutes = (int) $pickupConfig['step_minutes'];
    $maxDaysAhead = (int) $pickupConfig['max_days_ahead'];
    $prepMinutes = (int) ($pickupConfig['prep_minutes'][$category] ?? 30);

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $pickupDate, $timezone);
    if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $pickupDate) {
        return ['error' => 'Выбери корректную дату получения.', 'pickup_at' => null];
    }

    $slotMinutes = parsePickupTimeToMinutes($pickupTime, $stepMinutes);
    if ($slotMinutes === null) {
        return ['error' => 'Выбери время получения с шагом 15 минут.', 'pickup_at' => null];
    }

    $opensAt = (string) $settings['opens_at'];
    $closesAt = (string) $settings['closes_at'];
    $openMinutes = parsePickupTimeToMinutes($opensAt, $stepMinutes);
    $closeMinutes = parsePickupTimeToMinutes($closesAt, $stepMinutes);
    if ($openMinutes === null || $closeMinutes === null || $closeMinutes - $stepMinutes < $openMinutes) {
        return ['error' => 'Не удалось проверить часы работы кофейни.', 'pickup_at' => null];
    }

    $lastSlotMinutes = $closeMinutes - $stepMinutes;
    $todayYmd = $current->format('Y-m-d');
    $maxDateYmd = $current->modify('+' . $maxDaysAhead . ' days')->format('Y-m-d');

    if ($pickupDate < $todayYmd) {
        return ['error' => 'Выбранная дата уже прошла. Выбери актуальный день.', 'pickup_at' => null];
    }

    if ($category === 'drinks' && $pickupDate !== $todayYmd) {
        return ['error' => 'Напиток готовим к приходу — его можно отложить только на сегодня.', 'pickup_at' => null];
    }

    if ($category !== 'drinks' && $pickupDate > $maxDateYmd) {
        return ['error' => 'Можно выбрать дату не дальше чем на 7 дней вперёд.', 'pickup_at' => null];
    }

    if ($slotMinutes < $openMinutes || $slotMinutes > $lastSlotMinutes) {
        $lastSlotLabel = formatMinutesToTime($lastSlotMinutes);
        return [
            'error' => "Кофейня работает с {$opensAt} до {$closesAt}. Выбери время до {$lastSlotLabel}.",
            'pickup_at' => null,
        ];
    }

    if ($pickupDate === $todayYmd) {
        $currentMinutes = ((int) $current->format('H')) * 60 + (int) $current->format('i');
        $targetMinutes = $currentMinutes + $prepMinutes;
        $roundedMinutes = (int) (ceil($targetMinutes / $stepMinutes) * $stepMinutes);
        $earliestToday = max($openMinutes, $roundedMinutes);

        if ($earliestToday > $lastSlotMinutes) {
            $closedMessage = $category === 'drinks'
                ? "Сегодня уже не успеем: работаем до {$closesAt}. Загляни завтра с {$opensAt}."
                : "Сегодня уже не успеем собрать заказ — выбери завтра или другой день с {$opensAt}.";

            return ['error' => $closedMessage, 'pickup_at' => null];
        }

        if ($slotMinutes < $earliestToday) {
            $earliestLabel = formatMinutesToTime($earliestToday);
            return [
                'error' => "Выбранное время уже прошло. Ближайшее доступное — {$earliestLabel}.",
                'pickup_at' => null,
            ];
        }
    }

    $pickupDateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $pickupDate . ' ' . $pickupTime, $timezone);
    if ($pickupDateTime === false) {
        return ['error' => 'Не удалось разобрать дату и время получения.', 'pickup_at' => null];
    }

    return [
        'error' => null,
        'pickup_at' => $pickupDateTime->format('c'),
    ];
}

function formatPickupSuccessDateLabel(string $pickupDate, ?DateTimeImmutable $now = null): string
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $current = $now ?? new DateTimeImmutable('now', $timezone);

    if ($pickupDate === $current->format('Y-m-d')) {
        return 'сегодня';
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $pickupDate, $timezone);
    if ($date === false) {
        return $pickupDate;
    }

    if (class_exists('IntlDateFormatter')) {
        $formatter = new IntlDateFormatter(
            'ru_RU',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            APP_CONFIG['timezone'],
            IntlDateFormatter::GREGORIAN,
            'd MMMM'
        );
        $formatted = $formatter->format($date);
        if (is_string($formatted) && $formatted !== '') {
            return $formatted;
        }
    }

    $months = [
        1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
        5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
        9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
    ];
    $month = $months[(int) $date->format('n')] ?? $date->format('m');

    return (int) $date->format('j') . ' ' . $month;
}

function parsePickupTimeToMinutes(string $time, int $stepMinutes): ?int
{
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $matches) !== 1) {
        return null;
    }

    $hours = (int) $matches[1];
    $minutes = (int) $matches[2];
    if ($minutes % $stepMinutes !== 0) {
        return null;
    }

    return $hours * 60 + $minutes;
}

function formatMinutesToTime(int $totalMinutes): string
{
    $hours = intdiv($totalMinutes, 60);
    $minutes = $totalMinutes % 60;

    return sprintf('%02d:%02d', $hours, $minutes);
}
