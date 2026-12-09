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

class RouteAdd extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'route-add');
        $this->setDescription('Add a static route');
        $this->addOperand(new Operand('pattern', Operand::REQUIRED));
        $this->addOperand(new Operand('module', Operand::REQUIRED));
        $this->addOption(Option::Create(null, 'key2', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Optional key2 value'));
        $this->addOption(Option::Create(null, 'key3', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Optional key3 value'));
        $this->addOption(Option::Create(null, 'absolute')
            ->setDescription('Treat pattern as absolute string (not regex)'));
    }

    public function handle()
    {
        $pattern = $this->getOperand('pattern')->getValue();
        $moduleName = $this->getOperand('module')->getValue();
        $key2 = $this->getOption('key2')->getValue() ?: '';
        $key3 = $this->getOption('key3')->getValue() ?: '';
        $absolute = $this->getOption('absolute')->getValue();

        // Verify module exists
        $mod = \cms_utils::get_module($moduleName);
        if (!$mod) {
            throw new \RuntimeException("Module '$moduleName' not found or not loaded");
        }

        $route = new \CmsRoute($pattern, $moduleName, null, (bool)$absolute, $key2, $key3);

        if (\cms_route_manager::route_exists($route, true)) {
            throw new \RuntimeException("Route '$pattern' already exists");
        }

        $result = \cms_route_manager::add_static($route);
        if (!$result) {
            throw new \RuntimeException("Failed to add route");
        }

        echo "Added route '$pattern' for module '$moduleName'\n";
    }
}
