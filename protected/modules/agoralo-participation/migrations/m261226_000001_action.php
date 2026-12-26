<?php

use humhub\components\Migration;

/**
 * F-04 / F-05: action proposals (content type) with review and consultation data.
 */
class m261226_000001_action extends Migration
{
    public function safeUp()
    {
        $this->safeCreateTable('agoralo_participation_action', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'problem' => $this->text()->notNull(),
            'area' => $this->string(255)->notNull(),
            'description' => $this->text()->notNull(),
            'solution' => $this->text()->notNull(),
            'beneficiaries' => $this->text()->null(),
            'estimated_cost' => $this->integer()->unsigned()->null(),
            'required_means' => $this->text()->null(),
            'timeline' => $this->text()->null(),
            'partners' => $this->text()->null(),
            'stage' => $this->string(32)->notNull(),
            'rejection_reason' => $this->text()->null(),
            'reviewed_by' => $this->integer()->null(),
            'reviewed_at' => $this->dateTime()->null(),
            'coordinator_user_id' => $this->integer()->null(),
            'consultation_start' => $this->dateTime()->null(),
            'consultation_end' => $this->dateTime()->null(),
            'source_content_id' => $this->integer()->null(),
        ]);

        $this->safeCreateIndex('idx_agoralo_participation_action_stage', 'agoralo_participation_action', 'stage');
        $this->safeCreateIndex('idx_agoralo_participation_action_end', 'agoralo_participation_action', 'consultation_end');
        $this->safeAddForeignKey('fk_agoralo_participation_action_reviewer', 'agoralo_participation_action', 'reviewed_by', 'user', 'id', 'SET NULL', 'CASCADE');
        $this->safeAddForeignKey('fk_agoralo_participation_action_coordinator', 'agoralo_participation_action', 'coordinator_user_id', 'user', 'id', 'SET NULL', 'CASCADE');
        $this->safeAddForeignKey('fk_agoralo_participation_action_source', 'agoralo_participation_action', 'source_content_id', 'content', 'id', 'SET NULL', 'CASCADE');
    }

    public function safeDown()
    {
        $this->safeDropTable('agoralo_participation_action');
    }
}
