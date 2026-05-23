<?php

namespace App\Helpers;

class ApiHelper
{
    public static function sanitizePerPage(?int $limit, int $default = 10, int $max = 100): int
    {
        if ($limit === null || $limit < 1) {
            return $default;
        }

        return min($limit, $max);
    }
}
