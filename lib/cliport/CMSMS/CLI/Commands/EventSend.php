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

class EventSend extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'event-send');
        $this->setDescription('Send (trigger) a system or module event');
        $this->addOperand(new Operand('event', Operand::REQUIRED));
        $this->addOption(Option::Create('p', 'param', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Event parameter in key=value format (repeatable via multiple -p)'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $event_spec = $this->getOperand('event')->getValue();

        // Parse originator::event_name format
        $parts = explode('::', $event_spec, 2);
        if (count($parts) != 2) {
            throw new \RuntimeException("Event must be in Originator::EventName format (e.g. Core::ContentEditPost)");
        }
        $originator = $parts[0];
        $event_name = $parts[1];

        // Verify event exists
        $exists = $db->GetOne(
            'SELECT event_id FROM ' . CMS_DB_PREFIX . 'events WHERE originator = ? AND event_name = ?',
            [$originator, $event_name]
        );
        if (!$exists) {
            throw new \RuntimeException("Event '$event_spec' not found");
        }

        // Parse parameters
        $params = [];
        // GetOpt v4 doesn't natively support repeatable options, so parse from raw args
        $raw_args = $_SERVER['argv'] ?? [];
        for ($i = 0; $i < count($raw_args); $i++) {
            if ($raw_args[$i] === '-p' || $raw_args[$i] === '--param') {
                if (isset($raw_args[$i + 1])) {
                    $pval = $raw_args[$i + 1];
                    $eq = strpos($pval, '=');
                    if ($eq !== false) {
                        $params[substr($pval, 0, $eq)] = substr($pval, $eq + 1);
                    }
                    $i++;
                }
            } elseif (strpos($raw_args[$i], '-p=') === 0 || strpos($raw_args[$i], '--param=') === 0) {
                $pval = substr($raw_args[$i], strpos($raw_args[$i], '=') + 1);
                $eq = strpos($pval, '=');
                if ($eq !== false) {
                    $params[substr($pval, 0, $eq)] = substr($pval, $eq + 1);
                }
            }
        }

        // Send the event
        \Events::SendEvent($originator, $event_name, $params);

        echo "Sent event $originator::$event_name";
        if (!empty($params)) {
            echo " with " . count($params) . " parameter(s)";
        }
        echo "\n";
    }
}
