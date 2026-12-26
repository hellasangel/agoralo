<?php

use humhub\modules\agoralo\participation\models\Action;
use humhub\modules\content\widgets\stream\StreamEntryOptions;
use humhub\modules\content\widgets\stream\StreamEntryWidget;

/* @var $action Action */
/* @var $renderOptions StreamEntryOptions */
?>
<div class="agoralo-action-view">
    <?= StreamEntryWidget::renderStreamEntry($action, $renderOptions) ?>
</div>
