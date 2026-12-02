<?php

/**
 * Banner
 * @link [REDACTED:CUZY_SEO_SITE]
 * @license [REDACTED:CUZY_SEO_SITE]/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\banner\tests\codeception\unit;

use humhub\modules\banner\Module;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\Controller;

/**
 * Base class of the module tests.
 *
 * Fixtures: Admin is a system administrator, User1 a regular user. Every test starts with the module settings emptied,
 * as a guest, with a non-console, non-AJAX request.
 */
abstract class BannerTestCase extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Yii::$app->request->setIsConsoleRequest(false);
        Yii::$app->request->headers->remove('X-Requested-With');
        Yii::$app->controller = new Controller('test', Yii::$app);
        Yii::$app->request->setUrl('/index-test.php?r=test');
        Yii::$app->session->remove(Module::SESSION_KEY_CLOSED);

        foreach (['enabled', 'closeButton', 'content', 'contentGuests'] as $name) {
            $this->getBannerModule()->settings->delete($name);
        }
        $this->resetModuleConfiguration();
    }

    protected function tearDown(): void
    {
        Yii::$app->request->headers->remove('X-Requested-With');
        Yii::$app->session->remove(Module::SESSION_KEY_CLOSED);

        parent::tearDown();
    }

    protected function getBannerModule(): Module
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('banner');

        return $module;
    }

    /**
     * Drops the configuration memoized by the module, so that the next getConfiguration() reads the settings again
     */
    protected function resetModuleConfiguration(): void
    {
        $property = new \ReflectionProperty(Module::class, '_configuration');
        $property->setValue($this->getBannerModule(), null);
    }

    protected function setBannerSettings(array $settings): void
    {
        foreach ($settings as $name => $value) {
            $this->getBannerModule()->settings->set($name, $value);
        }
        $this->resetModuleConfiguration();
    }
}
