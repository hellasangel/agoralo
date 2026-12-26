<?php

namespace humhub\modules\agoralo\participation\tests\codeception\unit;

use DateInterval;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ApproveForm;
use humhub\modules\agoralo\participation\models\forms\ExtendForm;
use humhub\modules\agoralo\participation\services\ConsultationService;
use humhub\modules\comment\models\Comment;
use Yii;

require_once __DIR__ . '/ActionTestCase.php';

/**
 * F-05 Consultation.
 */
class ConsultationTest extends ActionTestCase
{
    public function testF05BR13DurationLimits()
    {
        $this->becomeUser('User1');
        foreach ([6 => false, 61 => false, 7 => true, 60 => true] as $days => $valid) {
            $form = new ApproveForm(['days' => (string) $days]);
            $this->assertSame($valid, $form->validate(), $days . ' days');
        }
    }

    public function testF05ApprovalWithoutDurationUsesTheDefault()
    {
        $this->becomeUser('User1');
        $form = new ApproveForm(['days' => '']);
        $this->assertTrue($form->validate());
        $this->assertSame(21, (int) $form->days);
        $this->assertSame((int) $this->user('User1')->id, (int) $form->getCoordinatorUser()->id, 'default coordinator = reviewer');
    }

    public function testF05ApprovalSetsStartAndEnd()
    {
        $action = $this->approved(10);
        $start = Action::fromDb($action->consultation_start);
        $end = Action::fromDb($action->consultation_end);
        $this->assertSame(10 * 86400, $end->getTimestamp() - $start->getTimestamp());
        $this->assertLessThan(60, abs(Action::now()->getTimestamp() - $start->getTimestamp()));
        $this->assertTrue($action->acceptsComments());
        $this->assertSame(10, $action->daysLeft());
    }

    public function testF05AC2ClosedConsultationRefusesComments()
    {
        $action = $this->approved();
        $this->becomeUser('User2');
        $comment = new Comment(['message' => 'Good idea', 'object_model' => Action::class, 'object_id' => $action->id]);
        $this->assertTrue($comment->save(), 'commenting works during the consultation');

        $this->expire($action);
        $this->assertSame(1, (new ConsultationService())->closeDue());

        $action = Action::findOne(['id' => $action->id]);
        $this->assertSame(Action::STAGE_EVALUATION, $action->stage);
        $this->assertSame('Under evaluation', Action::stageLabel($action->stage));
        $this->assertTrue($action->content->isLockedComments(), 'comment form hidden');
        $this->assertFalse(Yii::$app->getModule('comment')->canComment($action));

        $late = new Comment(['message' => 'Too late', 'object_model' => Action::class, 'object_id' => $action->id]);
        $this->assertFalse($late->save(), 'server rejects new comments');

        $existing = Comment::findOne(['id' => $comment->id]);
        $existing->message = 'Edited after the end';
        $this->assertFalse($existing->save(), 'existing comments cannot be edited after closing');
        $this->assertNotNull(Comment::findOne(['id' => $comment->id]), 'existing comments stay visible');
    }

    public function testF05CommentAfterTheEndIsRefusedBeforeTheJobRuns()
    {
        $action = $this->approved();
        $this->expire($action);
        $this->becomeUser('User2');
        $comment = new Comment(['message' => 'At the moment of closing', 'object_model' => Action::class, 'object_id' => $action->id]);
        $this->assertFalse($comment->save());
    }

    public function testF05CloseJobIsIdempotent()
    {
        $action = $this->approved();
        $this->expire($action);
        $service = new ConsultationService();
        $this->assertSame(1, $service->closeDue());
        $this->assertSame(0, $service->closeDue());
        $this->assertSame(Action::STAGE_EVALUATION, Action::findOne(['id' => $action->id])->stage);
    }

    public function testF05CloseJobLeavesRunningConsultationsAlone()
    {
        $action = $this->approved();
        $this->assertSame(0, (new ConsultationService())->closeDue());
        $this->assertSame(Action::STAGE_CONSULTATION, Action::findOne(['id' => $action->id])->stage);
    }

    public function testF05EXTExtensionRules()
    {
        $action = $this->approved(21);
        $this->becomeUser('User1');
        $end = Action::fromDb($action->consultation_end)->setTimezone(ExtendForm::userTimeZone());
        $start = Action::fromDb($action->consultation_start)->setTimezone(ExtendForm::userTimeZone());

        $earlier = new ExtendForm($action, ['endDate' => $end->sub(new DateInterval('P1D'))->format('d/m/Y')]);
        $this->assertFalse($earlier->validate(), 'earlier than the current end');

        $tooLong = new ExtendForm($action, ['endDate' => $start->add(new DateInterval('P61D'))->format('d/m/Y')]);
        $this->assertFalse($tooLong->validate(), 'beyond the 60-day maximum');

        $invalid = new ExtendForm($action, ['endDate' => '31/02/2027']);
        $this->assertFalse($invalid->validate(), 'not a date');

        $atMax = new ExtendForm($action, ['endDate' => $start->add(new DateInterval('P60D'))->format('d/m/Y')]);
        $this->assertTrue($atMax->save(), json_encode($atMax->getErrors()));
        $action = Action::findOne(['id' => $action->id]);
        $this->assertSame(
            60 * 86400,
            Action::fromDb($action->consultation_end)->getTimestamp() - Action::fromDb($action->consultation_start)->getTimestamp(),
        );
    }

    public function testF05OnlyCoordinatorAndAdminsCanExtend()
    {
        $action = $this->approved();
        $this->assertTrue($action->canExtend($this->user('User1')), 'coordinator / space admin');
        $this->assertTrue($action->canExtend($this->user('Admin')));
        $this->assertFalse($action->canExtend($this->user('User2')));
        $this->assertFalse($action->canExtend($this->user('User3')));

        $this->expire($action);
        (new ConsultationService())->closeDue();
        $this->assertFalse(Action::findOne(['id' => $action->id])->canExtend($this->user('User1')), 'no extension after the close');
    }

    private function expire(Action $action): void
    {
        Action::updateAll(
            ['consultation_end' => Action::toDb(Action::now()->sub(new DateInterval('PT1M')))],
            ['id' => $action->id],
        );
        $action->refresh();
    }
}
