<?php

function required(array $data, string $key, int $max = 500): string
{
    $value = trim((string)($data[$key] ?? ''));

    if ($value === '' || mb_strlen($value) > $max) {
        fail('Invalid ' . $key);
    }

    return $value;
}
