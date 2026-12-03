<?php

/**
 * Banner
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\banner\tests\codeception\unit;

use humhub\components\View;
use humhub\modules\banner\Events;
use Yii;
use yii\base\Event;

/**
 * What the banner displays at the beginning of the page body, depending on the configuration and the visitor
 */
class EventsTest extends BannerTestCase
{
    /**
     * Runs the begin body handler and returns what it prints
     */
    private function render(): string
    {
        $event = new Event(['sender' => Yii::$app->view]);
        ob_start();
        try {
            Events::onViewBeginBody($event);
        } finally {
            $output = ob_get_clean();
        }

        return $output;
    }

    public function testNothingIsDisplayedByDefault(): void
    {
        $this->assertSame('', $this->render());
    }

    public function testNothingIsDisplayedWhenDisabled(): void
    {
        $this->setBannerSettings(['enabled' => false, 'content' => '<p>Hi</p>', 'contentGuests' => '<p>Hi</p>']);
        $this->becomeUser('User1');

        $this->assertSame('', $this->render());
    }

    public function testNothingIsDisplayedWhenTheContentIsEmpty(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '', 'contentGuests' => '<p>For visitors</p>']);
        $this->becomeUser('User1');

        $this->assertSame('', $this->render());
    }

    public function testLoggedInUsersSeeTheMembersContent(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>For members</p>', 'contentGuests' => '<p>For visitors</p>']);
        $this->becomeUser('User1');

        $output = $this->render();

        $this->assertStringContainsString('id="banner"', $output);
        $this->assertStringContainsString('<p>For members</p>', $output);
        $this->assertStringNotContainsString('For visitors', $output);
    }

    public function testGuestsSeeTheGuestsContent(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>For members</p>', 'contentGuests' => '<p>For visitors</p>']);
        $this->logout();

        $output = $this->render();

        $this->assertStringContainsString('<p>For visitors</p>', $output);
        $this->assertStringNotContainsString('For members', $output);
    }

    public function testGuestsSeeNothingWhenOnlyTheMembersContentIsSet(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>For members</p>']);
        $this->logout();

        $this->assertSame('', $this->render());
    }

    public function testNothingIsDisplayedOnAjaxRequests(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>For members</p>']);
        $this->becomeUser('User1');
        Yii::$app->request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $this->assertSame('', $this->render());
    }

    public function testCloseButtonIsOnlyRenderedWhenEnabled(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>Hi</p>', 'closeButton' => false]);
        $this->becomeUser('User1');
        $this->assertStringNotContainsString('banner-close', $this->render());

        $this->setBannerSettings(['closeButton' => true]);
        $output = $this->render();
        $this->assertStringContainsString('id="banner-close"', $output);
        $this->assertStringContainsString('data-action-click="banner.close"', $output);
        $this->assertStringContainsString('banner%2Fbanner%2Fclose', $output);
    }

    public function testBannerStaysHiddenOnceClosedWhenTheCloseButtonIsEnabled(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>Hi</p>', 'closeButton' => true]);
        $this->becomeUser('User1');
        $this->assertNotSame('', $this->render());

        $this->getBannerModule()->closeInSession();

        $this->assertSame('', $this->render());
    }

    public function testClosedStateIsIgnoredWhenTheCloseButtonIsDisabled(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>Hi</p>', 'closeButton' => false]);
        $this->becomeUser('User1');
        $this->getBannerModule()->closeInSession();

        $this->assertStringContainsString('<p>Hi</p>', $this->render());
    }

    public function testInlineScriptsReceiveTheCspNonce(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>Hi</p><SCRIPT>window.x = 1;</SCRIPT><script src="/a.js"></script>']);
        $this->becomeUser('User1');
        // The nonce of the response (set as Response::getNonce() would from the session)
        $setNonce = fn(?string $nonce) => (fn() => $this->nonce = $nonce)->call(Yii::$app->response);
        $setNonce('abc123');

        try {
            $output = $this->render();
        } finally {
            $setNonce(null);
        }

        $this->assertStringContainsString('<script nonce="abc123">window.x = 1;', $output);
        $this->assertStringNotContainsString('<script>', $output);
        $this->assertStringContainsString('<script src="/a.js">', $output, 'only bare <script> tags are altered');
    }

    public function testHandlerIsRegisteredOnTheViewBeginBodyEvent(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>From the view</p>']);
        $this->becomeUser('User1');

        ob_start();
        try {
            Yii::$app->view->beginBody();
        } finally {
            $output = ob_get_clean();
        }

        $this->assertStringContainsString('<p>From the view</p>', $output);
    }

    public function testBannerAssetsAreRegistered(): void
    {
        $this->setBannerSettings(['enabled' => true, 'content' => '<p>Hi</p>']);
        $this->becomeUser('User1');
        /** @var View $view */
        $view = Yii::$app->view;

        $this->render();

        $this->assertArrayHasKey(\humhub\modules\banner\assets\BannerAssets::class, $view->assetBundles);
    }
}
