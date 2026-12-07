<?php

namespace Didntread\NetSapiens\Data;

use Didntread\NetSapiens\Data\AnswerRules\AnswerRules;

class Deserialize
{
    /**
     * NetSapiens flags are "yes"/"no" strings. Fields missing from a response read as false
     * rather than failing the whole resource, newer API versions omit some of them.
     */
    public static function bool(mixed $value): bool
    {
        return $value === 'yes' || $value === true;
    }

    public static function answer_rules(array $value): AnswerRules
    {
        return AnswerRules::deserialize($value);
    }
}
