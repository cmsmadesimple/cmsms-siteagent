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

class PrefGet extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'pref-get');
        $this->setDescription('Get a site preference value');
        $this->addOperand(new Operand('name', Operand::OPTIONAL));
        $this->addOption(Option::Create('l', 'list')
            ->setDescription('List all preference names'));
        $this->addOption(Option::Create('s', 'search', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Search preference names by pattern'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $name = $this->getOperand('name')->getValue();
        $list = $this->getOption('list')->getValue();
        $search = $this->getOption('search')->getValue();

        if ($list) {
            $names = $db->GetCol(
                'SELECT sitepref_name FROM ' . CMS_DB_PREFIX . 'siteprefs ORDER BY sitepref_name'
            );
            foreach ($names as $n) {
                echo $n . "\n";
            }
            return;
        }

        if ($search) {
            $rows = $db->GetArray(
                'SELECT sitepref_name, sitepref_value FROM ' . CMS_DB_PREFIX . 'siteprefs WHERE sitepref_name LIKE ? ORDER BY sitepref_name',
                ['%' . $search . '%']
            );
            if (empty($rows)) {
                echo "No preferences matching '$search'\n";
                return;
            }
            $fmt = "%-50s %s\n";
            echo sprintf($fmt, 'Name', 'Value');
            echo sprintf($fmt, '----', '-----');
            foreach ($rows as $row) {
                $val = $row['sitepref_value'];
                if (mb_strlen($val) > 60) $val = mb_substr($val, 0, 57) . '...';
                echo sprintf($fmt, $row['sitepref_name'], $val);
            }
            return;
        }

        if (!$name) {
            throw new \RuntimeException("Specify a preference name, --list, or --search");
        }

        $value = $db->GetOne(
            'SELECT sitepref_value FROM ' . CMS_DB_PREFIX . 'siteprefs WHERE sitepref_name = ?',
            [$name]
        );
        if ($value === false || $value === null) {
            throw new \RuntimeException("Preference '$name' not found");
        }

        echo $value . "\n";
    }
}
