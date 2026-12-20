<?php

/** Convert text returned by PostgreSQL into the types used by the application. */
final class DBValue
{
    public static function integer(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw new UnexpectedValueException('Expected an integer column.');
        }
        return (int)$value;
    }

    public static function number(mixed $value): int|float
    {
        if (!is_numeric($value)) {
            throw new UnexpectedValueException('Expected a numeric column.');
        }
        return $value + 0;
    }

    public static function text(mixed $value): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException('Expected a text column.');
        }
        return $value;
    }
}
