<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;

class GcbList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'gcb-list');
        $this->setDescription('List Global Content Blocks (Core::generic templates)');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only GCB names'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $brief = $this->getOption('brief')->getValue();

        // GCBs are templates of type __CORE__::generic
        $type_id = $db->GetOne(
            "SELECT id FROM " . CMS_DB_PREFIX . "layout_tpl_type WHERE originator = '__CORE__' AND name = 'generic'"
        );
        if (!$type_id) throw new \RuntimeException("Core::generic template type not found");

        $rows = $db->GetArray(
            'SELECT id, name, description, modified FROM ' . CMS_DB_PREFIX . 'layout_templates WHERE type_id = ? ORDER BY name',
            [$type_id]
        );

        if (empty($rows)) {
            echo "No Global Content Blocks found\n";
            return;
        }

        if ($brief) {
            foreach ($rows as $row) {
                echo $row['name'] . "\n";
            }
            return;
        }

        $fmt = "%-5s %-35s %-40s %-20s\n";
        echo sprintf($fmt, 'ID', 'Name', 'Description', 'Modified');
        echo sprintf($fmt, '--', '----', '-----------', '--------');
        foreach ($rows as $row) {
            $desc = $row['description'] ?: '';
            if (mb_strlen($desc) > 40) $desc = mb_substr($desc, 0, 37) . '...';
            $modified = $row['modified'] ? date('Y-m-d H:i', $row['modified']) : '';
            echo sprintf($fmt,
                $row['id'],
                $row['name'],
                $desc,
                $modified
            );
        }
    }
}
