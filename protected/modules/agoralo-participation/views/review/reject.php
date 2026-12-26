<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\RejectForm;
use humhub\widgets\form\ActiveForm;

/* @var $action Action */
/* @var $form RejectForm */

$this->setPageTitle(Yii::t('AgoraloParticipationModule.base', 'Reject proposal'));
?>
<div class="container">
    <div class="panel panel-default">
        <div class="panel-heading"><h1 class="h4"><?= Yii::t('AgoraloParticipationModule.base', 'Reject proposal') ?>: <?= Html::encode($action->title) ?></h1></div>
        <div class="panel-body">
            <p><?= Yii::t('AgoraloParticipationModule.base', 'The author sees the reason on the proposal page. The proposal stays visible only to the author and the administrators.') ?></p>
            <?php $af = ActiveForm::begin(['id' => 'agoralo-reject-form']); ?>
            <?= $af->field($form, 'reason')->textarea(['rows' => 4, 'required' => true, 'minlength' => 10]) ?>
            <?= Html::submitButton(Yii::t('AgoraloParticipationModule.base', 'Reject'), ['class' => 'btn btn-danger', 'data-ui-loader' => '']) ?>
            <?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Cancel'), $action->getUrl(), ['class' => 'btn btn-light']) ?>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
