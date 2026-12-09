<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\CmsUtils;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleDeactivate extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-deactivate' );
        $this->addOperand( Operand::create( 'module', Operand::REQUIRED ) );
        $this->addOption( Option::create('f','force')->setDescription('Force module deactivation, do not check dependencies') );
    }

    public function getShortDescription()
    {
        return 'Deactivate a module';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
Deactivating a module ensures that it will not, and cannot be instantiated by CMSMS.
But does not destroy any templates, preferences, or data that may be associated with a module.

WARNING:  Using the --force option to deactivate a module that has dependencies can break the operation of a website.
EOT;
    }

    public function handle()
    {
        $module = $this->getOperand('module')->getValue();
        $force = $this->getOption('force')->getValue();
        $db = $this->getDb();
        $config = \cms_config::get_instance();
        $prefix = $config['db_prefix'];

        $row = $db->GetRow('SELECT module_name, active FROM '.$prefix.'modules WHERE module_name = ?', [$module]);
        if (!$row) {
            throw new \RuntimeException("Module '$module' not found or not installed");
        }
        if (!$row['active']) {
            echo "Module '$module' is already inactive.\n";
            return;
        }

        if (!$force) {
            $depends = CmsUtils::get_module_dependants($module);
            if (count($depends)) {
                throw new \RuntimeException("Cannot deactivate $module. It has dependants: " . implode(', ', $depends));
            }
        }

        $db->Execute('UPDATE '.$prefix.'modules SET active = 0 WHERE module_name = ?', [$module]);
    }
}
