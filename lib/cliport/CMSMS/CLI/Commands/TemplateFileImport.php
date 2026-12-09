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

class TemplateFileImport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'template-file-import');
        $this->setDescription('Import template(s) from file-based assets/templates/ back into database');
        $this->addOperand(new Operand('name', Operand::OPTIONAL));
        $this->addOption(Option::Create('a', 'all')
            ->setDescription('Import all templates that have files on disk'));
        $this->addOption(Option::Create('k', 'keep')
            ->setDescription('Keep the file on disk after import (default: delete)'));
    }

    public function handle()
    {
        // SiteAgent: the original handle() reads and writes template files. Disabled on a web request.
        // SiteAgentDeployment implements template-file-export and template-file-import itself.
        throw new \RuntimeException('Handled by SiteAgentDeployment');
    }
}
