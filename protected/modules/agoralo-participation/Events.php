<?php

namespace humhub\modules\agoralo\participation;

use humhub\modules\agoralo\participation\controllers\ReviewController;
use humhub\modules\agoralo\participation\helpers\Pillars;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\services\ConsultationService;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use Yii;
use yii\base\ActionEvent;
use yii\base\ModelEvent;
use yii\helpers\Url;

/**
 * Event handlers of the module. Wiring lives in config.php.
 */
class Events
{
    /**
     * Pillar spaces: "Propose an action" for registered users, "Proposals to review" for reviewers.
     */
    public static function onSpaceMenuInit($event)
    {
        /** @var Space $space */
        $space = $event->sender->space;
        if (Yii::$app->user->isGuest || !$space instanceof Space || !Pillars::isPillar($space)) {
            return;
        }

        $event->sender->addEntry(new MenuLink([
            'id' => 'agoralo-propose-action',
            'label' => Yii::t('AgoraloParticipationModule.base', 'Propose an action'),
            'url' => Url::to(['/agoralo-participation/action/create', 'pillar' => $space->guid]),
            'icon' => 'lightbulb-o',
            'sortOrder' => 200,
        ]));

        if (Action::canReviewIn($space)) {
            $count = (int) ReviewController::queueQuery([$space->id])->count();
            $event->sender->addEntry(new MenuLink([
                'id' => 'agoralo-review-proposals',
                'label' => Yii::t('AgoraloParticipationModule.base', 'Proposals to review') . ($count ? ' (' . $count . ')' : ''),
                'url' => Url::to(['/agoralo-participation/review/index', 'space' => $space->guid]),
                'icon' => 'check-square-o',
                'sortOrder' => 210,
            ]));
        }
    }

    /**
     * Platform admins: the review queue of all pillar spaces.
     */
    public static function onAdminMenuInit($event)
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->isAdmin()) {
            return;
        }
        $event->sender->addEntry(new MenuLink([
            'id' => 'agoralo-review-proposals',
            'label' => Yii::t('AgoraloParticipationModule.base', 'Proposals to review'),
            'url' => Url::to(['/agoralo-participation/review/index']),
            'icon' => 'check-square-o',
            'sortOrder' => 650,
            'isActive' => Yii::$app->controller?->module?->id === 'agoralo-participation'
                && Yii::$app->controller->id === 'review',
        ]));
    }

    /**
     * "Propose an action from this post" on posts in pillar spaces.
     */
    public static function onWallEntryControlsInit($event)
    {
        $record = $event->sender->object;
        if (Yii::$app->user->isGuest || !$record instanceof Post) {
            return;
        }
        $space = $record->content->container;
        if (!$space instanceof Space || !Pillars::isPillar($space) || !$record->content->getStateService()->isPublished()) {
            return;
        }
        $event->sender->addEntry(new MenuLink([
            'label' => Yii::t('AgoraloParticipationModule.base', 'Propose an action from this post'),
            'url' => Url::to(['/agoralo-participation/action/create', 'source' => $record->content->id]),
            'icon' => 'lightbulb-o',
            'sortOrder' => 380,
        ]));
    }

    /**
     * F-05: close due consultations on every cron run (the cron runs every minute).
     */
    public static function onCronBeforeAction(ActionEvent $event)
    {
        if ($event->action->id !== 'run') {
            return;
        }
        try {
            (new ConsultationService())->closeDue();
        } catch (\Throwable $e) {
            Yii::error($e, 'agoralo-participation');
        }
    }

    /**
     * F-05: comments on an action are accepted only during its consultation and before its end
     * (server time); existing comments cannot be edited after the close.
     */
    public static function onCommentBeforeSave(ModelEvent $event)
    {
        /** @var Comment $comment */
        $comment = $event->sender;
        $content = $comment->content;
        if (!$content instanceof Content || $content->object_model !== Action::class) {
            return;
        }
        $action = $content->getModel();
        if ($action instanceof Action && !$action->acceptsComments()) {
            $comment->addError('message', Yii::t('AgoraloParticipationModule.base', 'The consultation has ended. Comments are closed.'));
            $event->isValid = false;
        }
    }

    /**
     * F-04: a proposal under review stays a private draft. Generic content actions (publish
     * draft, change visibility, schedule) must not bypass the review.
     */
    public static function onContentBeforeUpdate(ModelEvent $event)
    {
        /** @var Content $content */
        $content = $event->sender;
        if ($content->object_model !== Action::class || Action::$stateChangeAllowed) {
            return;
        }
        $action = Action::findOne(['id' => $content->object_id]);
        if ($action === null || !$action->isUnderReview()) {
            return;
        }
        $state = (int) $content->state;
        if (in_array($state, [Content::STATE_PUBLISHED, Content::STATE_SCHEDULED], true)
            || (int) $content->visibility === Content::VISIBILITY_PUBLIC) {
            $event->isValid = false;
        }
    }
}
