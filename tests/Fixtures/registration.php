<?php

namespace Valued\Magento2\Model;

// Only installed into the disposable app/code tree. PHP resolves Api's
// unqualified cURL call here; keep the real HTTP client and response handling.
function curl_setopt_array($curl, array $options): bool {
    $url = parse_url($options[CURLOPT_URL]);
    $options[CURLOPT_URL] = 'http://127.0.0.1:' . getenv('API_PORT') . $url['path'] . '?' . ($url['query'] ?? '');
    $options[CURLOPT_FOLLOWLOCATION] = false;
    $options[CURLOPT_PROXY] = '';
    return \curl_setopt_array($curl, $options);
}
