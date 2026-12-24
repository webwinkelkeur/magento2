<?php

$config = require __DIR__ . '/install-config-mysql.php.dist';
unset($config['amqp-host'], $config['amqp-port'], $config['amqp-user'], $config['amqp-password']);
return array_replace($config, [
    'db-host' => '127.0.0.1:' . getenv('DB_PORT'),
    'db-name' => 'integration',
    'db-password' => 'fixture',
    'opensearch-host' => '127.0.0.1',
    'opensearch-port' => getenv('SEARCH_PORT'),
]);
