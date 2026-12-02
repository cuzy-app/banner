<?php

/**
 * Banner
 * @link [REDACTED:CUZY_SEO_SITE]
 * @license [REDACTED:CUZY_SEO_SITE]/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\banner\tests\codeception\unit;

use humhub\components\Event;
use humhub\modules\banner\models\Configuration;
use humhub\modules\banner\Module;

/**
 * The module: configuration memoization and extension event, "closed" state kept in the session
 */
class ModuleTest extends BannerTestCase
{
    /** @var callable|null */
    private $handler = null;

    protected function tearDown(): void
    {
        if ($this->handler !== null) {
            Event::off(Module::class, Module::EVENT_AFTER_GET_CONFIGURATION, $this->handler);
        }

        parent::tearDown();
    }

    private function onAfterGetConfiguration(callable $handler): void
    {
        $this->handler = $handler;
        Event::on(Module::class, Module::EVENT_AFTER_GET_CONFIGURATION, $handler);
    }

    public function testConfigurationReflectsTheSettings(): void
    {
        $this->setBannerSettings([
            'enabled' => true,
            'closeButton' => true,
            'content' => '<p>Members</p>',
            'contentGuests' => '<p>Visitors</p>',
        ]);

        $configuration = $this->getBannerModule()->getConfiguration();

        $this->assertInstanceOf(Configuration::class, $configuration);
        $this->assertTrue($configuration->enabled);
        $this->assertTrue($configuration->closeButton);
        $this->assertSame('<p>Members</p>', $configuration->content);
        $this->assertSame('<p>Visitors</p>', $configuration->contentGuests);
    }

    public function testConfigurationIsReadOnceAndMemoized(): void
    {
        $this->setBannerSettings(['content' => 'first']);
        $module = $this->getBannerModule();
        $first = $module->getConfiguration();

        // A change in the settings is not seen by an already built configuration
        $module->settings->set('content', 'second');

        $this->assertSame($first, $module->getConfiguration());
        $this->assertSame('first', $module->getConfiguration()->content);

        $this->resetModuleConfiguration();
        $this->assertSame('second', $module->getConfiguration()->content);
    }

    public function testEventCanOverrideTheConfiguration(): void
    {
        $this->setBannerSettings(['enabled' => false, 'content' => 'from settings']);
        $calls = 0;
        $this->onAfterGetConfiguration(function (Event $event) use (&$calls) {
            $calls++;
            /** @var Configuration $configuration */
            $configuration = $event->result;
            $configuration->enabled = true;
            $configuration->content = 'from event';
        });

        $module = $this->getBannerModule();
        $configuration = $module->getConfiguration();

        $this->assertTrue($configuration->enabled);
        $this->assertSame('from event', $configuration->content);
        $module->getConfiguration();
        $this->assertSame(1, $calls, 'the event is triggered once, when the configuration is built');
        $this->assertFalse((bool)$module->settings->get('enabled'), 'the stored settings are not modified');
        $this->assertSame('from settings', $module->settings->get('content'));
    }

    public function testEventCanReplaceTheConfiguration(): void
    {
        $this->setBannerSettings(['content' => 'from settings']);
        $this->onAfterGetConfiguration(function (Event $event) {
            $event->result = new Configuration([
                'settingsManager' => $event->sender->settings,
                'enabled' => true,
                'content' => 'replaced',
            ]);
        });

        $configuration = $this->getBannerModule()->getConfiguration();

        $this->assertSame('replaced', $configuration->content);
        $this->assertTrue($configuration->enabled);
    }

    public function testBannerIsNotClosedByDefault(): void
    {
        $this->assertFalse($this->getBannerModule()->isClosedInSession());
    }

    public function testCloseInSessionIsRemembered(): void
    {
        $module = $this->getBannerModule();

        $module->closeInSession();

        $this->assertTrue($module->isClosedInSession());
        $this->assertTrue(\Yii::$app->session->get(Module::SESSION_KEY_CLOSED));
    }

    public function testConfigUrlPointsToTheConfigController(): void
    {
        $this->assertStringContainsString('banner%2Fconfig', $this->getBannerModule()->getConfigUrl());
    }
}
