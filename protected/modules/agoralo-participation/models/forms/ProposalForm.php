<?php

namespace humhub\modules\agoralo\participation\models\forms;

use humhub\modules\agoralo\participation\helpers\Pillars;
use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use Yii;
use yii\base\Model;
use yii\helpers\Url;

/**
 * F-04 proposal form: the pillar plus the Action fields (BR-11).
 * A one-time token makes a double submit create a single Action.
 */
class ProposalForm extends Model
{
    public const SESSION_TOKENS = 'agoralo-participation.proposalTokens';

    /** @var string|null guid of the pillar space */
    public $pillar;

    /** @var string|null one-time submission token */
    public $token;

    /** @var int|null content id of the post the proposal starts from */
    public $sourceContentId;

    public Action $action;

    /** @var int|null id of the Action already created with this token */
    public ?int $existingActionId = null;

    public function init()
    {
        parent::init();
        $this->action ??= new Action(['scenario' => 'proposal']);
        $this->action->scenario = 'proposal';
    }

    public function rules()
    {
        return [
            [['pillar'], 'required'],
            [['pillar'], 'in', 'range' => array_keys($this->getPillarOptions()),
                'message' => Yii::t('AgoraloParticipationModule.base', 'Choose one of the listed pillars.')],
            [['token'], 'string', 'max' => 64],
            [['sourceContentId'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'pillar' => Yii::t('AgoraloParticipationModule.base', 'Pillar'),
        ];
    }

    /** @return array<string, string> guid => space name */
    public function getPillarOptions(): array
    {
        $options = [];
        foreach (Pillars::forUser() as $guid => $space) {
            $options[$guid] = $space->name;
        }

        return $options;
    }

    public function getPillarSpace(): ?Space
    {
        return Pillars::forUser()[$this->pillar] ?? null;
    }

    public function load($data, $formName = null)
    {
        $own = parent::load($data, $formName);
        $fields = $this->action->load($data);

        return $own || $fields;
    }

    public function validate($attributeNames = null, $clearErrors = true)
    {
        $own = parent::validate($attributeNames, $clearErrors);
        $fields = $this->action->validate();

        return $own && $fields;
    }

    /**
     * Prefills the form from a post in a pillar space ("Propose an action from this post").
     */
    public function prefillFromContent(Content $content): bool
    {
        $space = $content->container;
        if (!$space instanceof Space || !$content->canView() || !$content->getStateService()->isPublished()
            || !isset($this->getPillarOptions()[$space->guid])) {
            return false;
        }
        $this->sourceContentId = $content->id;
        $this->pillar = $space->guid;
        $this->action->description = Yii::t('AgoraloParticipationModule.base', 'Proposal started from the post: {url}', [
            'url' => Url::to(['/content/perma', 'id' => $content->id], true),
        ]);

        return true;
    }

    public function issueToken(): void
    {
        $this->token = Yii::$app->security->generateRandomString(32);
        $tokens = Yii::$app->session->get(self::SESSION_TOKENS, []);
        $tokens[$this->token] = 0;
        Yii::$app->session->set(self::SESSION_TOKENS, array_slice($tokens, -20, null, true));
    }

    /**
     * @return bool false when the token is unknown (expired form)
     */
    public function checkToken(): bool
    {
        $tokens = Yii::$app->session->get(self::SESSION_TOKENS, []);
        if (empty($this->token) || !array_key_exists($this->token, $tokens)) {
            return false;
        }
        $this->existingActionId = $tokens[$this->token] ?: null;

        return true;
    }

    private function markTokenUsed(int $actionId): void
    {
        $tokens = Yii::$app->session->get(self::SESSION_TOKENS, []);
        $tokens[$this->token] = $actionId;
        Yii::$app->session->set(self::SESSION_TOKENS, $tokens);
    }

    public function save(array $fileGuids = []): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $space = $this->getPillarSpace();
        $action = new Action($space, Content::VISIBILITY_PRIVATE, ['scenario' => 'proposal']);
        $action->setAttributes($this->action->getAttributes(array_merge(Action::REQUIRED_FIELDS, Action::OPTIONAL_FIELDS)), false);
        $action->stage = Action::STAGE_SUBMITTED;
        $action->content->state = Content::STATE_DRAFT;
        if ($this->sourceContentId && Content::find()->where(['id' => $this->sourceContentId])->exists()) {
            $action->source_content_id = (int) $this->sourceContentId;
        }
        if (!$action->save()) {
            $this->action->addErrors($action->getErrors());
            return false;
        }
        if (!empty($fileGuids)) {
            $action->fileManager->attach($fileGuids);
        }
        $this->action = $action;
        if ($this->token) {
            $this->markTokenUsed((int) $action->id);
        }

        return true;
    }
}
