<?php

namespace humhub\modules\agoralo\participation\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\agoralo\participation\models\forms\ExtendForm;
use humhub\modules\agoralo\participation\models\forms\ProposalForm;
use humhub\modules\agoralo\participation\services\ConsultationService;
use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\models\Content;
use humhub\modules\content\widgets\stream\StreamEntryOptions;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\space\models\Space;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * F-04 proposal form (global route, pillar chosen in the form) and the action page with the
 * consultation (F-05) in the pillar space.
 */
class ActionController extends ContentContainerController
{
    public $requireContainer = false;

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY => ['create', 'edit', 'extend']],
        ];
    }

    public function actionCreate($pillar = null, $source = null)
    {
        $form = new ProposalForm();

        if (Yii::$app->request->isPost) {
            $form->load(Yii::$app->request->post());
            if (!$form->checkToken()) {
                $this->view->error(Yii::t('AgoraloParticipationModule.base', 'The form has expired. Please check your entries and submit again.'));
                $form->issueToken();
                return $this->render('create', ['form' => $form]);
            }
            if ($form->existingActionId !== null && ($existing = Action::findOne(['id' => $form->existingActionId])) !== null) {
                return $this->redirect($existing->getUrl());
            }
            if ($form->save((array) Yii::$app->request->post('fileList', []))) {
                $this->view->success(Yii::t('AgoraloParticipationModule.base', 'Your proposal has been submitted. It will be visible to others after review.'));
                return $this->redirect($form->action->getUrl());
            }

            return $this->render('create', ['form' => $form]);
        }

        if ($source !== null && ($content = Content::findOne(['id' => (int) $source])) !== null) {
            $form->prefillFromContent($content);
        }
        if ($pillar !== null && isset($form->getPillarOptions()[$pillar])) {
            $form->pillar = $pillar;
        }
        $form->issueToken();

        return $this->render('create', ['form' => $form]);
    }

    public function actionEdit($id)
    {
        $action = $this->findAction($id);
        if (!$action->canEditProposal()) {
            throw new ForbiddenHttpException(Yii::t('AgoraloParticipationModule.base', 'The proposal can no longer be changed.'));
        }
        $action->scenario = 'proposal';

        if ($action->load(Yii::$app->request->post()) && $action->save()) {
            $action->fileManager->attach((array) Yii::$app->request->post('fileList', []));
            $this->view->saved();
            return $this->redirect($action->getUrl());
        }

        return $this->render('edit', ['action' => $action]);
    }

    public function actionView($id)
    {
        $action = $this->findAction($id);
        (new ConsultationService())->closeIfDue($action);

        $this->view->setPageTitle($action->title);

        return $this->render('view', [
            'action' => $action,
            'contentContainer' => $this->contentContainer,
            'renderOptions' => new StreamEntryOptions(['viewContext' => WallStreamEntryOptions::VIEW_CONTEXT_DETAIL]),
        ]);
    }

    public function actionExtend($id)
    {
        $action = $this->findAction($id);
        (new ConsultationService())->closeIfDue($action);
        if (!$action->canExtend()) {
            throw new ForbiddenHttpException();
        }

        $form = new ExtendForm($action);
        if ($form->load(Yii::$app->request->post()) && $form->save()) {
            $this->view->saved();
            return $this->redirect($action->getUrl());
        }

        return $this->render('extend', ['action' => $action, 'form' => $form]);
    }

    /**
     * Proposals under review answer 404 to everyone except the author and the reviewers.
     */
    private function findAction($id): Action
    {
        if (!$this->contentContainer instanceof Space) {
            throw new NotFoundHttpException();
        }
        $action = Action::find()
            ->contentContainer($this->contentContainer)
            ->andWhere(['agoralo_participation_action.id' => (int) $id])
            ->one();

        if ($action === null || !$action->canOpen()) {
            throw new NotFoundHttpException(Yii::t('AgoraloParticipationModule.base', 'The action could not be found.'));
        }

        return $action;
    }
}
