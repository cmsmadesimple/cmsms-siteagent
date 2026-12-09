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

class GcbGet extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'gcb-get');
        $this->setDescription('Get the content of a Global Content Block');
        $this->addOperand(new Operand('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Write output to file'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();

        // GCBs are Core::generic templates
        $type_id = $db->GetOne(
            "SELECT id FROM " . CMS_DB_PREFIX . "layout_tpl_type WHERE originator = '__CORE__' AND name = 'generic'"
        );
        if (!$type_id) throw new \RuntimeException("Core::generic template type not found");

        $content = $db->GetOne(
            'SELECT content FROM ' . CMS_DB_PREFIX . 'layout_templates WHERE type_id = ? AND name = ?',
            [$type_id, $name]
        );
        if ($content === false || $content === null) {
            throw new \RuntimeException("GCB '$name' not found");
        }

        if ($file) {
            // SiteAgent: writing to a file is disabled on a web request.
            throw new \RuntimeException('Writing to a file is disabled in SiteAgent');
            echo "Exported GCB '$name' to $file\n";
        } else {
            echo $content;
            if (strlen($content) > 0 && substr($content, -1) !== "\n") {
                echo "\n";
            }
        }
    }
}
