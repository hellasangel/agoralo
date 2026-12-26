<?php

use humhub\commands\CronController;
use humhub\modules\admin\widgets\AdminMenu;
use humhub\modules\agoralo\participation\Events;
use humhub\modules\agoralo\participation\Module;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\Content;
use humhub\modules\content\widgets\WallEntryControls;
use humhub\modules\space\widgets\Menu as SpaceMenu;

return [
    'id' => 'agoralo-participation',
    'class' => Module::class,
    'namespace' => 'humhub\modules\agoralo\participation',
    'events' => [
        ['class' => SpaceMenu::class, 'event' => SpaceMenu::EVENT_INIT, 'callback' => [Events::class, 'onSpaceMenuInit']],
        ['class' => AdminMenu::class, 'event' => AdminMenu::EVENT_INIT, 'callback' => [Events::class, 'onAdminMenuInit']],
        ['class' => WallEntryControls::class, 'event' => WallEntryControls::EVENT_INIT, 'callback' => [Events::class, 'onWallEntryControlsInit']],
        ['class' => CronController::class, 'event' => CronController::EVENT_BEFORE_ACTION, 'callback' => [Events::class, 'onCronBeforeAction']],
        ['class' => Comment::class, 'event' => Comment::EVENT_BEFORE_INSERT, 'callback' => [Events::class, 'onCommentBeforeSave']],
        ['class' => Comment::class, 'event' => Comment::EVENT_BEFORE_UPDATE, 'callback' => [Events::class, 'onCommentBeforeSave']],
        ['class' => Content::class, 'event' => Content::EVENT_BEFORE_UPDATE, 'callback' => [Events::class, 'onContentBeforeUpdate']],
    ],
];
