<?php

namespace humhub\modules\agoralo\participation\tests\codeception\functional;

use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\services\ConsultationService;
use humhub\modules\space\models\Space;
use participation\FunctionalTester;
use PHPUnit\Framework\Assert;
use Yii;

/**
 * F-04 / F-05 through the web pages. Pillar = Space 4 (User1 = space admin, User2 = member).
 */
class ActionCest
{
    private const FIELDS = [
        'Action[title]' => 'Clean the beach',
        'Action[problem]' => 'Plastic waste on the beach',
        'Action[area]' => 'Old town',
        'Action[description]' => 'Volunteers clean the beach every month.',
        'Action[solution]' => 'Monthly clean-up with bins and bags.',
    ];

    public function _before(FunctionalTester $I)
    {
        $space = Space::findOne(4);
        $space->moduleManager->enable('agoralo-participation');
        Yii::$app->getModule('agoralo-participation')->settings->set('actionSpaceGuids', json_encode([$space->guid]));
    }

    /*
     * Note: $I->amOnSpace4() reloads the space fixtures, which removes the module state of the
     * space. The tests therefore open space routes with amOnRoute() and the cguid parameter.
     */
    private function propose(FunctionalTester $I, array $fields = self::FIELDS): void
    {
        $I->amOnRoute('/agoralo-participation/action/create');
        $I->seeResponseCodeIs(200);
        $I->submitForm('#agoralo-action-form', ['ProposalForm[pillar]' => Space::findOne(4)->guid] + $fields);
    }

    private function lastAction(): Action
    {
        return Action::find()->orderBy(['id' => SORT_DESC])->one();
    }

    public function testF04AC1SubmittedProposalIsHiddenFromOthers(FunctionalTester $I)
    {
        $I->amUser2();
        $this->propose($I);
        $I->seeInSource('Your proposal has been submitted');
        $I->see('Submitted');
        $action = $this->lastAction();
        $url = ['/agoralo-participation/action/view', 'id' => $action->id];

        $I->amUser1(true);
        $I->amOnRoute('/agoralo-participation/review/index', ['space' => Space::findOne(4)->guid]);
        $I->see('Proposals to review');
        $I->see('Clean the beach');
        $I->see('Submitted');

        $I->amUser3(true);
        $I->amOnRoute('/agoralo-participation/action/view', ['cguid' => Space::findOne(4)->guid, 'id' => $action->id]);
        $I->seeResponseCodeIs(404);
        $I->amOnRoute('/space/space/home', ['cguid' => Space::findOne(4)->guid]);
        $I->dontSee('Clean the beach');
        $I->amOnRoute('/agoralo-participation/review/index');
        $I->seeResponseCodeIs(403);
    }

    public function testF04AC2AuthorSeesTheRejectionReason(FunctionalTester $I)
    {
        $I->amUser2();
        $this->propose($I);
        $action = $this->lastAction();

        $I->amUser1(true);
        $I->amOnRoute('/agoralo-participation/review/reject', ['id' => $action->id]);
        $I->submitForm('#agoralo-reject-form', ['RejectForm[reason]' => 'Outside the scope of this pillar.']);
        $I->seeInSource('The proposal has been rejected.');

        $I->amUser2(true);
        $I->amOnRoute('/agoralo-participation/action/view', ['cguid' => Space::findOne(4)->guid, 'id' => $action->id]);
        $I->seeResponseCodeIs(200);
        $I->see('Rejected');
        $I->see('Outside the scope of this pillar.');
    }

    public function testF04AC3MissingProposedSolutionIsHighlighted(FunctionalTester $I)
    {
        $I->amUser2();
        $count = Action::find()->count();
        $this->propose($I, ['Action[solution]' => '   '] + self::FIELDS);
        $I->seeResponseCodeIs(200);
        $I->see('Proposed solution cannot be blank.');
        $I->seeElement('.field-action-solution.has-error, .field-action-solution .is-invalid, #action-solution.is-invalid');
        Assert::assertEquals($count, Action::find()->count());
    }

    public function testF04ApprovalStartsTheConsultation(FunctionalTester $I)
    {
        $I->amUser2();
        $this->propose($I);
        $action = $this->lastAction();

        $I->amUser1(true);
        $I->amOnRoute('/agoralo-participation/review/approve', ['id' => $action->id]);
        $I->submitForm('#agoralo-approve-form', ['ApproveForm[days]' => '6']);
        $I->see('Consultation duration (days) must be no less than 7.');
        $I->submitForm('#agoralo-approve-form', ['ApproveForm[days]' => '14']);
        $I->seeInSource('The consultation has started.');

        $I->amUser3(true);
        $I->amOnRoute('/agoralo-participation/action/view', ['cguid' => Space::findOne(4)->guid, 'id' => $action->id]);
        $I->seeResponseCodeIs(200);
        $I->see('In consultation');
        $I->see('14 days left');
    }

    public function testF05AC2ClosedConsultationShowsUnderEvaluation(FunctionalTester $I)
    {
        $I->amUser2();
        $this->propose($I);
        $action = $this->lastAction();
        $I->amUser1(true);
        $I->amOnRoute('/agoralo-participation/review/approve', ['id' => $action->id]);
        $I->submitForm('#agoralo-approve-form', []);

        $I->amUser2(true);
        $I->amOnRoute('/agoralo-participation/action/view', ['cguid' => Space::findOne(4)->guid, 'id' => $action->id]);
        $I->seeElement('.comment_create');

        Action::updateAll(['consultation_end' => Action::toDb(Action::now()->modify('-1 minute'))], ['id' => $action->id]);
        (new ConsultationService())->closeDue();

        $I->amOnRoute('/agoralo-participation/action/view', ['cguid' => Space::findOne(4)->guid, 'id' => $action->id]);
        $I->see('Under evaluation');
        $I->see('Comments are closed.');
        $I->dontSeeElement('.comment_create');
        $I->dontSee('Extend consultation');
    }
}
