<?php

use humhub\components\Migration;

class uninstall extends Migration
{
    public function up()
    {
        $this->safeDropTable('agoralo_participation_action');
    }

    public function down()
    {
        echo "uninstall does not support migration down.\n";
        return false;
    }
}
