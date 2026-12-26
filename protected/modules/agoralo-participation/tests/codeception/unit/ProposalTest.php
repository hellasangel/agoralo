<?php

namespace humhub\modules\agoralo\participation\tests\codeception\unit;

use humhub\modules\agoralo\participation\controllers\ReviewController;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ProposalForm;
use humhub\modules\agoralo\participation\models\forms\RejectForm;
use humhub\modules\agoralo\participation\notifications\ProposalReviewed;
use humhub\modules\agoralo\participation\services\ReviewService;
use humhub\modules\content\models\Content;
use humhub\modules\notification\models\Notification;
use humhub\modules\stream\models\ContentContainerStreamQuery;

require_once __DIR__ . '/ActionTestCase.php';

/**
 * F-04 Action proposal.
 */
class ProposalTest extends ActionTestCase
{
    public function testF04AC1SubmittedProposalIsHiddenFromOthers()
    {
        $action = $this->submitted();

        $this->assertSame(Action::STAGE_SUBMITTED, $action->stage);
        $this->assertSame(Content::STATE_DRAFT, (int) $action->content->state);
        $this->assertSame(Content::VISIBILITY_PRIVATE, (int) $action->content->visibility);

        // In the review queue of the space, as "Submitted"
        $queue = ReviewController::queueQuery([$this->pillar->id])->all();
        $this->assertSame([$action->id], array_map(fn($a) => $a->id, $queue));

        // Author, space admin and platform admin may open it; nobody else
        $this->assertTrue($action->canOpen($this->user('User2')));
        $this->assertTrue($action->canOpen($this->user('User1')));
        $this->assertTrue($action->canOpen($this->user('Admin')));
        $this->assertFalse($action->canOpen($this->user('User3')));

        // Not in the stream of another user, not viewable through the generic content check
        $this->becomeUser('User3');
        $this->assertFalse($action->content->canView());
        $ids = array_map(fn($c) => $c->id, (new ContentContainerStreamQuery(['container' => $this->pillar, 'limit' => 100]))->all());
        $this->assertNotContains($action->content->id, $ids);

        // Not found by the search
        $this->assertFalse(Content::find()->where(['content.id' => $action->content->id, 'content.state' => Content::STATE_PUBLISHED])->exists());
    }

    public function testF04AC2RejectionReasonIsShownToTheAuthor()
    {
        $action = $this->submitted();
        $this->becomeUser('User1');

        $form = new RejectForm(['reason' => 'too short']);
        $this->assertFalse($form->validate(), 'a reason under 10 characters is refused');

        $result = (new ReviewService())->reject($action, $this->user('User1'), 'Outside the scope of this pillar.');
        $this->assertSame(ReviewService::RESULT_OK, $result);

        $action = Action::findOne(['id' => $action->id]);
        $this->assertSame(Action::STAGE_REJECTED, $action->stage);
        $this->assertSame('Outside the scope of this pillar.', $action->rejection_reason);
        $this->assertTrue($action->canOpen($this->user('User2')));
        $this->assertFalse($action->canOpen($this->user('User3')));
        $this->assertSame(Content::STATE_DRAFT, (int) $action->content->state);
        $this->assertFalse($action->canEditProposal($this->user('User2')), 'no edits after rejection');
    }

    public function testF04AC3MissingProposedSolutionSavesNothing()
    {
        $count = Action::find()->count();
        $this->becomeUser('User2');

        foreach (['', "   \n "] as $empty) {
            $form = new ProposalForm();
            $form->load(['ProposalForm' => ['pillar' => $this->pillar->guid], 'Action' => $this->validFields(['solution' => $empty])]);
            $this->assertFalse($form->save());
            $this->assertTrue($form->action->hasErrors('solution'));
        }
        $this->assertEquals($count, Action::find()->count());
    }

