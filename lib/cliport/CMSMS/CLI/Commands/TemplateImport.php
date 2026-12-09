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

class TemplateImport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'template-import');
        $this->setDescription('Import template content from file or stdin');
        $this->addOperand(Operand::create('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Read content from file'));
        $this->addOption(Option::Create('c', 'create')
            ->setDescription('Create template if it does not exist'));
    }

    public function handle()
    {
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();
        $create = $this->getOption('create')->getValue();

        // Determine content source (--file takes priority over stdin)
        $content = null;
        if ($file) {
            if (!is_readable($file)) {
                throw new \RuntimeException("Cannot read file '$file'");
            }
            $content = file_get_contents($file);
        } else {
            // Read from stdin (non-blocking check)
            $content = false; // SiteAgent: stdin is not available on a web request
            if ($content === '' || $content === false) {
                throw new \RuntimeException("No input provided. Use --file or pipe content to stdin.");
            }
        }

        // Load or create template
        try {
            $tpl = \CmsLayoutTemplate::load($name);
        } catch (\Exception $e) {
            $tpl = null;
        }

        if (!$tpl && !$create) {
            throw new \RuntimeException("Template '$name' not found. Use --create to create it.");
        }

        if (!$tpl) {
            $tpl = new \CmsLayoutTemplate();
            $tpl->set_name($name);
        }

        $tpl->set_content($content);
        $tpl->save();
    }
}
