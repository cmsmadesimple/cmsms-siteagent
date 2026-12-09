<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;

class JobsList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'jobs-list');
        $this->setDescription('List CmsJobManager queued jobs');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only job names'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $brief = $this->getOption('brief')->getValue();

        $mod = \cms_utils::get_module('CmsJobManager');
        if (!$mod) throw new \RuntimeException("CmsJobManager module not available");

        $rows = $db->GetArray(
            'SELECT id, name, module, errors, start, recurs, created FROM ' . \CmsJobManager::table_name() . ' ORDER BY start ASC'
        );

        if (empty($rows)) {
            echo "No jobs in queue\n";
            return;
        }

        if ($brief) {
            foreach ($rows as $row) {
                echo $row['name'] . "\n";
            }
            return;
        }

        $now = time();
        $fmt = "%-5s %-30s %-20s %-6s %-8s %-20s\n";
        echo sprintf($fmt, 'ID', 'Name', 'Module', 'Errors', 'Status', 'Next Run');
        echo sprintf($fmt, '--', '----', '------', '------', '------', '--------');
        foreach ($rows as $row) {
            $start = (int)$row['start'];
            $status = ($start <= $now) ? 'READY' : 'WAITING';
            $next_run = date('Y-m-d H:i:s', $start);
            echo sprintf($fmt,
                $row['id'],
                $row['name'],
                $row['module'] ?: '(core)',
                $row['errors'],
                $status,
                $next_run
            );
        }

        // Show last processing time
        $last = (int) $mod->GetPreference('last_processing');
        if ($last) {
            echo "\nLast processed: " . date('Y-m-d H:i:s', $last) . " (" . ($now - $last) . "s ago)\n";
        }
    }
}
