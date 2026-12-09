<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleActivate extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-activate' );
        $this->setDescription('Activate a module');
        $this->addOperand( new Operand( 'module', Operand::REQUIRED ) );
    }

    public function handle()
    {
        $module = $this->getOperand('module')->getValue();
        $db = $this->getDb();
        $config = \cms_config::get_instance();
        $prefix = $config['db_prefix'];

        // Check installed status from DB directly (avoid cache issues)
        $row = $db->GetRow('SELECT module_name, active FROM '.$prefix.'modules WHERE module_name = ?', [$module]);
        if (!$row) {
            throw new \RuntimeException("Module '$module' not found or not installed");
        }
        if ($row['active']) {
            echo "Module '$module' is already active.\n";
            return;
        }

        $db->Execute('UPDATE '.$prefix.'modules SET active = 1 WHERE module_name = ?', [$module]);
    }
}