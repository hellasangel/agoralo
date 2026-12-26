<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\content\widgets\richtext\RichText;

/* @var $action Action */
/* @var $detail bool */

$module = Yii::$app->getModule('agoralo-participation');
$stageClass = match ($action->stage) {
    Action::STAGE_SUBMITTED => 'text-bg-warning',
    Action::STAGE_REJECTED => 'text-bg-danger',
    Action::STAGE_CONSULTATION => 'text-bg-success',
    default => 'text-bg-secondary',
};
$text = fn(?string $value) => nl2br(Html::encode((string) $value));
?>
<div class="agoralo-action" data-stage="<?= Html::encode($action->stage) ?>">
    <p>
        <span class="badge <?= $stageClass ?> agoralo-action-stage"><?= Html::encode(Action::stageLabel($action->stage)) ?></span>
        <?php if ($action->isInConsultation()): ?>
            <small class="text-muted">
                <?= Yii::t('AgoraloParticipationModule.base', 'Consultation {start} – {end}', [
                    'start' => Action::display($action->consultation_start, false),
                    'end' => Action::display($action->consultation_end),
                ]) ?>
                · <?= Yii::t('AgoraloParticipationModule.base', '{n, plural, =0{ends today} =1{1 day left} other{# days left}}', ['n' => $action->daysLeft()]) ?>
            </small>
        <?php elseif ($action->stage === Action::STAGE_EVALUATION): ?>
            <small class="text-muted"><?= Yii::t('AgoraloParticipationModule.base', 'The consultation ended on {end}. Comments are closed.', ['end' => Action::display($action->consultation_end)]) ?></small>
        <?php endif; ?>
    </p>

    <?php if ($action->stage === Action::STAGE_REJECTED && ($action->isAuthor() || $action->canReview())): ?>
        <div class="alert alert-danger agoralo-action-rejection">
            <strong><?= Html::encode($action->getAttributeLabel('rejection_reason')) ?>:</strong>
            <?= $text($action->rejection_reason) ?>
        </div>
    <?php elseif ($action->stage === Action::STAGE_SUBMITTED): ?>
        <div class="alert alert-info"><?= Yii::t('AgoraloParticipationModule.base', 'This proposal waits for review. Only you and the administrators can see it.') ?></div>
    <?php endif; ?>

    <?php if (!$detail): ?>
        <p><strong><?= Html::encode($action->getAttributeLabel('problem')) ?>:</strong> <?= Html::encode(mb_strimwidth((string) $action->problem, 0, 300, '…')) ?></p>
        <p><?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Open the action'), $action->getUrl()) ?></p>
    <?php else: ?>
        <?php if ($action->coordinator !== null): ?>
            <p><strong><?= Html::encode($action->getAttributeLabel('coordinator_user_id')) ?>:</strong>
                <?= Html::a(Html::encode($action->coordinator->displayName), $action->coordinator->getUrl()) ?></p>
        <?php endif; ?>

        <dl class="agoralo-action-fields">
            <?php foreach (array_merge(Action::REQUIRED_FIELDS, Action::OPTIONAL_FIELDS) as $field): ?>
                <?php if ($field === 'title' || $action->$field === null || $action->$field === ''): continue; endif; ?>
                <dt><?= Html::encode($action->getAttributeLabel($field)) ?></dt>
                <dd><?= $field === 'estimated_cost'
                        ? Html::encode(Yii::$app->formatter->asInteger($action->estimated_cost) . ' €')
                        : $text($action->$field) ?></dd>
            <?php endforeach; ?>
        </dl>

        <?php if ($action->isInConsultation() || $action->stage === Action::STAGE_EVALUATION): ?>
            <?php $rules = trim((string) $module->getSettingValue('consultationRules')); ?>
            <?php if ($rules !== ''): ?>
                <div class="card card-body bg-light agoralo-consultation-rules">
                    <strong><?= Yii::t('AgoraloParticipationModule.base', 'Participation rules') ?></strong>
                    <?= RichText::output($rules) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    <?php endif; ?>
</div>
