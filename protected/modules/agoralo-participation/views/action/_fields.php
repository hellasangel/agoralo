<?php

use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\file\widgets\FilePreview;
use humhub\modules\file\widgets\UploadButton;
use humhub\modules\file\widgets\UploadProgress;
use humhub\widgets\form\ActiveForm;

/* @var $form ActiveForm */
/* @var $action Action */

$required = ['required' => true, 'aria-required' => 'true'];
?>
<?= $form->field($action, 'title')->textInput(['maxlength' => 255] + $required) ?>
<?= $form->field($action, 'problem')->textarea(['rows' => 3] + $required) ?>
<?= $form->field($action, 'area')->textInput(['maxlength' => 255] + $required)
    ->hint(Yii::t('AgoraloParticipationModule.base', 'Where the action takes place, e.g. a neighbourhood or a village.')) ?>
<?= $form->field($action, 'description')->textarea(['rows' => 5] + $required) ?>
<?= $form->field($action, 'solution')->textarea(['rows' => 5] + $required) ?>

<fieldset class="agoralo-action-optional">
    <legend class="h6 text-muted"><?= Yii::t('AgoraloParticipationModule.base', 'Optional') ?></legend>
    <?= $form->field($action, 'beneficiaries')->textarea(['rows' => 2]) ?>
    <?= $form->field($action, 'estimated_cost')->input('number', ['min' => 0, 'step' => 1]) ?>
    <?= $form->field($action, 'required_means')->textarea(['rows' => 2]) ?>
    <?= $form->field($action, 'timeline')->textarea(['rows' => 2]) ?>
    <?= $form->field($action, 'partners')->textarea(['rows' => 2]) ?>
</fieldset>

<div class="mb-3">
    <label class="form-label"><?= Yii::t('AgoraloParticipationModule.base', 'Attachments') ?></label>
    <div>
        <?= UploadButton::widget([
            'id' => 'agoraloActionFiles',
            'progress' => '#agoraloActionFiles_progress',
            'preview' => '#agoraloActionFiles_preview',
            'max' => Yii::$app->getModule('content')->maxAttachedFiles,
            'label' => Yii::t('AgoraloParticipationModule.base', 'Attach files'),
        ]) ?>
    </div>
    <?= UploadProgress::widget(['id' => 'agoraloActionFiles_progress']) ?>
    <?= FilePreview::widget([
        'id' => 'agoraloActionFiles_preview',
        'edit' => true,
        'model' => $action->isNewRecord ? null : $action,
    ]) ?>
</div>
