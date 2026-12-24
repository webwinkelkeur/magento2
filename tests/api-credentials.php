<?php

use Valued\Magento2\Model\ApiCredentials;

require __DIR__ . '/../common/Model/ApiCredentials.php';

$current = str_repeat('0123456789abcdef', 2);
$legacy = 'abcdef01234567.01234567';
foreach (['1', 42, '2147483647'] as $id) {
    foreach ([$current, $legacy, 'Key_v2-~', str_repeat('Z9_', 32)] as $key) {
        if (!ApiCredentials::valid($id, $key)) {
            throw new RuntimeException('Valid credentials rejected');
        }
    }
}
foreach ([null, '', [], '0', '-1', '+1', '1.2', '1e3', '2147483648', "1\n", '<b>1</b>'] as $id) {
    if (ApiCredentials::valid($id, $current)) {
        throw new RuntimeException('Invalid Webshop ID accepted');
    }
}
foreach ([null, '', [], '<b>key</b>', $current . "\n", 'two words', 'key&other=1', 'key#fragment'] as $key) {
    if (ApiCredentials::valid('1', $key)) {
        throw new RuntimeException('Invalid API key accepted');
    }
}
