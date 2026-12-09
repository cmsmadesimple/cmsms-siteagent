<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;

class EventList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'event-list');
        $this->setDescription('List system and module events');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only event names'));
        $this->addOption(Option::Create('o', 'originator', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by originator (e.g. Core, News)'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $brief = $this->getOption('brief')->getValue();
        $originator = $this->getOption('originator')->getValue();

        $sql = 'SELECT e.event_id, e.originator, e.event_name, COUNT(h.handler_id) as handlers '
            . 'FROM ' . CMS_DB_PREFIX . 'events e '
            . 'LEFT JOIN ' . CMS_DB_PREFIX . 'event_handlers h ON h.event_id = e.event_id';

        $params = [];
        if ($originator) {
            $sql .= ' WHERE e.originator = ?';
            $params[] = $originator;
        }

        $sql .= ' GROUP BY e.event_id, e.originator, e.event_name ORDER BY e.originator, e.event_name';

        $rows = $db->GetArray($sql, $params);
        if (empty($rows)) {
            echo "No events found\n";
            return;
        }

        if ($brief) {
            foreach ($rows as $row) {
                echo $row['originator'] . '::' . $row['event_name'] . "\n";
            }
            return;
        }

        $fmt = "%-5s %-20s %-40s %-10s\n";
        echo sprintf($fmt, 'ID', 'Originator', 'Event', 'Handlers');
        echo sprintf($fmt, '--', '----------', '-----', '--------');
        foreach ($rows as $row) {
            echo sprintf($fmt,
                $row['event_id'],
                $row['originator'],
                $row['event_name'],
                $row['handlers']
            );
        }
    }
}
