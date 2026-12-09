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

class LogClear extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'log-clear');
        $this->setDescription('Clear admin log entries');
        $this->addOption(Option::Create(null, 'older-than', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Delete entries older than N days'));
        $this->addOption(Option::Create('m', 'module', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Delete only entries for this source/module'));
        $this->addOption(Option::Create(null, 'all')
            ->setDescription('Delete ALL log entries'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $olderThan = $this->getOption('older-than')->getValue();
        $module = $this->getOption('module')->getValue();
        $all = $this->getOption('all')->getValue();

        if (!$all && !$olderThan && !$module) {
            throw new \RuntimeException("Specify --all, --older-than <days>, or --module <name>");
        }

        $sql = 'DELETE FROM ' . CMS_DB_PREFIX . 'adminlog';
        $where = [];
        $params = [];

        if ($olderThan) {
            $cutoff = time() - ((int)$olderThan * 86400);
            $where[] = 'timestamp < ?';
            $params[] = $cutoff;
        }
        if ($module) {
            $where[] = 'item_name = ?';
            $params[] = $module;
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        // Count first
        $countSql = str_replace('DELETE FROM', 'SELECT COUNT(*) FROM', $sql);
        $count = (int)$db->GetOne($countSql, $params);

        if ($count === 0) {
            echo "No matching log entries to delete\n";
            return;
        }

        $db->Execute($sql, $params);
        echo "Deleted $count log entries\n";
    }
}
