<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;

class UdtList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'udt-list');
        $this->setDescription('List User Defined Tags');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only UDT names'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $brief = $this->getOption('brief')->getValue();

        $rows = $db->GetArray(
            'SELECT userplugin_id, userplugin_name, description, modified_date FROM ' . CMS_DB_PREFIX . 'userplugins ORDER BY userplugin_name'
        );

        if (empty($rows)) {
            echo "No User Defined Tags found\n";
            return;
        }

        if ($brief) {
            foreach ($rows as $row) {
                echo $row['userplugin_name'] . "\n";
            }
            return;
        }

        $fmt = "%-5s %-30s %-40s %-20s\n";
        echo sprintf($fmt, 'ID', 'Name', 'Description', 'Modified');
        echo sprintf($fmt, '--', '----', '-----------', '--------');
        foreach ($rows as $row) {
            $desc = $row['description'] ?: '';
            if (mb_strlen($desc) > 40) $desc = mb_substr($desc, 0, 37) . '...';
            echo sprintf($fmt,
                $row['userplugin_id'],
                $row['userplugin_name'],
                $desc,
                $row['modified_date'] ?: $row['create_date'] ?? ''
            );
        }
    }
}
