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

class TemplateFileExport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'template-file-export');
        $this->setDescription('Export template(s) to file-based editing in assets/templates/');
        $this->addOperand(new Operand('name', Operand::OPTIONAL));
        $this->addOption(Option::Create('a', 'all')
            ->setDescription('Export all templates'));
        $this->addOption(Option::Create('t', 'type', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Export all templates of this type (e.g. __CORE__::page)'));
        $this->addOption(Option::Create('m', 'module', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Export all templates for a module (e.g. News)'));
        $this->addOption(Option::Create('D', 'design', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Export all templates in this design'));
    }

    public function handle()
    {
        // SiteAgent: the original handle() reads and writes template files. Disabled on a web request.
        // SiteAgentDeployment implements template-file-export and template-file-import itself.
        throw new \RuntimeException('Handled by SiteAgentDeployment');
    }
}
