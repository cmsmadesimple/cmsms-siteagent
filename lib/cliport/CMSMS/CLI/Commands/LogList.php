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

class LogList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'log-list');
        $this->setDescription('List admin log entries');
        $this->addOption(Option::Create(null, 'limit', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Number of entries to show (default: 50)'));
        $this->addOption(Option::Create('m', 'source', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by source/item_name (e.g. Core, Module, MeetSimple)'));
        $this->addOption(Option::Create('u', 'user', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by user_id'));
        $this->addOption(Option::Create('s', 'search', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Search action text (LIKE %pattern%)'));
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Brief output: timestamp and action only'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $limit = (int)($this->getOption('limit')->getValue() ?: 50);
        $module = $this->getOption('source')->getValue();
        $user = $this->getOption('user')->getValue();
        $search = $this->getOption('search')->getValue();
        $brief = $this->getOption('brief')->getValue();

        $sql = 'SELECT * FROM ' . CMS_DB_PREFIX . 'adminlog';
        $where = [];
        $params = [];

        if ($module) {
            $where[] = 'item_name = ?';
            $params[] = $module;
        }
        if ($user) {
            $where[] = 'user_id = ?';
            $params[] = (int)$user;
        }
        if ($search) {
            $where[] = 'action LIKE ?';
            $params[] = '%' . $search . '%';
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY timestamp DESC LIMIT ' . $limit;

        $rows = $db->GetArray($sql, $params);
        if (empty($rows)) {
            echo "No log entries found\n";
            return;
        }

        if ($brief) {
            foreach ($rows as $row) {
                $time = date('Y-m-d H:i:s', $row['timestamp']);
                echo "$time  {$row['action']}\n";
            }
            return;
        }

        $fmt = "%-20s %-8s %-15s %s\n";
        echo sprintf($fmt, 'Timestamp', 'User', 'Source', 'Action');
        echo sprintf($fmt, '---------', '----', '------', '------');
        foreach ($rows as $row) {
            $time = date('Y-m-d H:i:s', $row['timestamp']);
            $action = $row['action'];
            if (mb_strlen($action) > 80) $action = mb_substr($action, 0, 77) . '...';
            echo sprintf($fmt,
                $time,
                $row['user_id'],
                $row['item_name'],
                $action
            );
        }
    }
}
