<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ExtendForm;
use humhub\widgets\form\ActiveForm;

/* @var $action Action */
/* @var $form ExtendForm */

$max = (int) Yii::$app->getModule('agoralo-participation')->getSettingValue('consultationMaxDays');
$this->setPageTitle(Yii::t('AgoraloParticipationModule.base', 'Extend consultation'));
?>
<div class="panel panel-default">
    <div class="panel-heading"><h1 class="h4"><?= Yii::t('AgoraloParticipationModule.base', 'Extend consultation') ?>: <?= Html::encode($action->title) ?></h1></div>
    <div class="panel-body">
        <p><?= Yii::t('AgoraloParticipationModule.base', 'Started on {start}, currently ends on {end}. The consultation may last at most {days} days from its start.', [
            'start' => Action::display($action->consultation_start),
            'end' => Action::display($action->consultation_end),
            'days' => $max,
        ]) ?></p>
        <?php $af = ActiveForm::begin(['id' => 'agoralo-extend-form']); ?>
        <?= $af->field($form, 'endDate')->textInput(['placeholder' => 'DD/MM/YYYY', 'inputmode' => 'numeric']) ?>
        <?= Html::submitButton(Yii::t('AgoraloParticipationModule.base', 'Save'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
        <?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Cancel'), $action->getUrl(), ['class' => 'btn btn-light']) ?>
        <?php ActiveForm::end(); ?>
    </div>
</div>
