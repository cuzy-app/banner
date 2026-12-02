<?php

/**
 * Banner
 * @link [REDACTED:CUZY_SEO_SITE]
 * @license [REDACTED:CUZY_SEO_SITE]/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\banner\tests\codeception\unit;

use humhub\components\Event;
use humhub\modules\banner\controllers\ConfigController;
use humhub\modules\banner\Module;
use Yii;
use yii\web\HttpException;
use yii\web\Response;

/**
 * The close action (any visitor, POST only) and the configuration page (system administrators only)
 */
class ControllersTest extends BannerTestCase
{
    private ?string $requestMethod = null;
    private $handler = null;

    protected function setUp(): void
    {
        parent::setUp();
        // twofa is enabled in the test DB and would redirect every admin action to its check page
        Yii::$app->getModule('twofa')?->settings->set('enforcedGroups', '');
        $this->requestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        Yii::$app->request->headers->set('X-CSRF-Token', Yii::$app->request->getCsrfToken());
    }

    protected function tearDown(): void
    {
        if ($this->handler !== null) {
            Event::off(Module::class, Module::EVENT_AFTER_GET_CONFIGURATION, $this->handler);
        }
        Yii::$app->request->headers->remove('X-CSRF-Token');
        if ($this->requestMethod === null) {
            unset($_SERVER['REQUEST_METHOD']);
        } else {
            $_SERVER['REQUEST_METHOD'] = $this->requestMethod;
        }

        parent::tearDown();
    }

    public function testCloseActionRemembersTheClosureAndAnswersWithJson(): void
    {
        $this->becomeUser('User1');
        $this->assertFalse($this->getBannerModule()->isClosedInSession());

        $response = Yii::$app->runAction('banner/banner/close');

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame(Response::FORMAT_JSON, $response->format);
        $this->assertSame(['success' => true], $response->data);
        $this->assertTrue($this->getBannerModule()->isClosedInSession());
    }

    public function testCloseActionIsAvailableToGuestsWhenGuestAccessIsAllowed(): void
    {
        self::allowGuestAccess();
        $this->logout();

        $response = Yii::$app->runAction('banner/banner/close');

        $this->assertSame(['success' => true], $response->data);
        $this->assertTrue($this->getBannerModule()->isClosedInSession());
    }

    public function testCloseActionRefusesPostRequestsWithoutCsrfToken(): void
    {
        Yii::$app->request->headers->remove('X-CSRF-Token');
        $this->becomeUser('User1');

        try {
            Yii::$app->runAction('banner/banner/close');
            $this->fail('A POST request without CSRF token must be refused');
        } catch (HttpException $e) {
            $this->assertSame(400, $e->statusCode);
        }
        $this->assertFalse($this->getBannerModule()->isClosedInSession());
    }

    public function testCloseActionRefusesGetRequests(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->becomeUser('User1');

        try {
            Yii::$app->runAction('banner/banner/close');
            $this->fail('GET requests must be refused');
        } catch (HttpException $e) {
            $this->assertSame(405, $e->statusCode);
        }
        $this->assertFalse($this->getBannerModule()->isClosedInSession());
    }

    public function testConfigurationPageIsForbiddenToRegularUsers(): void
    {
        $this->becomeUser('User1');

        try {
            Yii::$app->runAction('banner/config/index');
            $this->fail('Regular users must not access the configuration');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }
    }

    public function testConfigurationPageIsRenderedForSystemAdministrators(): void
    {
        $this->becomeUser('Admin');
        $this->setBannerSettings(['content' => '<p>Stored</p>']);
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $output = $this->configController()->actionIndex();

        $this->assertIsString($output);
        $this->assertStringContainsString('Stored', $output);
        $this->assertStringNotContainsString('An event has been detected', $output);
    }

    public function testConfigurationPageSavesThePostedConfiguration(): void
    {
        $this->becomeUser('Admin');
        Yii::$app->request->setBodyParams([
            'Configuration' => [
                'enabled' => '1',
                'closeButton' => '1',
                'content' => '<script>window.members = 1;</script>',
                'contentGuests' => ' <p>Visitors</p> ',
            ],
        ]);

        $this->configController()->actionIndex();

        $settings = $this->getBannerModule()->settings;
        $this->assertTrue((bool)$settings->get('enabled'));
        $this->assertTrue((bool)$settings->get('closeButton'));
        $this->assertSame('<script>window.members = 1;</script>', $settings->get('content'));
        $this->assertSame('<p>Visitors</p>', $settings->get('contentGuests'));
    }

    public function testConfigurationPageWarnsWhenAnEventOverridesTheConfiguration(): void
    {
        $this->becomeUser('Admin');
        $this->setBannerSettings(['enabled' => false, 'content' => '<p>Stored</p>']);
        $this->handler = function (Event $event) {
            $event->result->enabled = true;
        };
        Event::on(Module::class, Module::EVENT_AFTER_GET_CONFIGURATION, $this->handler);
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $output = $this->configController()->actionIndex();

        $this->assertStringContainsString('An event has been detected', $output);
    }

    private function configController(): ConfigController
    {
        $controller = new ConfigController('config', $this->getBannerModule());
        $controller->action = $controller->createAction('index');
        Yii::$app->controller = $controller;

        return $controller;
    }
}
