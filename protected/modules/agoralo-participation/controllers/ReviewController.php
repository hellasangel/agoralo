<?php

namespace humhub\modules\agoralo\participation\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\agoralo\participation\helpers\Pillars;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ApproveForm;
use humhub\modules\agoralo\participation\models\forms\RejectForm;
use humhub\modules\agoralo\participation\services\ReviewService;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * F-04 review queue: "Proposals to review", oldest first. Space admins see the proposals of
 * their pillar spaces, platform admins all.
 */
class ReviewController extends Controller
{
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($space = null)
    {
        $spaceIds = Pillars::reviewedSpaceIds(Yii::$app->user->getIdentity());
        if ($space !== null) {
            $selected = array_filter(Pillars::forUser(), fn($s) => $s->guid === $space);
            $selectedIds = array_map(fn($s) => (int) $s->id, $selected);
            $spaceIds = array_values(array_intersect($spaceIds, $selectedIds));
        }
        if (empty($spaceIds) && $space === null) {
            throw new ForbiddenHttpException();
        }

        $proposals = self::queueQuery($spaceIds)->all();

        return $this->render('index', ['proposals' => $proposals]);
    }

    /**
     * Submitted proposals of the given spaces, oldest first.
     */
    public static function queueQuery(array $spaceIds)
    {
        $containerIds = Space::find()->select('contentcontainer_id')->where(['id' => $spaceIds ?: [0]])->column();

        return Action::find()
            ->joinWith('content')
            ->where(['agoralo_participation_action.stage' => Action::STAGE_SUBMITTED])
            ->andWhere(['content.contentcontainer_id' => $containerIds ?: [0]])
            ->andWhere(['!=', 'content.state', Content::STATE_DELETED])
            ->orderBy(['content.created_at' => SORT_ASC, 'agoralo_participation_action.id' => SORT_ASC]);
    }

    public function actionApprove($id)
    {
        $action = $this->findForReview($id);
        $form = new ApproveForm();

        if ($action->stage === Action::STAGE_SUBMITTED && $form->load(Yii::$app->request->post()) && $form->validate()) {
            $result = (new ReviewService())->approve($action, Yii::$app->user->getIdentity(), $form->getCoordinatorUser(), (int) $form->days);
            $this->flashResult($result, Yii::t('AgoraloParticipationModule.base', 'The proposal has been approved. The consultation has started.'));
            return $this->redirect($action->getUrl());
        }
        if ($action->stage !== Action::STAGE_SUBMITTED) {
            $this->flashResult(ReviewService::RESULT_ALREADY_REVIEWED, '');
            return $this->redirect($action->getUrl());
        }

        return $this->render('approve', ['action' => $action, 'form' => $form]);
    }

    public function actionReject($id)
    {
        $action = $this->findForReview($id);
        $form = new RejectForm();

        if ($action->stage === Action::STAGE_SUBMITTED && $form->load(Yii::$app->request->post()) && $form->validate()) {
            $result = (new ReviewService())->reject($action, Yii::$app->user->getIdentity(), $form->reason);
            $this->flashResult($result, Yii::t('AgoraloParticipationModule.base', 'The proposal has been rejected.'));
            return $this->redirect($action->getUrl());
        }
        if ($action->stage !== Action::STAGE_SUBMITTED) {
            $this->flashResult(ReviewService::RESULT_ALREADY_REVIEWED, '');
            return $this->redirect($action->getUrl());
        }

        return $this->render('reject', ['action' => $action, 'form' => $form]);
    }

    private function flashResult(string $result, string $success): void
    {
        if ($result === ReviewService::RESULT_OK) {
            $this->view->success($success);
        } else {
            $this->view->warn(Yii::t('AgoraloParticipationModule.base', 'This proposal has already been reviewed.'));
        }
    }

    private function findForReview($id): Action
    {
        $action = Action::findOne(['id' => (int) $id]);
        if ($action === null || $action->content->getStateService()->isDeleted()) {
            throw new NotFoundHttpException();
        }
        if (!$action->canReview()) {
            throw new ForbiddenHttpException();
        }

        return $action;
    }
}
