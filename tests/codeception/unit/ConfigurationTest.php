<?php

/**
 * Banner
 * @link [REDACTED:CUZY_SEO_SITE]
 * @license [REDACTED:CUZY_SEO_SITE]/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\banner\tests\codeception\unit;

use humhub\modules\banner\models\Configuration;

/**
 * The configuration model: loading from and saving to the module settings, and who may save scripts
 */
class ConfigurationTest extends BannerTestCase
{
    private const SCRIPTED = '<p onclick="alert(1)">Hello</p><script>alert(2)</script><style>body{display:none}</style>';

    private function newConfiguration(array $attributes = []): Configuration
    {
        return new Configuration(['settingsManager' => $this->getBannerModule()->settings] + $attributes);
    }

    public function testDefaultsWhenNothingIsStored(): void
    {
        $configuration = $this->newConfiguration();
        $configuration->loadBySettings();

        $this->assertFalse($configuration->enabled);
        $this->assertFalse($configuration->closeButton);
        $this->assertSame('', $configuration->content);
        $this->assertSame('', $configuration->contentGuests);
    }

    public function testLoadBySettingsCastsStoredValues(): void
    {
        $settings = $this->getBannerModule()->settings;
        $settings->set('enabled', '1');
        $settings->set('closeButton', '0');
        $settings->set('content', '<b>Members</b>');
        $settings->set('contentGuests', '<i>Visitors</i>');

        $configuration = $this->newConfiguration();
        $configuration->loadBySettings();

        $this->assertTrue($configuration->enabled);
        $this->assertFalse($configuration->closeButton);
        $this->assertSame('<b>Members</b>', $configuration->content);
        $this->assertSame('<i>Visitors</i>', $configuration->contentGuests);
    }

    public function testLoadFromPostAcceptsTheFourAttributes(): void
    {
        $configuration = $this->newConfiguration();
        $loaded = $configuration->load([
            'Configuration' => ['enabled' => '1', 'closeButton' => '1', 'content' => 'A', 'contentGuests' => 'B'],
        ]);

        $this->assertTrue($loaded);
        $this->assertTrue($configuration->validate());
        $this->assertTrue($configuration->enabled);
        $this->assertTrue($configuration->closeButton);
        $this->assertSame('A', $configuration->content);
        $this->assertSame('B', $configuration->contentGuests);
    }

    public function testBooleanRuleRejectsNonBooleanValues(): void
    {
        // The typed properties coerce submitted strings, so the validators are checked on the raw values
        $configuration = $this->newConfiguration();
        foreach (['enabled', 'closeButton'] as $attribute) {
            $validator = $configuration->getActiveValidators($attribute)[0];
            $this->assertFalse($validator->validate('maybe'), $attribute);
            $this->assertTrue($validator->validate('1'), $attribute);
            $this->assertTrue($validator->validate('0'), $attribute);
        }
    }

    public function testSaveStoresEverythingAndTrimsTheContent(): void
    {
        $this->becomeUser('Admin');
        $configuration = $this->newConfiguration([
            'enabled' => true,
            'closeButton' => true,
            'content' => "  <p>Members</p>\n ",
            'contentGuests' => "\t<p>Visitors</p>  ",
        ]);

        $this->assertTrue($configuration->save());

        $settings = $this->getBannerModule()->settings;
        $this->assertTrue((bool)$settings->get('enabled'));
        $this->assertTrue((bool)$settings->get('closeButton'));
        $this->assertSame('<p>Members</p>', $settings->get('content'));
        $this->assertSame('<p>Visitors</p>', $settings->get('contentGuests'));
    }

    public function testSaveStoresNullContentAsEmptyString(): void
    {
        $this->becomeUser('Admin');
        $configuration = $this->newConfiguration(['content' => null, 'contentGuests' => null]);

        $this->assertTrue($configuration->save());

        $this->assertSame('', $this->getBannerModule()->settings->get('content'));
        $this->assertSame('', $this->getBannerModule()->settings->get('contentGuests'));
    }

    public function testSystemAdministratorKeepsScriptsStylesAndHandlers(): void
    {
        $this->becomeUser('Admin');
        $configuration = $this->newConfiguration(['content' => self::SCRIPTED, 'contentGuests' => self::SCRIPTED]);

        $this->assertTrue($configuration->save());

        $this->assertSame(self::SCRIPTED, $this->getBannerModule()->settings->get('content'));
        $this->assertSame(self::SCRIPTED, $this->getBannerModule()->settings->get('contentGuests'));
    }

    public function testRegularUserHasScriptsStylesAndHandlersRemoved(): void
    {
        $this->becomeUser('User1');
        $configuration = $this->newConfiguration(['content' => self::SCRIPTED, 'contentGuests' => self::SCRIPTED]);

        $this->assertTrue($configuration->save());

        foreach (['content', 'contentGuests'] as $name) {
            $stored = (string)$this->getBannerModule()->settings->get($name);
            $this->assertStringContainsString('Hello', $stored, $name);
            $this->assertStringNotContainsString('<script', $stored, $name);
            $this->assertStringNotContainsString('alert', $stored, $name);
            $this->assertStringNotContainsString('onclick', $stored, $name);
            $this->assertStringNotContainsString('display:none', $stored, $name);
        }
    }

    public function testRegularUserKeepsHarmlessMarkup(): void
    {
        $this->becomeUser('User1');
        $configuration = $this->newConfiguration([
            'content' => '<p>Hello <strong>you</strong> <a href="https://example.com">link</a></p>',
        ]);

        $this->assertTrue($configuration->save());

        $stored = (string)$this->getBannerModule()->settings->get('content');
        $this->assertStringContainsString('<strong>you</strong>', $stored);
        $this->assertStringContainsString('href="https://example.com"', $stored);
    }

    public function testRegularUserDoesNotAlterContentWrittenByAnAdministrator(): void
    {
        $multiline = str_replace('</p>', "</p>\n", self::SCRIPTED);
        $this->becomeUser('Admin');
        $this->assertTrue($this->newConfiguration(['content' => $multiline, 'contentGuests' => $multiline])->save());

        // The regular user only changes the guests content; the form returns the other content with CRLF line breaks
        $this->becomeUser('User1');
        $submitted = str_replace("\n", "\r\n", $multiline);
        $configuration = $this->newConfiguration([
            'enabled' => true,
            'content' => $submitted,
            'contentGuests' => '<p>New <script>alert(3)</script></p>',
        ]);
        $this->assertTrue($configuration->save());

        $settings = $this->getBannerModule()->settings;
        $this->assertSame(trim($submitted), $settings->get('content'), 'unmodified content is not purified');
        $this->assertStringContainsString('onclick', (string)$settings->get('content'));
        $this->assertStringContainsString('<script>', (string)$settings->get('content'));
        $this->assertStringNotContainsString('<script', (string)$settings->get('contentGuests'));
        $this->assertStringContainsString('New', (string)$settings->get('contentGuests'));
        $this->assertTrue((bool)$settings->get('enabled'));
    }

    public function testGuestIsNotAnAdministrator(): void
    {
        $this->logout();
        $configuration = $this->newConfiguration(['content' => self::SCRIPTED]);

        $this->assertTrue($configuration->save());

        $this->assertStringNotContainsString('<script', (string)$this->getBannerModule()->settings->get('content'));
    }
}
