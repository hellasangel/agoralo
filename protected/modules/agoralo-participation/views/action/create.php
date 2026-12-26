<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\forms\ProposalForm;
use humhub\widgets\form\ActiveForm;

/* @var $form ProposalForm */

$options = $form->getPillarOptions();
$this->setPageTitle(Yii::t('AgoraloParticipationModule.base', 'Propose an action'));
?>
<div class="container">
    <div class="panel panel-default agoralo-action-create">
        <div class="panel-heading"><h1 class="h4"><?= Yii::t('AgoraloParticipationModule.base', 'Propose an action') ?></h1></div>
        <div class="panel-body">
            <?php if (empty($options)): ?>
                <div class="alert alert-info"><?= Yii::t('AgoraloParticipationModule.base', 'Proposals are not open at the moment.') ?></div>
            <?php else: ?>
                <p class="text-muted"><?= Yii::t('AgoraloParticipationModule.base', 'Fields marked with * are required. An administrator reviews your proposal before others can see it.') ?></p>
                <?php $af = ActiveForm::begin(['id' => 'agoralo-action-form', 'options' => ['data-agoralo-once' => '1']]); ?>
                <?= Html::activeHiddenInput($form, 'token') ?>
                <?= Html::activeHiddenInput($form, 'sourceContentId') ?>
                <?= $af->field($form, 'pillar')->dropDownList($options, [
                    'prompt' => Yii::t('AgoraloParticipationModule.base', '– choose a pillar –'),
                    'required' => true,
                ]) ?>
                <?= $this->render('_fields', ['form' => $af, 'action' => $form->action]) ?>
                <?= Html::submitButton(Yii::t('AgoraloParticipationModule.base', 'Submit proposal'), [
                    'class' => 'btn btn-primary', 'data-ui-loader' => '', 'id' => 'agoralo-action-submit',
                ]) ?>
                <?php ActiveForm::end(); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
// Disable the submit button after the first submit (the server-side token also prevents doubles).
$this->registerJs(<<<JS
$('#agoralo-action-form').on('beforeSubmit', function () {
    $('#agoralo-action-submit').prop('disabled', true);
    return true;
});
JS);
