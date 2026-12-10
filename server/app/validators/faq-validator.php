<?php

declare(strict_types=1);

function validateFaqData(array $input): array
{
    $rawAnswer = is_string($input['answer'] ?? null)
        ? trim(str_replace(["\r\n", "\r"], "\n", $input['answer']))
        : '';

    $values = [
        'question' => is_string($input['question'] ?? null) ? trim($input['question']) : '',
        'answer' => $rawAnswer,
        'is_published' => isset($input['is_published']) && (string) $input['is_published'] === '1' ? '1' : '0',
    ];

    $errors = [];

    $questionLength = mb_strlen($values['question'], 'UTF-8');
    if ($questionLength < 1 || $questionLength > 200) {
        $errors['question'] = 'Вопрос: от 1 до 200 символов.';
    }

    $answerLength = mb_strlen($values['answer'], 'UTF-8');
    if ($answerLength < 1 || $answerLength > 1500) {
        $errors['answer'] = 'Ответ: от 1 до 1500 символов.';
    }

    return [
        'values' => $values,
        'data' => [
            'question' => $values['question'],
            'answer' => $values['answer'],
            'is_published' => $values['is_published'] === '1' ? 1 : 0,
        ],
        'errors' => $errors,
    ];
}
