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

class DesignList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'design-list');
        $this->setDescription('List all designs');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only design names'));
    }

    public function handle()
    {
        $designs = \CmsLayoutCollection::get_all(true);
        if (empty($designs)) return;

        if ($this->getOption('brief')->getValue()) {
            foreach ($designs as $design) {
                echo $design->get_name() . "\n";
            }
            return;
        }

        // Tabular output with ID, Name, Description
        $fmt = "%-6s %-30s %-60s\n";
        echo sprintf($fmt, 'ID', 'Name', 'Description');
        echo sprintf($fmt, '--', '----', '-----------');
        foreach ($designs as $design) {
            $desc = $design->get_description();
            if (strlen($desc) > 60) $desc = substr($desc, 0, 57) . '...';
            echo sprintf($fmt, $design->get_id(), $design->get_name(), $desc);
        }
    }
}
