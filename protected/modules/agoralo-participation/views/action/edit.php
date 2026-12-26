<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use humhub\widgets\form\ActiveForm;

/* @var $action Action */

$this->setPageTitle(Yii::t('AgoraloParticipationModule.base', 'Edit proposal'));
?>
<div class="panel panel-default">
    <div class="panel-heading"><h1 class="h4"><?= Yii::t('AgoraloParticipationModule.base', 'Edit proposal') ?></h1></div>
    <div class="panel-body">
        <?php $af = ActiveForm::begin(['id' => 'agoralo-action-form']); ?>
        <?= $this->render('_fields', ['form' => $af, 'action' => $action]) ?>
        <?= Html::submitButton(Yii::t('AgoraloParticipationModule.base', 'Save'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
        <?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Cancel'), $action->getUrl(), ['class' => 'btn btn-light']) ?>
        <?php ActiveForm::end(); ?>
    </div>
</div>
