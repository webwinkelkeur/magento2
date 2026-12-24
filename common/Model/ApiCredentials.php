<?php

namespace Valued\Magento2\Model;

final class ApiCredentials {
    public static function validWebshopId($value): bool {
        return (is_string($value) || is_int($value))
            && preg_match('/^[1-9][0-9]{0,9}$/D', (string) $value)
            && (int) $value <= 2147483647;
    }

    public static function validApiKey($value): bool {
        // Allow URL-unreserved characters without tying keys to a specific generator.
        return is_string($value) && preg_match('/^[A-Za-z0-9._~-]+$/D', $value);
    }

    public static function valid($webshopId, $apiKey): bool {
        return self::validWebshopId($webshopId) && self::validApiKey($apiKey);
    }
}
