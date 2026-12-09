<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class PrefSet extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'pref-set');
        $this->setDescription('Set a site preference value');
        $this->addOperand(new Operand('name', Operand::REQUIRED));
        $this->addOperand(new Operand('value', Operand::REQUIRED));
    }

    public function handle()
    {
        $db = $this->getDb();
        $name = $this->getOperand('name')->getValue();
        $value = $this->getOperand('value')->getValue();

        $now = $db->DbTimeStamp(time());

        // Check if preference exists
        $exists = $db->GetOne(
            'SELECT sitepref_name FROM ' . CMS_DB_PREFIX . 'siteprefs WHERE sitepref_name = ?',
            [$name]
        );

        if ($exists) {
            $db->Execute(
                'UPDATE ' . CMS_DB_PREFIX . 'siteprefs SET sitepref_value = ?, modified_date = ' . $now . ' WHERE sitepref_name = ?',
                [$value, $name]
            );
            echo "Updated preference '$name'\n";
        } else {
            $db->Execute(
                'INSERT INTO ' . CMS_DB_PREFIX . 'siteprefs (sitepref_name, sitepref_value, create_date, modified_date) VALUES (?, ?, ' . $now . ', ' . $now . ')',
                [$name, $value]
            );
            echo "Created preference '$name'\n";
        }
    }
}
