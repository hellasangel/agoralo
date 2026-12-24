<?php

use humhub\modules\agoralo\participation\models\SettingsForm;
use humhub\helpers\Html;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\modules\user\models\Group;
use humhub\widgets\form\ActiveForm;
use yii\helpers\ArrayHelper;

/* @var SettingsForm $model */
?>
<div class="panel panel-default">
    <div class="panel-heading"><?= Yii::t('AgoraloParticipationModule.base', 'Agoralo Participation – settings') ?></div>
    <div class="panel-body">
    <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>
    <?= $form->field($model, 'actionSpaceGuids')->widget(SpacePickerField::class, ['maxSelection' => 50]) ?>
    <?= $form->field($model, 'reportSpaceGuids')->widget(SpacePickerField::class, ['maxSelection' => 50]) ?>
    <?= $form->field($model, 'consultationDefaultDays') ?>
    <?= $form->field($model, 'consultationMinDays') ?>
    <?= $form->field($model, 'consultationMaxDays') ?>
    <?= $form->field($model, 'consultationRules')->textarea(['rows' => 4]) ?>
    <?= $form->field($model, 'categories')->textarea(['rows' => 8]) ?>
    <?= $form->field($model, 'duplicateRadius') ?>
    <?= $form->field($model, 'maxPhotos') ?>
    <?= $form->field($model, 'mapTileUrl') ?>
    <?= $form->field($model, 'mapAttribution') ?>
    <?= $form->field($model, 'mapCenterLat') ?>
    <?= $form->field($model, 'mapCenterLng') ?>
    <?= $form->field($model, 'mapZoom') ?>
    <?= $form->field($model, 'mapBounds') ?>
    <?= $form->field($model, 'geocoderUrl') ?>
    <?= Html::submitButton(Yii::t('AgoraloParticipationModule.base', 'Save'), ['class' => 'btn btn-primary', 'data-ui-loader' => '']) ?>
    <?php ActiveForm::end(); ?>
    </div>
</div>
