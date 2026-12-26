<?php

namespace humhub\modules\agoralo\participation\models;

use DateTimeImmutable;
use DateTimeZone;
use humhub\modules\agoralo\participation\widgets\WallEntry;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;

/**
 * An action proposal in a pillar space (F-04) and its consultation (F-05).
 * The pillar is the space of the content. Attachments are the files of the content.
 *
 * While the stage is `submitted` or `rejected` the content is a private draft:
 * only the author and the reviewers (see Action::canReview()) can open it.
 *
 * @property int $id
 * @property string $title
 * @property string $problem
 * @property string $area
 * @property string $description
 * @property string $solution
 * @property string|null $beneficiaries
 * @property int|null $estimated_cost
 * @property string|null $required_means
 * @property string|null $timeline
 * @property string|null $partners
 * @property string $stage
 * @property string|null $rejection_reason
 * @property int|null $reviewed_by
 * @property string|null $reviewed_at
 * @property int|null $coordinator_user_id
 * @property string|null $consultation_start
 * @property string|null $consultation_end
 * @property int|null $source_content_id
 *
 * @property-read User|null $coordinator
 */
class Action extends ContentActiveRecord
{
    public const STAGE_SUBMITTED = 'submitted';
    public const STAGE_REJECTED = 'rejected';
    public const STAGE_CONSULTATION = 'consultation';
    public const STAGE_EVALUATION = 'evaluation';
    public const STAGE_VOTING = 'voting';
    public const STAGE_APPROVED = 'approved';
    public const STAGE_NOT_APPROVED = 'not_approved';
    public const STAGE_NO_DECISION = 'no_decision';

    public const STAGES = [
        self::STAGE_SUBMITTED, self::STAGE_REJECTED, self::STAGE_CONSULTATION, self::STAGE_EVALUATION,
        self::STAGE_VOTING, self::STAGE_APPROVED, self::STAGE_NOT_APPROVED, self::STAGE_NO_DECISION,
    ];

    /** Fields of the proposal form (BR-11 required ones first). */
    public const REQUIRED_FIELDS = ['title', 'problem', 'area', 'description', 'solution'];
    public const OPTIONAL_FIELDS = ['beneficiaries', 'estimated_cost', 'required_means', 'timeline', 'partners'];

    public const DB_DATETIME = 'Y-m-d H:i:s';

    public $wallEntryClass = WallEntry::class;

    public $moduleId = 'agoralo-participation';

    public $autoAddToWall = true;

    /**
     * Set by the review and consultation services while they change the state or visibility of
     * the content. Any other change of a draft proposal to published/public is refused (Events).
     */
    public static bool $stateChangeAllowed = false;

    public static function tableName()
    {
        return 'agoralo_participation_action';
    }

    public function rules()
    {
        return [
            [self::REQUIRED_FIELDS, 'trim'],
            [self::REQUIRED_FIELDS, 'required'],
            [['title', 'area'], 'string', 'max' => 255],
            [['problem', 'description', 'solution', 'beneficiaries', 'required_means', 'timeline', 'partners'], 'string', 'max' => 20000],
            [['beneficiaries', 'required_means', 'timeline', 'partners'], 'trim'],
            [['estimated_cost'], 'trim'],
            [['estimated_cost'], 'default', 'value' => null],
            [['estimated_cost'], 'integer', 'min' => 0, 'max' => 4294967295],
            [['stage'], 'in', 'range' => self::STAGES],
        ];
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios['proposal'] = array_merge(self::REQUIRED_FIELDS, self::OPTIONAL_FIELDS);

        return $scenarios;
    }

    public function attributeLabels()
    {
        return [
            'title' => Yii::t('AgoraloParticipationModule.base', 'Title'),
            'problem' => Yii::t('AgoraloParticipationModule.base', 'Problem it solves'),
            'area' => Yii::t('AgoraloParticipationModule.base', 'Area'),
            'description' => Yii::t('AgoraloParticipationModule.base', 'Description'),
            'solution' => Yii::t('AgoraloParticipationModule.base', 'Proposed solution'),
            'beneficiaries' => Yii::t('AgoraloParticipationModule.base', 'Beneficiaries'),
            'estimated_cost' => Yii::t('AgoraloParticipationModule.base', 'Estimated cost (EUR)'),
            'required_means' => Yii::t('AgoraloParticipationModule.base', 'Required means'),
            'timeline' => Yii::t('AgoraloParticipationModule.base', 'Timeline'),
            'partners' => Yii::t('AgoraloParticipationModule.base', 'Possible partners'),
            'stage' => Yii::t('AgoraloParticipationModule.base', 'Stage'),
            'rejection_reason' => Yii::t('AgoraloParticipationModule.base', 'Reason for rejection'),
            'coordinator_user_id' => Yii::t('AgoraloParticipationModule.base', 'Coordinator'),
        ];
    }

