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

class ModuleUpgrade extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'module-upgrade');
        $this->setDescription('Upgrade a module');
        $this->addOperand(new Operand('module', Operand::REQUIRED));
    }

    public function handle()
    {
        $module_name = $this->getOperand('module')->getValue();
        $cms_root = $this->getApp()->get_cms_root();

        // Check module directory exists
        $module_dir = $cms_root . '/modules/' . $module_name;
        if (!is_dir($module_dir)) {
            throw new \RuntimeException("Module '$module_name' not found in modules directory");
        }

        $modops = \ModuleOperations::get_instance();
        $info = $modops->GetAllModuleInfo();

        // Must be installed
        if (!isset($info[$module_name]) || $info[$module_name]['status'] !== 'installed') {
            throw new \RuntimeException("Module '$module_name' is not installed");
        }

        $installed_version = $info[$module_name]['version'];

        // Perform upgrade (ModuleOperations handles force-loading internally)
        $result = $modops->UpgradeModule($module_name);
        if (!is_array($result) || !isset($result[0])) {
            $result = [false, 'Module upgrade failed'];
        }

        if ($result[0] == false) {
            $msg = $result[1] ?? 'Unknown upgrade error';
            throw new \RuntimeException($msg);
        }

        // Check if version actually changed
        $mod = $modops->get_module_instance($module_name, '', true);
        $new_version = $mod ? $mod->GetVersion() : $installed_version;

        if (version_compare($installed_version, $new_version) >= 0) {
            echo "Module '$module_name' is already at version $installed_version.\n";
        } else {
            echo "Module '$module_name' upgraded from $installed_version to $new_version.\n";
        }
    }
}
