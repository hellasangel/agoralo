<?php

namespace humhub\modules\agoralo\participation\services;

use DateInterval;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\notifications\ProposalReviewed;
use humhub\modules\content\models\Content;
use humhub\modules\content\services\ContentSearchService;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;

/**
 * F-04 review: approve (starts the consultation, F-05) or reject a submitted proposal.
 * The stage change is a conditional update, so of two concurrent reviews only the first wins.
 */
class ReviewService
{
    public const RESULT_OK = 'ok';
    public const RESULT_ALREADY_REVIEWED = 'already_reviewed';

    public function approve(Action $action, User $reviewer, User $coordinator, int $days): string
    {
        $now = Action::now();
        $start = Action::toDb($now);
        $end = Action::toDb($now->add(new DateInterval('P' . $days . 'D')));

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $changed = Action::updateAll([
                'stage' => Action::STAGE_CONSULTATION,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $start,
                'coordinator_user_id' => $coordinator->id,
                'consultation_start' => $start,
                'consultation_end' => $end,
                'rejection_reason' => null,
            ], ['id' => $action->id, 'stage' => Action::STAGE_SUBMITTED]);

            if ($changed === 0) {
                $transaction->rollBack();
                return self::RESULT_ALREADY_REVIEWED;
            }

            $action->refresh();
            $content = $action->content;
            Action::$stateChangeAllowed = true;
            try {
                $content->visibility = Content::VISIBILITY_PUBLIC;
                $content->locked_comments = 0;
                $content->getStateService()->publish();
                // Content::beforeSave() may force private visibility when the reviewer is not a
                // member allowed to create public content; the proposal must be visible to
                // everyone who can see the space.
                $space = $action->getSpace();
                if ($space !== null && (int) $space->visibility !== Space::VISIBILITY_NONE
                    && (int) $content->visibility !== Content::VISIBILITY_PUBLIC) {
                    $content->updateAttributes(['visibility' => Content::VISIBILITY_PUBLIC]);
                    (new ContentSearchService($content))->update();
                }
            } finally {
                Action::$stateChangeAllowed = false;
            }
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        $this->notifyAuthor($action, $reviewer);

        return self::RESULT_OK;
    }

    public function reject(Action $action, User $reviewer, string $reason): string
    {
        $changed = Action::updateAll([
            'stage' => Action::STAGE_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => Action::toDb(Action::now()),
            'rejection_reason' => $reason,
        ], ['id' => $action->id, 'stage' => Action::STAGE_SUBMITTED]);

        if ($changed === 0) {
            return self::RESULT_ALREADY_REVIEWED;
        }
        $action->refresh();
        $this->notifyAuthor($action, $reviewer);

        return self::RESULT_OK;
    }

    /** OQ-02: one notification to the author on approval or rejection. */
    private function notifyAuthor(Action $action, User $reviewer): void
    {
        $author = User::findOne(['id' => $action->content->created_by]);
        if ($author === null || (int) $author->id === (int) $reviewer->id) {
            return;
        }
        ProposalReviewed::instance()->from($reviewer)->about($action)->send($author);
    }
}
