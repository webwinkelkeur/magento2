<?php

use Magento\TestFramework\TestCase\AbstractBackendController;

final class ImportTest extends AbstractBackendController {
    protected function setUp(): void {
        parent::setUp();
        $this->resource = getenv('BRAND') . '_Magento2::config';
        $this->uri = 'backend/' . strtolower(getenv('BRAND')) . '/actions/import';
        $this->httpMethod = 'POST';
    }

    public function testAclHasAccess(): void {
        parent::testAclHasAccess();
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertSame([
            'success' => true,
            'messages' => [['success' => false, 'text' => 'Empty result']],
        ], json_decode($this->getResponse()->getBody(), true));
    }
}
