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

class GcbSet extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'gcb-set');
        $this->setDescription('Set/update the content of a Global Content Block');
        $this->addOperand(new Operand('name', Operand::REQUIRED));
        $this->addOption(Option::Create('f', 'file', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Read content from file (default: stdin)'));
        $this->addOption(Option::Create('c', 'create')
            ->setDescription('Create the GCB if it does not exist'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $name = $this->getOperand('name')->getValue();
        $file = $this->getOption('file')->getValue();
        $create = $this->getOption('create')->getValue();

        // Read content
        if ($file) {
            if (!is_file($file) || !is_readable($file)) {
                throw new \RuntimeException("Cannot read file '$file'");
            }
            $content = file_get_contents($file);
        } else {
            $content = false; // SiteAgent: stdin is not available on a web request;
        }
        if ($content === false) throw new \RuntimeException("Failed to read input");

        // Get Core::generic type
        $type_id = $db->GetOne(
            "SELECT id FROM " . CMS_DB_PREFIX . "layout_tpl_type WHERE originator = '__CORE__' AND name = 'generic'"
        );
        if (!$type_id) throw new \RuntimeException("Core::generic template type not found");

        // Check if GCB exists
        $existing = $db->GetRow(
            'SELECT id FROM ' . CMS_DB_PREFIX . 'layout_templates WHERE type_id = ? AND name = ?',
            [$type_id, $name]
        );

        if ($existing) {
            // Update via ORM to trigger events
            $tpl = \CmsLayoutTemplate::load($existing['id']);
            $tpl->set_content($content);
            $tpl->save();
            echo "Updated GCB '$name'\n";
        } elseif ($create) {
            // Create new GCB via ORM
            $tpl = new \CmsLayoutTemplate();
            $tpl->set_name($name);
            $tpl->set_content($content);
            $tpl->set_type($type_id);
            $tpl->set_owner(1); // admin user
            $tpl->save();
            echo "Created GCB '$name' (ID: " . $tpl->get_id() . ")\n";
        } else {
            throw new \RuntimeException("GCB '$name' not found. Use --create to create it.");
        }
    }
}
