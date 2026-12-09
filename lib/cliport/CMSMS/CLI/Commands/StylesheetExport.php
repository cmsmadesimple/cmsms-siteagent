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

class StylesheetExport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'stylesheet-export');
        $this->setDescription('Export a stylesheet to stdout or file');
        $this->addOperand(Operand::create('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Write output to file'));
    }

    public function getShortDescription()
    {
        return 'Export a stylesheet to stdout or file';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command exports the raw CSS content of a stylesheet.
By default the content is written to stdout. Use --file to write to a file instead.
EOT;
    }

    public function handle()
    {
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();

        try {
            $css = \CmsLayoutStylesheet::load($name);
        } catch (\Exception $e) {
            $css = null;
        }
        if (!$css) {
            throw new \RuntimeException("Stylesheet '$name' not found");
        }

        $content = $css->get_content();

        if ($file) {
            // SiteAgent: writing to a file is disabled on a web request.
            throw new \RuntimeException('Writing to a file is disabled in SiteAgent');
        } else {
            echo $content . "\n";
        }
    }
}
