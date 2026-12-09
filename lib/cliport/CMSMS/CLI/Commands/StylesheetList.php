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

class StylesheetList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'stylesheet-list');
        $this->setDescription('List all stylesheets');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only stylesheet names'));
        $this->addOption(Option::Create('D', 'design', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by design name'));
    }

    public function getShortDescription()
    {
        return 'List all stylesheets';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command will display a list of all stylesheets in the system.
Use --brief to output only stylesheet names.
Use --design to filter stylesheets by a specific design name.
EOT;
    }

    public function handle()
    {
        $design_name = $this->getOption('design')->getValue();
        $brief = $this->getOption('brief')->getValue();

        $stylesheet_ids = null;
        if ($design_name) {
            try {
                $design = \CmsLayoutCollection::load($design_name);
            } catch (\Exception $e) {
                $design = null;
            }
            if (!$design) {
                throw new \RuntimeException("Design '$design_name' not found");
            }
            $stylesheet_ids = $design->get_stylesheets();
        }

        $stylesheets = \CmsLayoutStylesheet::get_all();
        if ($stylesheet_ids !== null) {
            $stylesheets = array_filter($stylesheets, function($css) use ($stylesheet_ids) {
                return in_array($css->get_id(), $stylesheet_ids);
            });
        }

        if (empty($stylesheets)) return;

        if ($brief) {
            foreach ($stylesheets as $css) {
                echo $css->get_name() . "\n";
            }
            return;
        }

        $fmt = "%-6s %-40s %-20s\n";
        echo sprintf($fmt, 'ID', 'Name', 'Media Type');
        echo sprintf($fmt, '--', '----', '----------');
        foreach ($stylesheets as $css) {
            $media = implode(', ', $css->get_media_types() ?: []);
            echo sprintf($fmt, $css->get_id(), $css->get_name(), $media);
        }
    }
}
