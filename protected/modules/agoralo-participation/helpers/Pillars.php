<?php

namespace humhub\modules\agoralo\participation\helpers;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;

/**
 * Pillar spaces: spaces listed in the setting "Spaces for action proposals" in which the module
 * is enabled.
 */
class Pillars
{
    /**
     * @return Space[] pillar spaces the user can see, in the order of the setting
     */
    public static function forUser(?User $user = null): array
    {
        $guids = Yii::$app->getModule('agoralo-participation')->getSettingValue('actionSpaceGuids');
        if (empty($guids)) {
            return [];
        }
        $spaces = Space::find()->visible($user)->andWhere(['space.guid' => $guids])->indexBy('guid')->all();

        $result = [];
        foreach ($guids as $guid) {
            $space = $spaces[$guid] ?? null;
            if ($space !== null && $space->status == Space::STATUS_ENABLED
                && $space->moduleManager->isEnabled('agoralo-participation')) {
                $result[$guid] = $space;
            }
        }

        return $result;
    }

    public static function isPillar(Space $space): bool
    {
        $guids = Yii::$app->getModule('agoralo-participation')->getSettingValue('actionSpaceGuids');

        return in_array($space->guid, $guids, true) && $space->moduleManager->isEnabled('agoralo-participation');
    }

    /**
     * @return int[] ids of pillar spaces the user reviews (all for platform admins)
     */
    public static function reviewedSpaceIds(User $user): array
    {
        $ids = [];
        foreach (self::forUser($user) as $space) {
            if ($user->isSystemAdmin() || $space->isAdmin($user->id)) {
                $ids[] = (int) $space->id;
            }
        }

        return $ids;
    }
}
