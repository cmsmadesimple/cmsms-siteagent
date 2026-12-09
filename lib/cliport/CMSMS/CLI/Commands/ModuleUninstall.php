<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\CmsUtils;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleUninstall extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'module-uninstall');
        $this->setDescription('Uninstall a module (keeps files on disk)');
        $this->addOperand(new Operand('module', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'force')
            ->setDescription('Force uninstall even if other modules depend on this one'));
    }

    public function handle()
    {
        $module_name = $this->getOperand('module')->getValue();
        $force = $this->getOption('force')->getValue();

        $modops = \ModuleOperations::get_instance();
        $info = $modops->GetInstalledModuleInfo();

        if (!isset($info[$module_name])) {
            throw new \RuntimeException("Module '$module_name' is not installed");
        }

        $mod_info = $info[$module_name];
        if ($mod_info['status'] !== 'installed') {
            throw new \RuntimeException("Module '$module_name' is not installed");
        }

        // Check for dependent modules
        if (!$force) {
            $depends = CmsUtils::get_module_dependants($module_name);
            if (count($depends)) {
                $list = implode(', ', $depends);
                throw new \RuntimeException("Cannot uninstall '$module_name': other modules depend on it ($list). Use --force to override.");
            }
        }

        // Deactivate first if active
        if (!empty($mod_info['active'])) {
            $modops->ActivateModule($module_name, FALSE);
        }

        // Uninstall the module (removes from DB, keeps files)
        $result = $modops->UninstallModule($module_name);
        if (is_array($result) && !$result[0]) {
            throw new \RuntimeException("Failed to uninstall '$module_name': " . ($result[1] ?? 'unknown error'));
        }

        echo "Module '$module_name' uninstalled (files kept).\n";
    }
}
