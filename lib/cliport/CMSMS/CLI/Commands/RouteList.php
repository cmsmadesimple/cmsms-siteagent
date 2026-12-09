<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;

class RouteList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'route-list');
        $this->setDescription('List custom routes');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only route patterns'));
        $this->addOption(Option::Create('m', 'module', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by module (key1)'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $brief = $this->getOption('brief')->getValue();
        $module_filter = $this->getOption('module')->getValue();

        $sql = 'SELECT term, key1, key2, key3, created FROM ' . CMS_DB_PREFIX . 'routes';
        $params = [];

        if ($module_filter) {
            $sql .= ' WHERE key1 = ?';
            $params[] = $module_filter;
        }
        $sql .= ' ORDER BY key1, term';

        $rows = $db->GetArray($sql, $params);
        if (empty($rows)) {
            echo "No routes found\n";
            return;
        }

        if ($brief) {
            foreach ($rows as $row) {
                echo $row['term'] . "\n";
            }
            return;
        }

        $fmt = "%-60s %-15s %-15s %-20s\n";
        echo sprintf($fmt, 'Route Pattern', 'Module', 'Key2', 'Created');
        echo sprintf($fmt, '-------------', '------', '----', '-------');
        foreach ($rows as $row) {
            $term = $row['term'];
            if (mb_strlen($term) > 60) $term = mb_substr($term, 0, 57) . '...';
            echo sprintf($fmt,
                $term,
                $row['key1'],
                $row['key2'] ?: '',
                $row['created'] ?: ''
            );
        }
    }
}
