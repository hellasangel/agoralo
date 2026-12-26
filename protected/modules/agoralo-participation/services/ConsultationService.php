<?php

namespace humhub\modules\agoralo\participation\services;

use DateTimeImmutable;
use humhub\modules\agoralo\participation\models\Action;
use Yii;

/**
 * F-05: extension and automatic close of consultations.
 */
class ConsultationService
{
    /**
     * Closes every consultation whose end has passed: stage → evaluation, comments locked.
     * Idempotent: a closed action is no longer selected.
     *
     * @return int number of closed actions
     */
    public function closeDue(?DateTimeImmutable $now = null): int
    {
        $now ??= Action::now();
        $closed = 0;
        $query = Action::find()
            ->where(['agoralo_participation_action.stage' => Action::STAGE_CONSULTATION])
            ->andWhere(['<=', 'agoralo_participation_action.consultation_end', Action::toDb($now)]);

        foreach ($query->each() as $action) {
            if ($this->close($action)) {
                $closed++;
            }
        }

        return $closed;
    }

    public function close(Action $action): bool
    {
        $changed = Action::updateAll(
            ['stage' => Action::STAGE_EVALUATION],
            ['id' => $action->id, 'stage' => Action::STAGE_CONSULTATION],
        );
        if ($changed === 0) {
            return false;
        }
        $action->refresh();
        $action->content->updateAttributes(['locked_comments' => 1]);
        Yii::info('Consultation closed for action ' . $action->id, 'agoralo-participation');

        return true;
    }

    /**
     * Closes the consultation of this action if its end has passed (used when the action is
     * opened, so the page is right even before the scheduled job runs).
     */
    public function closeIfDue(Action $action, ?DateTimeImmutable $now = null): void
    {
        if ($action->isInConsultation() && !$action->acceptsComments($now)) {
            $this->close($action);
        }
    }

    /**
     * Total duration from the start may not exceed the maximum; the new end must be later than
     * the current end and than now.
     *
     * @return string|null error message, null when the new end is valid
     */
    public function validateNewEnd(Action $action, DateTimeImmutable $newEnd, ?DateTimeImmutable $now = null): ?string
    {
        $now ??= Action::now();
        $maxDays = (int) Yii::$app->getModule('agoralo-participation')->getSettingValue('consultationMaxDays');
        $start = Action::fromDb($action->consultation_start);
        $currentEnd = Action::fromDb($action->consultation_end);

        if ($newEnd <= $currentEnd || $newEnd <= $now) {
            return Yii::t('AgoraloParticipationModule.base', 'The new end must be later than the current end.');
        }
        if ($newEnd->getTimestamp() - $start->getTimestamp() > $maxDays * 86400) {
            return Yii::t('AgoraloParticipationModule.base', 'The consultation may last at most {days} days from its start.', ['days' => $maxDays]);
        }

        return null;
    }

    public function extend(Action $action, DateTimeImmutable $newEnd): bool
    {
        $changed = Action::updateAll(
            ['consultation_end' => Action::toDb($newEnd)],
            ['id' => $action->id, 'stage' => Action::STAGE_CONSULTATION],
        );
        $action->refresh();

        return $changed > 0;
    }
}
