<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ApproveForm;
use humhub\modules\user\widgets\UserPickerField;
use humhub\widgets\form\ActiveForm;

/* @var $action Action */
/* @var $form ApproveForm */

$module = Yii::$app->getModule('agoralo-participation');
$this->setPageTitle(Yii::t('AgoraloParticipationModule.base', 'Approve proposal'));
?>
<div class="container">
    <div class="panel panel-default">
        <div class="panel-heading"><h1 class="h4"><?= Yii::t('AgoraloParticipationModule.base', 'Approve proposal') ?>: <?= Html::encode($action->title) ?></h1></div>
        <div class="panel-body">
            <p><?= Yii::t('AgoraloParticipationModule.base', 'After approval the proposal is visible to everyone who can see the space, and the consultation starts now.') ?></p>
            <?php $af = ActiveForm::begin(['id' => 'agoralo-approve-form']); ?>
            <?= $af->field($form, 'coordinator')->widget(UserPickerField::class, ['maxSelection' => 1])
                ->hint(Yii::t('AgoraloParticipationModule.base', 'Leave empty to coordinate it yourself.')) ?>
            <?= $af->field($form, 'days')->input('number', [
                'min' => (int) $module->getSettingValue('consultationMinDays'),
                'max' => (int) $module->getSettingValue('consultationMaxDays'),
                'placeholder' => (int) $module->getSettingValue('consultationDefaultDays'),
            ])->hint(Yii::t('AgoraloParticipationModule.base', 'Allowed {min}–{max} days. Empty = {default} days.', [
                'min' => (int) $module->getSettingValue('consultationMinDays'),
                'max' => (int) $module->getSettingValue('consultationMaxDays'),
                'default' => (int) $module->getSettingValue('consultationDefaultDays'),
            ])) ?>
            <?= Html::submitButton(Yii::t('AgoraloParticipationModule.base', 'Approve and start the consultation'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
            <?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Cancel'), $action->getUrl(), ['class' => 'btn btn-light']) ?>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