    public function testF04BR11AllRequiredFields()
    {
        $this->becomeUser('User2');
        $form = new ProposalForm();
        $form->load(['ProposalForm' => ['pillar' => ''], 'Action' => []]);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('pillar'));
        foreach (Action::REQUIRED_FIELDS as $field) {
            $this->assertTrue($form->action->hasErrors($field), $field);
        }
    }

    public function testF04EstimatedCostRejectsNegativeAndNonNumeric()
    {
        $this->becomeUser('User2');
        foreach (['-1', 'abc', '12.5'] as $value) {
            $form = new ProposalForm();
            $form->load(['ProposalForm' => ['pillar' => $this->pillar->guid], 'Action' => $this->validFields(['estimated_cost' => $value])]);
            $this->assertFalse($form->validate(), $value);
            $this->assertTrue($form->action->hasErrors('estimated_cost'), $value);
        }
        $form = $this->submit('User2', ['estimated_cost' => '1500']);
        $this->assertSame(1500, (int) Action::findOne($form->action->id)->estimated_cost);
    }

    public function testF04PillarMustBeAConfiguredSpace()
    {
        $this->becomeUser('User2');
        $form = new ProposalForm();
        $form->load(['ProposalForm' => ['pillar' => \humhub\modules\space\models\Space::findOne(1)->guid], 'Action' => $this->validFields()]);
        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('pillar'));
    }

    public function testF04DoubleSubmitCreatesOneAction()
    {
        $this->becomeUser('User2');
        $first = new ProposalForm();
        $first->issueToken();
        $token = $first->token;

        $post = ['ProposalForm' => ['pillar' => $this->pillar->guid, 'token' => $token], 'Action' => $this->validFields()];
        $form = new ProposalForm();
        $form->load($post);
        $this->assertTrue($form->checkToken());
        $this->assertNull($form->existingActionId);
        $this->assertTrue($form->save());

        $again = new ProposalForm();
        $again->load($post);
        $this->assertTrue($again->checkToken());
        $this->assertSame((int) $form->action->id, $again->existingActionId, 'the second submit points to the first Action');

        $unknown = new ProposalForm();
        $unknown->load(['ProposalForm' => ['token' => 'not-issued']]);
        $this->assertFalse($unknown->checkToken());
    }

    public function testF04SecondReviewGetsAlreadyReviewed()
    {
        $action = $this->submitted();
        $stale = Action::findOne(['id' => $action->id]);
        $service = new ReviewService();

        $this->becomeUser('User1');
        $this->assertSame(ReviewService::RESULT_OK, $service->approve($action, $this->user('User1'), $this->user('User1'), 21));
        $this->becomeUser('Admin');
        $this->assertSame(ReviewService::RESULT_ALREADY_REVIEWED, $service->reject($stale, $this->user('Admin'), 'Rejected a second time'));
        $this->assertSame(ReviewService::RESULT_ALREADY_REVIEWED, $service->approve($stale, $this->user('Admin'), $this->user('Admin'), 30));

        $action = Action::findOne(['id' => $action->id]);
        $this->assertSame(Action::STAGE_CONSULTATION, $action->stage);
        $this->assertNull($action->rejection_reason);
        $this->assertSame((int) $this->user('User1')->id, (int) $action->reviewed_by);
    }

    public function testF04ApprovalPublishesAndAssignsCoordinator()
    {
        $action = $this->submitted();
        $this->becomeUser('User1');
        (new ReviewService())->approve($action, $this->user('User1'), $this->user('User3'), 21);

        $action = Action::findOne(['id' => $action->id]);
        $this->assertSame(Content::STATE_PUBLISHED, (int) $action->content->state);
        $this->assertSame(Content::VISIBILITY_PUBLIC, (int) $action->content->visibility);
        $this->assertSame((int) $this->user('User3')->id, (int) $action->coordinator_user_id);
        $this->assertTrue($action->canOpen($this->user('User3')));
        $this->assertFalse($action->canEditProposal($this->user('User2')), 'OQ-03: no edits after approval');
    }

    public function testF04OnlyReviewersSeeTheQueue()
    {
        $this->submitted();
        $this->assertSame([], \humhub\modules\agoralo\participation\helpers\Pillars::reviewedSpaceIds($this->user('User2')));
        $this->assertSame([], \humhub\modules\agoralo\participation\helpers\Pillars::reviewedSpaceIds($this->user('User3')));
        $this->becomeUser('User1');
        $this->assertSame([4], \humhub\modules\agoralo\participation\helpers\Pillars::reviewedSpaceIds($this->user('User1')));
    }

    public function testF04DraftCannotBePublishedBypassingTheReview()
    {
        $action = $this->submitted();
        $this->becomeUser('User2');
        $this->assertFalse($action->content->getStateService()->publish());
        $action->content->refresh();
        $this->assertSame(Content::STATE_DRAFT, (int) $action->content->state);

        $action->content->visibility = Content::VISIBILITY_PUBLIC;
        $this->assertFalse($action->content->save());
    }

    public function testOQ02AuthorIsNotifiedOnApproveAndReject()
    {
        $approved = $this->submitted();
        $rejected = $this->submitted();
        $this->becomeUser('User1');
        (new ReviewService())->approve($approved, $this->user('User1'), $this->user('User1'), 21);
        (new ReviewService())->reject($rejected, $this->user('User1'), 'Not feasible in this form.');

        $count = Notification::find()->where([
            'class' => ProposalReviewed::class,
            'user_id' => $this->user('User2')->id,
            'source_class' => Action::class,
            'source_pk' => [$approved->id, $rejected->id],
        ])->count();
        $this->assertEquals(2, $count);
    }
}
