<?php

use humhub\modules\agoralo\voting\models\SettingsForm;
use humhub\helpers\Html;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\modules\user\models\Group;
use humhub\widgets\form\ActiveForm;
use yii\helpers\ArrayHelper;

/* @var SettingsForm $model */
?>
<div class="panel panel-default">
    <div class="panel-heading"><?= Yii::t('AgoraloVotingModule.base', 'Agoralo Voting – settings') ?></div>
    <div class="panel-body">
    <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>
    <?= $form->field($model, 'eligibleGroupId')->dropDownList(ArrayHelper::map(Group::find()->orderBy('name')->all(), 'id', 'name'), ['prompt' => '']) ?>
    <?= $form->field($model, 'minCriticalMass') ?>
    <?= $form->field($model, 'durationDefaultDays') ?>
    <?= $form->field($model, 'durationMinDays') ?>
    <?= $form->field($model, 'durationMaxDays') ?>
    <?= $form->field($model, 'approvalMeaningText')->textarea(['rows' => 4]) ?>
    <?= Html::submitButton(Yii::t('AgoraloVotingModule.base', 'Save'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
    <?php ActiveForm::end(); ?>
    </div>
</div>