    public static function stageLabel(string $stage): string
    {
        return match ($stage) {
            self::STAGE_SUBMITTED => Yii::t('AgoraloParticipationModule.base', 'Submitted'),
            self::STAGE_REJECTED => Yii::t('AgoraloParticipationModule.base', 'Rejected'),
            self::STAGE_CONSULTATION => Yii::t('AgoraloParticipationModule.base', 'In consultation'),
            self::STAGE_EVALUATION => Yii::t('AgoraloParticipationModule.base', 'Under evaluation'),
            self::STAGE_VOTING => Yii::t('AgoraloParticipationModule.base', 'In voting'),
            self::STAGE_APPROVED => Yii::t('AgoraloParticipationModule.base', 'Approved'),
            self::STAGE_NOT_APPROVED => Yii::t('AgoraloParticipationModule.base', 'Not approved'),
            self::STAGE_NO_DECISION => Yii::t('AgoraloParticipationModule.base', 'No decision'),
            default => $stage,
        };
    }

    public function getContentName()
    {
        return Yii::t('AgoraloParticipationModule.base', 'Action proposal');
    }

    public function getContentDescription()
    {
        return $this->title;
    }

    public function getIcon()
    {
        return 'lightbulb-o';
    }

    public function getSearchAttributes()
    {
        $attributes = [];
        foreach (array_merge(self::REQUIRED_FIELDS, self::OPTIONAL_FIELDS) as $field) {
            $attributes[$field] = (string) $this->$field;
        }

        return $attributes;
    }

    public function getUrl()
    {
        return $this->content->container->createUrl('/agoralo-participation/action/view', ['id' => $this->id]);
    }

    public function getCoordinator()
    {
        return $this->hasOne(User::class, ['id' => 'coordinator_user_id']);
    }

    public function getSpace(): ?Space
    {
        $container = $this->content->container;

        return $container instanceof Space ? $container : null;
    }

    public function isUnderReview(): bool
    {
        return in_array($this->stage, [self::STAGE_SUBMITTED, self::STAGE_REJECTED], true);
    }

    public function isInConsultation(): bool
    {
        return $this->stage === self::STAGE_CONSULTATION;
    }

    /**
     * Platform admins and admins of the pillar space review proposals.
     */
    public static function canReviewIn(?Space $space, ?User $user = null): bool
    {
        $user ??= Yii::$app->user->isGuest ? null : Yii::$app->user->getIdentity();
        if ($user === null || $space === null) {
            return false;
        }

        return $user->isSystemAdmin() || $space->isAdmin($user->id);
    }

    public function canReview(?User $user = null): bool
    {
        return self::canReviewIn($this->getSpace(), $user);
    }

    public function isAuthor(?User $user = null): bool
    {
        $user ??= Yii::$app->user->isGuest ? null : Yii::$app->user->getIdentity();

        return $user !== null && (int) $this->content->created_by === (int) $user->id;
    }

    /**
     * Who may open the proposal page. Proposals under review: author and reviewers only.
     */
    public function canOpen(?User $user = null): bool
    {
        if ($this->content->getStateService()->isDeleted()) {
            return false;
        }
        if ($this->isUnderReview()) {
            return $this->isAuthor($user) || $this->canReview($user);
        }

        return $this->content->canView($user);
    }

    /**
     * The author may change the proposal only while it waits for review (OQ-03: no edits after
     * approval or rejection).
     */
    public function canEditProposal(?User $user = null): bool
    {
        return $this->stage === self::STAGE_SUBMITTED && $this->isAuthor($user);
    }

    public function canExtend(?User $user = null): bool
    {
        $user ??= Yii::$app->user->isGuest ? null : Yii::$app->user->getIdentity();
        if ($user === null || !$this->isInConsultation()) {
            return false;
        }

        return (int) $this->coordinator_user_id === (int) $user->id || $this->canReview($user);
    }

    /**
     * Comments are accepted only during the consultation and before its end (server time).
     */
    public function acceptsComments(?DateTimeImmutable $now = null): bool
    {
        if (!$this->isInConsultation() || $this->consultation_end === null) {
            return false;
        }
        $now ??= self::now();

        return $now < self::fromDb($this->consultation_end);
    }

    public function daysLeft(?DateTimeImmutable $now = null): ?int
    {
        if (!$this->isInConsultation() || $this->consultation_end === null) {
            return null;
        }
        $now ??= self::now();
        $seconds = self::fromDb($this->consultation_end)->getTimestamp() - $now->getTimestamp();

        return max(0, (int) ceil($seconds / 86400));
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /** Database values are UTC. */
    public static function fromDb(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value, new DateTimeZone('UTC'));
    }

    /** A UTC database value shown in the user's time zone as DD/MM/YYYY (HH:MM). */
    public static function display(?string $value, bool $withTime = true): string
    {
        if (empty($value)) {
            return '';
        }

        return Yii::$app->formatter->asDatetime(self::fromDb($value), $withTime ? 'php:d/m/Y H:i' : 'php:d/m/Y');
    }

    public static function toDb(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format(self::DB_DATETIME);
    }

    /**
     * Proposals under review must stay private drafts.
     */
    public function beforeSave($insert)
    {
        if ($insert) {
            $this->stage ??= self::STAGE_SUBMITTED;
        }
        if ($this->isUnderReview()) {
            $this->content->visibility = Content::VISIBILITY_PRIVATE;
            if ($insert) {
                $this->content->state = Content::STATE_DRAFT;
            }
        }

        return parent::beforeSave($insert);
    }
}
