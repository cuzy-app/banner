<?php

/**
 * Banner
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\banner\models;

use humhub\components\SettingsManager;
use Yii;
use yii\base\Model;
use yii\helpers\HtmlPurifier;

class Configuration extends Model
{
    public SettingsManager $settingsManager;

    public bool $enabled = false;
    public ?string $content = '';
    public ?string $contentGuests = '';
    public bool $closeButton = false;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['enabled', 'closeButton'], 'boolean'],
            [['content', 'contentGuests'], 'string'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'enabled' => Yii::t('BannerModule.config', 'Enabled'),
            'content' => Yii::t('BannerModule.config', 'Banner content for logged-in users (HTML)'),
            'contentGuests' => Yii::t('BannerModule.config', 'Banner content for visitors / logged-out users (HTML)'),
            'closeButton' => Yii::t('BannerModule.config', 'Close button'),
        ];
    }

    public function attributeHints()
    {
        $contentHint = Yii::t('BannerModule.config', 'If the content is empty, the banner will not be displayed.');
        return [
            'closeButton' => Yii::t('BannerModule.config', 'Once closed, the banner stays hidden for the rest of the session.'),
            'content' => $contentHint,
            'contentGuests' => $contentHint,
        ];
    }

    public function loadBySettings(): void
    {
        $this->enabled = (bool)$this->settingsManager->get('enabled', $this->enabled);
        $this->closeButton = (bool)$this->settingsManager->get('closeButton', $this->closeButton);
        $this->content = $this->settingsManager->get('content', $this->content);
        $this->contentGuests = $this->settingsManager->get('contentGuests', $this->contentGuests);
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        // Only system administrators can add scripts, styles and event handlers.
        // A content that has not been modified is left as is, so that saving another setting does not alter what a system administrator wrote
        if (!Yii::$app->user->isAdmin()) {
            foreach (['content', 'contentGuests'] as $attribute) {
                if (static::normalize($this->$attribute) !== static::normalize($this->settingsManager->get($attribute))) {
                    $this->$attribute = HtmlPurifier::process((string)$this->$attribute);
                }
            }
        }

        $this->settingsManager->set('enabled', $this->enabled);
        $this->settingsManager->set('closeButton', $this->closeButton);
        $this->settingsManager->set('content', trim((string) $this->content));
        $this->settingsManager->set('contentGuests', trim((string) $this->contentGuests));

        return true;
    }

    private static function normalize(mixed $content): string
    {
        return trim(str_replace("\r\n", "\n", (string)$content));
    }
}
