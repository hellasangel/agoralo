<?php

namespace humhub\modules\agoralo\participation\widgets;

use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\content\widgets\LockCommentsLink;
use humhub\modules\content\widgets\MoveContentLink;
use humhub\modules\content\widgets\PublishDraftLink;
use humhub\modules\content\widgets\ScheduleLink;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\content\widgets\stream\WallStreamModuleEntryWidget;
use humhub\modules\content\widgets\VisibilityLink;
use humhub\modules\ui\menu\MenuLink;
use Yii;
use yii\helpers\Url;

/**
 * Stream entry of an action proposal: summary in streams, all fields on the action page.
 *
 * @property Action $model
 */
class WallEntry extends WallStreamModuleEntryWidget
{
    /**
     * Generic content controls that would bypass the review (publish a draft, change visibility,
     * schedule, move) or the consultation rules (comment locking) are not offered.
     */
    private const HIDDEN_CONTROLS = [
        PublishDraftLink::class, VisibilityLink::class, ScheduleLink::class,
        MoveContentLink::class, LockCommentsLink::class,
    ];

    protected function getTitle()
    {
        return $this->model->title;
    }

    protected function renderContent()
    {
        return $this->render('wallEntry', [
            'action' => $this->model,
            'detail' => $this->renderOptions->isViewContext(WallStreamEntryOptions::VIEW_CONTEXT_DETAIL),
        ]);
    }

    public function getControlsMenuEntries()
    {
        $entries = array_values(array_filter(
            parent::getControlsMenuEntries(),
            fn($entry) => !(is_array($entry) && in_array($entry[0], self::HIDDEN_CONTROLS, true)),
        ));

        $action = $this->model;
        $container = $action->content->container;

        if ($action->canEditProposal()) {
            $entries[] = new MenuLink([
                'label' => Yii::t('AgoraloParticipationModule.base', 'Edit'),
                'url' => $container->createUrl('/agoralo-participation/action/edit', ['id' => $action->id]),
                'icon' => 'pencil',
                'sortOrder' => 100,
            ]);
        }
        if ($action->stage === Action::STAGE_SUBMITTED && $action->canReview()) {
            $entries[] = new MenuLink([
                'label' => Yii::t('AgoraloParticipationModule.base', 'Approve'),
                'url' => Url::to(['/agoralo-participation/review/approve', 'id' => $action->id]),
                'icon' => 'check',
                'sortOrder' => 110,
            ]);
            $entries[] = new MenuLink([
                'label' => Yii::t('AgoraloParticipationModule.base', 'Reject'),
                'url' => Url::to(['/agoralo-participation/review/reject', 'id' => $action->id]),
                'icon' => 'times',
                'sortOrder' => 120,
            ]);
        }
        if ($action->canExtend()) {
            $entries[] = new MenuLink([
                'label' => Yii::t('AgoraloParticipationModule.base', 'Extend consultation'),
                'url' => $container->createUrl('/agoralo-participation/action/extend', ['id' => $action->id]),
                'icon' => 'clock-o',
                'sortOrder' => 130,
            ]);
        }

        return $entries;
    }
}
