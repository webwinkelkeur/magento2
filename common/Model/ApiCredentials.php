<?php

namespace Valued\Magento2\Model;

final class ApiCredentials {
    public static function validWebshopId($value): bool {
        return (is_string($value) || is_int($value))
            && preg_match('/^[1-9][0-9]{0,9}$/D', (string) $value)
            && (int) $value <= 2147483647;
    }

    public static function validApiKey($value): bool {
        // The dashboard issued uniqid('', true) keys before switching to 32 hex characters.
        return is_string($value)
            && preg_match('/^(?:[0-9a-f]{32}|[0-9a-f]{13}[0-9]\.[0-9]{8})$/D', $value);
    }

    public static function valid($webshopId, $apiKey): bool {
        return self::validWebshopId($webshopId) && self::validApiKey($apiKey);
    }
}
