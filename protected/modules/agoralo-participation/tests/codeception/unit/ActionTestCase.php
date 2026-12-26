<?php

namespace humhub\modules\agoralo\participation\tests\codeception\unit;

use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ProposalForm;
use humhub\modules\agoralo\participation\services\ReviewService;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * Fixture roles in Space 4 (the pillar): Admin = platform admin, User1 = space admin,
 * User2 = member (author), User3 = not a member.
 */
abstract class ActionTestCase extends HumHubDbTestCase
{
    protected Space $pillar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pillar = Space::findOne(4);
        $this->pillar->moduleManager->enable('agoralo-participation');
        Yii::$app->getModule('agoralo-participation')->settings->set('actionSpaceGuids', json_encode([$this->pillar->guid]));
    }

    protected function validFields(array $override = []): array
    {
        return array_merge([
            'title' => 'Clean the beach',
            'problem' => 'Plastic waste on the beach',
            'area' => 'Old town',
            'description' => 'Volunteers clean the beach every month.',
            'solution' => 'Monthly clean-up with bins and bags.',
        ], $override);
    }

    protected function submit(string $userName = 'User2', array $fields = []): ProposalForm
    {
        $this->becomeUser($userName);
        $form = new ProposalForm();
        $form->load(['ProposalForm' => ['pillar' => $this->pillar->guid], 'Action' => $this->validFields($fields)]);
        $this->assertTrue($form->save(), json_encode([$form->getErrors(), $form->action->getErrors()]));

        return $form;
    }

    protected function submitted(): Action
    {
        return Action::findOne(['id' => $this->submit()->action->id]);
    }

    protected function approved(int $days = 21): Action
    {
        $action = $this->submitted();
        $this->becomeUser('User1');
        $result = (new ReviewService())->approve($action, User::findOne(['username' => 'User1']), User::findOne(['username' => 'User1']), $days);
        $this->assertSame(ReviewService::RESULT_OK, $result);

        return Action::findOne(['id' => $action->id]);
    }

    protected function user(string $name): User
    {
        return User::findOne(['username' => $name]);
    }
}
