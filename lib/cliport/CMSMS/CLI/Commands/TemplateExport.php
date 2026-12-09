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

class TemplateExport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'template-export');
        $this->setDescription('Export a template to stdout or file');
        $this->addOperand(Operand::create('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Write output to file'));
    }

    public function handle()
    {
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();

        try {
            $tpl = \CmsLayoutTemplate::load($name);
        } catch (\Exception $e) {
            $tpl = null;
        }
        if (!$tpl) {
            throw new \RuntimeException("Template '$name' not found");
        }

        $content = $tpl->get_content();

        if ($file) {
            // SiteAgent: writing to a file is disabled on a web request.
            throw new \RuntimeException('Writing to a file is disabled in SiteAgent');
        } else {
            echo $content . "\n";
        }
    }
}
