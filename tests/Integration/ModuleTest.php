<?php

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Config\Model\Config;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\Review\Model\Review;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Valued\Magento2\Block\Widget\Summary;
use Valued\Magento2\Helper\Reviews;
use Valued\Magento2\Model\Api;
use Valued\Magento2\Model\ProductReview;
use Valued\Magento2\Observer\OrderSave;
use Valued\Magento2\Setup\ExtensionBase;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea frontend
 */
final class ModuleTest extends TestCase {
    private $om;
    // Magento 2.4.7 clears properties with null after running the suite.
    private ?Reviews $reviews = null;
    private ?string $section = null;

    protected function setUp(): void {
        $this->om = Bootstrap::getObjectManager();
        $this->reviews = $this->om->get(Reviews::class);
        $this->section = strtolower(getenv('BRAND')) . '_magento2';
        self::assertSame(getenv('BRAND') . '_Magento2', $this->om->get(ExtensionBase::class)->getModuleCode());
        $this->mode('success');
    }

    private function mode(string $mode): void {
        file_put_contents(getenv('FIXTURES') . '/mode', $mode);
    }

    private function configure(array $values = [], array $scope = []): void {
        if (!$scope) {
            $values += ['general/enabled' => '1', 'reviews/enabled' => '1',
                'api/webshop_id' => '42', 'api/api_key' => 'fixture.key'];
        }
        $groups = [];
        foreach ($values as $path => $value) {
            [$group, $field] = explode('/', $path);
            $groups[$group]['fields'][$field] = ['value' => $value];
        }
        $this->om->create(Config::class)->setData($scope + [
            'section' => $this->section, 'groups' => $groups,
        ])->save();
        $this->om->get(ReinitableConfigInterface::class)->reinit();
    }

    /** @magentoAppArea adminhtml */
    public function testInvalidId(): void {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Enter a valid positive Webshop ID');
        $this->configure(['api/webshop_id' => '0']);
    }

    /** @magentoAppArea adminhtml */
    public function testInvalidKey(): void {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Enter the API key');
        $this->configure(['api/api_key' => 'invalid key']);
    }

    /** @magentoAppArea adminhtml */
    public function testCredentialValidationAndClearing(): void {
        $this->configure();
        self::assertSame('fixture.key', $this->reviews->getConnectorData(1)['api_key']);
        $this->configure(['api/webshop_id' => '', 'api/api_key' => '']);
        self::assertSame([], $this->reviews->getConnectorData(1));
    }

    /** @magentoDataFixture Magento/Store/_files/store.php */
    public function testScopedImportAndWidget(): void {
        $this->configure();
        $this->configure(['api/webshop_id' => '43'], ['website' => 'base']);
        $stores = $this->om->get(StoreManagerInterface::class);
        $second = $stores->getStore('test')->getId();
        self::assertSame('43', $this->reviews->getConnectorData($second)['webshop_id']);
        self::assertCount(1, $this->reviews->getUniqueConnectorData());
        $this->configure(['api/webshop_id' => '42'], ['website' => 'base', 'store' => $second]);
        $results = $this->om->get(Api::class)->getReviews('cron');
        self::assertCount(2, $results);
        $this->om->get(ReinitableConfigInterface::class)->reinit();
        self::assertSame('Shop 42', $this->reviews->getSummaryData($second)['name']);
        self::assertSame('Shop 43', $this->reviews->getSummaryData(1)['name']);
        self::assertStringContainsString('(cron)', $this->reviews->getLastImported());
        $widget = $this->om->get(LayoutInterface::class)->createBlock(Summary::class);
        $html = $widget->setTemplate(getenv('BRAND') . '_Magento2::widget/small.phtml')->toHtml();
        self::assertStringContainsString('9.2', $html);
        self::assertStringContainsString('127 reviews', $html);
    }

    public function testFailuresHideTransportDetails(): void {
        $this->configure();
        foreach (['failure', 'timeout'] as $mode) {
            $this->mode($mode);
            $result = $this->om->get(Api::class)->getReviews('manual');
            self::assertSame(['status' => 'error', 'msg' => 'Import failed'], $result[42]);
        }
    }

    public function testInvitationErrorIsLoggedWithoutInterruptingOrderSave(): void {
        $order = $this->om->create(Order::class);
        $error = new Error('Failed to retrieve product image');
        $api = $this->createMock(Api::class);
        $api->expects(self::once())->method('sendInvitation')->with(self::identicalTo($order))
            ->willThrowException($error);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('critical')->with(self::identicalTo($error));

        $event = new Event(['order' => $order]);
        (new OrderSave($api, $logger))->execute(new Observer(['event' => $event]));
    }

    /** @magentoDataFixture Magento/Sales/_files/order.php */
    public function testInvitationOnOrderSave(): void {
        $file = getenv('FIXTURES') . '/posts';
        file_put_contents($file, '');
        $this->configure(['invitation/enabled' => '1', 'invitation/status' => 'complete',
            'invitation/consent_flow' => '1', 'invitation/resend_double' => '0']);
        $order = $this->om->create(Order::class)->loadByIncrementId('100000001');
        $this->mode('consent');
        $order->setCustomerNote('processing')->save();
        self::assertSame('', file_get_contents($file));
        $this->mode('denied');
        $order->setStatus('complete')->setState('complete')->save();
        self::assertSame('', file_get_contents($file));
        $this->mode('consent');
        $order->setCustomerNote('finished')->save();
        $posts = file($file);
        self::assertCount(1, $posts);
        $post = json_decode($posts[0], true);
        self::assertSame('100000001', $post['order']);
        self::assertSame('customer@example.com', $post['email']);
        // Duplicate suppression is delegated to the dashboard.
        self::assertSame('1', $post['noremail']);
    }

    /** @magentoDataFixture Magento/Catalog/_files/product_simple.php */
    public function testProductReviewSync(): void {
        $this->configure(['invitation/enabled' => '1', 'invitation/product_reviews' => '1',
            'invitation/rating_options' => '1']);
        $sync = $this->om->get(ProductReview::class);
        $request = ['webshop_id' => 42, 'api_key' => 'fixture.key', 'product_review' => [
            'product_id' => $this->om->get(ProductRepositoryInterface::class)->get('simple')->getId(),
            'id' => null, 'deleted' => false, 'title' => 'Test', 'review' => 'Great', 'rating' => 5,
            'created' => '2025-01-01 10:00:00', 'reviewer' => ['email' => 'test@example.test', 'name' => 'Tester'],
        ]];
        try {
            $sync->sync(['api_key' => 'wrong'] + $request, 1);
            self::fail('Accepted incorrect sync credentials');
        } catch (\Valued\Magento2\Exceptions\UnauthorizedException $e) {
            self::assertSame('Incorrect credentials', $e->getMessage());
        }
        $id = $sync->sync($request, 1);
        self::assertGreaterThan(0, $id);
        $request['product_review']['id'] = $id;
        $request['product_review']['review'] = 'Updated';
        // A subsequent webhook runs in a new request with a fresh vote collection.
        $sync = $this->om->create(ProductReview::class, [
            'ratingVoteCollection' => $this->om->create(\Magento\Review\Model\ResourceModel\Rating\Option\Vote\Collection::class),
        ]);
        self::assertSame($id, $sync->sync($request, 1));
        self::assertSame('Updated', $this->om->create(Review::class)->load($id)->getDetail());
        $request['product_review']['deleted'] = true;
        $sync->sync($request, 1);
        self::assertNull($this->om->create(Review::class)->load($id)->getId());
    }
}
