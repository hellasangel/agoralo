<?php

use humhub\helpers\Html;
use humhub\modules\agoralo\participation\models\Action;
use yii\helpers\Url;

/* @var $proposals Action[] */

$this->setPageTitle(Yii::t('AgoraloParticipationModule.base', 'Proposals to review'));
?>
<div class="container">
    <div class="panel panel-default agoralo-review-queue">
        <div class="panel-heading"><h1 class="h4"><?= Yii::t('AgoraloParticipationModule.base', 'Proposals to review') ?></h1></div>
        <div class="panel-body">
            <?php if (empty($proposals)): ?>
                <p class="text-muted"><?= Yii::t('AgoraloParticipationModule.base', 'There are no proposals waiting for review.') ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                        <tr>
                            <th><?= Yii::t('AgoraloParticipationModule.base', 'Submitted on') ?></th>
                            <th><?= Yii::t('AgoraloParticipationModule.base', 'Title') ?></th>
                            <th><?= Yii::t('AgoraloParticipationModule.base', 'Pillar') ?></th>
                            <th><?= Yii::t('AgoraloParticipationModule.base', 'Author') ?></th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($proposals as $action): ?>
                            <tr>
                                <td><?= Yii::$app->formatter->asDatetime($action->content->created_at, 'php:d/m/Y H:i') ?></td>
                                <td><?= Html::a(Html::encode($action->title), $action->getUrl()) ?>
                                    <span class="badge text-bg-warning"><?= Html::encode(Action::stageLabel($action->stage)) ?></span></td>
                                <td><?= Html::encode($action->getSpace()?->name) ?></td>
                                <td><?= Html::encode($action->content->createdBy?->displayName) ?></td>
                                <td class="text-nowrap">
                                    <?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Approve'), Url::to(['approve', 'id' => $action->id]), ['class' => 'btn btn-sm btn-primary']) ?>
                                    <?= Html::a(Yii::t('AgoraloParticipationModule.base', 'Reject'), Url::to(['reject', 'id' => $action->id]), ['class' => 'btn btn-sm btn-danger']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
