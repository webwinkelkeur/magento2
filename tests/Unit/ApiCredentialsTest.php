<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Valued\Magento2\Model\ApiCredentials;

require_once __DIR__ . '/../../common/Model/ApiCredentials.php';

final class ApiCredentialsTest extends TestCase {
    private const KEY = '0123456789abcdef0123456789abcdef';

    #[DataProvider('validCredentials')]
    public function testAcceptsValidCredentials($id, string $key): void {
        self::assertTrue(ApiCredentials::valid($id, $key));
    }

    public static function validCredentials(): iterable {
        yield 'current key' => ['1', self::KEY];
        yield 'legacy dotted key' => [42, 'abcdef01234567.01234567'];
        yield 'URL-unreserved characters' => ['2147483647', 'Key_v2-~'];
        yield 'long key' => ['42', str_repeat('Z9_', 32)];
    }

    #[DataProvider('invalidWebshopIds')]
    public function testRejectsInvalidWebshopId($id): void {
        self::assertFalse(ApiCredentials::valid($id, self::KEY));
    }

    public static function invalidWebshopIds(): iterable {
        foreach ([null, '', [], '0', '-1', '+1', '1.2', '1e3', '2147483648', "1\n", '<b>1</b>'] as $id) {
            yield [$id];
        }
    }

    #[DataProvider('invalidApiKeys')]
    public function testRejectsInvalidApiKey($key): void {
        self::assertFalse(ApiCredentials::valid('1', $key));
    }

    public static function invalidApiKeys(): iterable {
        foreach ([null, '', [], '<b>key</b>', self::KEY . "\n", 'two words', 'key&other=1', 'key#fragment'] as $key) {
            yield [$key];
        }
    }
}
