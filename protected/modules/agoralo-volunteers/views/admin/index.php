<?php

use humhub\modules\agoralo\volunteers\models\SettingsForm;
use humhub\helpers\Html;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\modules\user\models\Group;
use humhub\widgets\form\ActiveForm;
use yii\helpers\ArrayHelper;

/* @var SettingsForm $model */
?>
<div class="panel panel-default">
    <div class="panel-heading"><?= Yii::t('AgoraloVolunteersModule.base', 'Agoralo Volunteers – settings') ?></div>
    <div class="panel-body">
    <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>
    <?= $form->field($model, 'organiserGroupId')->dropDownList(ArrayHelper::map(Group::find()->orderBy('name')->all(), 'id', 'name'), ['prompt' => '']) ?>
    <?= $form->field($model, 'spaceGuid')->widget(SpacePickerField::class, ['maxSelection' => 1]) ?>
    <?= $form->field($model, 'skills')->textarea(['rows' => 8]) ?>
    <?= $form->field($model, 'consentText')->textarea(['rows' => 4]) ?>
    <?= $form->field($model, 'areaSuggestions')->textarea(['rows' => 4]) ?>
    <?= Html::submitButton(Yii::t('AgoraloVolunteersModule.base', 'Save'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
    <?php ActiveForm::end(); ?>
    </div>
</div>
