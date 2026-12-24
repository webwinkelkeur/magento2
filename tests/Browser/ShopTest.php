<?php

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy as By;
use PHPUnit\Framework\TestCase;

final class ShopTest extends TestCase {
    private ?RemoteWebDriver $driver = null;

    protected function setUp(): void {
        $options = new ChromeOptions();
        $options->addArguments([
            '--headless=new', '--no-sandbox', '--disable-dev-shm-usage', '--window-size=1440,1200',
            '--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
        ]);
        $caps = DesiredCapabilities::chrome();
        $caps->setCapability(ChromeOptions::CAPABILITY, $options);
        $this->driver = RemoteWebDriver::create('http://127.0.0.1:' . getenv('DRIVER_PORT'), $caps, 10000, 120000);
    }

    protected function tearDown(): void {
        if (isset($this->driver)) {
            $this->driver->takeScreenshot(getenv('FIXTURES') . '/' . $this->driver->getSessionID() . '.png');
            $this->driver->quit();
        }
    }

    public function testStorefrontSidebar(): void {
        $this->driver->get(getenv('SHOP_URL'));
        self::assertCount(1, $this->driver->findElements(By::cssSelector('script[src*="/sidebar.js?id=42&"]')));
    }

    public function testImportAndReload(): void {
        $browser = $this->driver;
        $browser->get(getenv('SHOP_URL') . '/backend/');
        $browser->findElement(By::id('username'))->sendKeys('fixture');
        $browser->findElement(By::id('login'))->sendKeys('LocalFixture123');
        $browser->findElement(By::cssSelector('button.action-login'))->click();
        $browser->wait(60)->until(fn() => $browser->findElements(By::cssSelector('.admin__menu')),
            'Magento did not finish admin login');
        $section = strtolower(getenv('BRAND')) . '_magento2';
        $browser->get(getenv('SHOP_URL') . '/backend/admin/system_config/edit/section/' . $section . '/');
        // RequireJS binds the click handler asynchronously. Unrelated admin
        // requests can keep jQuery.active nonzero even when import is ready.
        $browser->wait(60)->until(fn() => $browser->executeScript(
            'const button = document.querySelector("#import_button");
             return !!(button && window.jQuery && jQuery._data(button, "events")?.click?.length);'
        ), 'Magento did not bind the import button');
        foreach (['success' => 'Shop 42: Score 9.2/10 with 127 reviews', 'error' => 'Unavailable <em>fixture</em>'] as $mode => $expected) {
            file_put_contents(getenv('FIXTURES') . '/mode', $mode);
            $browser->executeScript('document.querySelector("#import_button").click()');
            $selector = By::cssSelector('#stats_result .valued-' . $mode . '-import');
            $browser->wait(30)->until(fn() => $browser->findElements($selector));
            self::assertStringContainsString($expected, $browser->findElement($selector)->getDomProperty('textContent'));
            self::assertCount(0, $browser->findElements(By::cssSelector('#stats_result em')));
        }
        $browser->navigate()->refresh();
        $message = $browser->findElement(By::cssSelector('#stats_result .valued-review-message'));
        self::assertStringContainsString($expected, $message->getDomProperty('textContent'));
        self::assertCount(0, $browser->findElements(By::cssSelector('#stats_result em')));
    }
}
