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

class UdtExport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'udt-export');
        $this->setDescription('Export a User Defined Tag to stdout or file');
        $this->addOperand(new Operand('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Write output to file'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();

        $row = $db->GetRow(
            'SELECT code, description FROM ' . CMS_DB_PREFIX . 'userplugins WHERE userplugin_name = ?',
            [$name]
        );
        if (!$row) throw new \RuntimeException("UDT '$name' not found");

        $code = $row['code'];

        if ($file) {
            // SiteAgent: writing to a file is disabled on a web request.
            throw new \RuntimeException('Writing to a file is disabled in SiteAgent');
            echo "Exported UDT '$name' to $file\n";
        } else {
            echo $code;
            if (strlen($code) > 0 && substr($code, -1) !== "\n") {
                echo "\n";
            }
        }
    }
}
