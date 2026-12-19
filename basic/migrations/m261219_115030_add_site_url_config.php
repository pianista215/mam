<?php

use yii\db\Migration;

/**
 * Adds the site_url setting: public base URL of the site, used to build absolute links
 * in emails sent from console commands (e.g. the year in review email).
 */
class m261219_115030_add_site_url_config extends Migration
{
    public function up()
    {
        $this->insert('config', ['key' => 'site_url', 'value' => '']);
    }

    public function down()
    {
        $this->delete('config', ['key' => 'site_url']);
    }
}
