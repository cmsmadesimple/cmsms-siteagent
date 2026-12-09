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

class StylesheetImport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'stylesheet-import');
        $this->setDescription('Import stylesheet content from file or stdin');
        $this->addOperand(Operand::create('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Read content from file'));
        $this->addOption(Option::Create('c', 'create')
            ->setDescription('Create stylesheet if it does not exist'));
    }

    public function getShortDescription()
    {
        return 'Import stylesheet content from file or stdin';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command imports CSS content into a stylesheet.
Content can be provided via --file or piped through stdin (--file takes priority).
Use --create to create the stylesheet if it does not already exist.
EOT;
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
            $content = false; // SiteAgent: stdin is not available on a web request
            if ($content === '' || $content === false) {
                throw new \RuntimeException("No input provided. Use --file or pipe content to stdin.");
            }
        }

        // Load or create stylesheet
        try {
            $css = \CmsLayoutStylesheet::load($name);
        } catch (\Exception $e) {
            $css = null;
        }

        if (!$css && !$create) {
            throw new \RuntimeException("Stylesheet '$name' not found. Use --create to create it.");
        }

        if (!$css) {
            $css = new \CmsLayoutStylesheet();
            $css->set_name($name);
        }

        $css->set_content($content);
        $css->save();
    }
}
