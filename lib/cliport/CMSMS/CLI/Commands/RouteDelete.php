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

class RouteDelete extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'route-delete');
        $this->setDescription('Delete a static route');
        $this->addOperand(new Operand('pattern', Operand::REQUIRED));
        $this->addOption(Option::Create('m', 'module', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by module (key1) when multiple routes match'));
    }

    public function handle()
    {
        $pattern = $this->getOperand('pattern')->getValue();
        $module = $this->getOption('module')->getValue();

        $db = $this->getDb();

        // Check route exists
        $sql = 'SELECT term, key1 FROM ' . CMS_DB_PREFIX . 'routes WHERE term = ?';
        $params = [$pattern];
        if ($module) {
            $sql .= ' AND key1 = ?';
            $params[] = $module;
        }

        $rows = $db->GetArray($sql, $params);
        if (empty($rows)) {
            throw new \RuntimeException("Route '$pattern' not found");
        }

        if (count($rows) > 1 && !$module) {
            echo "Multiple routes match this pattern. Specify --module to narrow:\n";
            foreach ($rows as $row) {
                echo "  " . $row['key1'] . "\n";
            }
            throw new \RuntimeException("Ambiguous route, use --module");
        }

        $key1 = $module ?: $rows[0]['key1'];
        $result = \cms_route_manager::del_static($pattern, $key1);
        if (!$result) {
            throw new \RuntimeException("Failed to delete route");
        }

        echo "Deleted route '$pattern' (module: $key1)\n";
    }
}
