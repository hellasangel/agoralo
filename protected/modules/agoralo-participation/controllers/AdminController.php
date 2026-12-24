<?php

namespace humhub\modules\agoralo\participation\controllers;

use humhub\modules\admin\components\Controller;
use humhub\modules\agoralo\participation\models\SettingsForm;
use Yii;

/**
 * Module settings (Administration › Modules › Agoralo Participation › Configure).
 * Access: platform admins with the "Manage settings" permission (default of the admin controller).
 */
class AdminController extends Controller
{
    public function actionIndex()
    {
        $model = new SettingsForm();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->view->saved();
            return $this->redirect(['index']);
        }

        return $this->render('index', ['model' => $model]);
    }
}
