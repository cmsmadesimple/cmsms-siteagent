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

class UdtImport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'udt-import');
        $this->setDescription('Import/update a User Defined Tag from file or stdin');
        $this->addOperand(new Operand('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Read code from file (default: stdin)'));
        $this->addOption(Option::Create('c', 'create')
            ->setDescription('Create the UDT if it does not exist'));
        $this->addOption(Option::Create('D', 'description', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Set UDT description (used with --create)'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();
        $create = $this->getOption('create')->getValue();
        $description = $this->getOption('description')->getValue();

        // Read code
        if ($file) {
            if (!is_file($file) || !is_readable($file)) {
                throw new \RuntimeException("Cannot read file '$file'");
            }
            $code = file_get_contents($file);
        } else {
            $code = false; // SiteAgent: stdin is not available on a web request;
        }

        if ($code === false) throw new \RuntimeException("Failed to read input");

        // Check if UDT exists
        $row = $db->GetRow(
            'SELECT userplugin_id FROM ' . CMS_DB_PREFIX . 'userplugins WHERE userplugin_name = ?',
            [$name]
        );

        $now = $db->DbTimeStamp(time());

        if ($row) {
            // Update existing
            $db->Execute(
                'UPDATE ' . CMS_DB_PREFIX . 'userplugins SET code = ?, modified_date = ' . $now . ' WHERE userplugin_id = ?',
                [$code, $row['userplugin_id']]
            );
            if ($description !== null) {
                $db->Execute(
                    'UPDATE ' . CMS_DB_PREFIX . 'userplugins SET description = ? WHERE userplugin_id = ?',
                    [$description, $row['userplugin_id']]
                );
            }
            echo "Updated UDT '$name'\n";
        } elseif ($create) {
            // Create new
            $new_id = $db->GenID(CMS_DB_PREFIX . 'userplugins_seq');
            $db->Execute(
                'INSERT INTO ' . CMS_DB_PREFIX . 'userplugins (userplugin_id, userplugin_name, code, description, create_date, modified_date) VALUES (?, ?, ?, ?, ' . $now . ', ' . $now . ')',
                [$new_id, $name, $code, $description ?: '']
            );
            echo "Created UDT '$name' (ID: $new_id)\n";
        } else {
            throw new \RuntimeException("UDT '$name' not found. Use --create to create it.");
        }
    }
}
