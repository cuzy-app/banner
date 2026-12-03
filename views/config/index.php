<?php
/**
 * Module Model
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\banner\models\Configuration;
use humhub\modules\banner\Module;
use humhub\widgets\bootstrap\Alert;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\ContentCard;
use humhub\widgets\form\CodeMirrorInputWidget;
use humhub\widgets\form\ActiveForm;


/**
 * @var $this View
 * @var $model Configuration
 * @var $isActiveEvent bool
 */

/** @var Module $module */
$module = Yii::$app->getModule('banner');
?>

<?php ContentCard::begin([
    'title' => $module->getName(),
    'description' => Html::encode($module->getDescription()),
]) ?>
    <div class="alert alert-info cuzy-free-module-info" role="alert">
        This module was created and is maintained by
        <a href="https://www.cuzy.app/"
           target="_blank">CUZY.app (view other modules)</a>.
        <br>
        It's free, but it's the result of a lot of design and maintenance work over time.
        <br>
        If it's useful to you, please consider
        <a href="https://www.cuzy.app/checkout/donate/"
           target="_blank">making a donation</a>
        or
        <a href="https://github.com/cuzy-app/banner"
           target="_blank">participating in the code</a>.
        Thanks!
    </div>

    <?php if ($isActiveEvent): ?>
        <?= Alert::danger(Yii::t('BannerModule.config', 'An event has been detected. This configuration may be overridden by the event.')) ?>
    <?php endif; ?>

    <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>
    <?= $form->field($model, 'enabled')->checkbox() ?>
    <?= $form->field($model, 'closeButton')->checkbox() ?>
    <?= $form->field($model, 'content')->widget(CodeMirrorInputWidget::class) ?>
    <?= $form->field($model, 'contentGuests')->widget(CodeMirrorInputWidget::class) ?>

    <?php if (Yii::$app->user->isAdmin()): ?>
        <?php $example = '<style>
    :root {
    --hh-banner-height: 3.75rem; /** default 2.5rem */
    --hh-banner-font-color: var(--bs-white); /** default var(--hh-info-contrast) */
    --hh-banner-bg-color: var(--bs-danger); /** default var(--bs-info) */
    }
</style>'; ?>

        <p class="mb-1"><?= Yii::t('BannerModule.config', 'Examples of CSS values that can be overwritten:') ?></p>
        <pre class="mb-3"><code><?= Html::encode($example) ?></code></pre>
    <?php else: ?>
        <p class="form-text">
            <?= Yii::t('BannerModule.config', 'Scripts and styles are reserved to system administrators: they are removed from the content you save.') ?>
        </p>
    <?php endif; ?>

    <?= Button::save()->submit() ?>
    <?php ActiveForm::end(); ?>
<?php ContentCard::end() ?>
