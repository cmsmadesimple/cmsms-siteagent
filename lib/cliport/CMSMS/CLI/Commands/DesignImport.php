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

class DesignImport extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'design-import');
        $this->setDescription('Import a design from an XML file');
        $this->addOperand(Operand::create('file', Operand::REQUIRED));
    }

    public function handle()
    {
        $file = $this->getOperand('file')->getValue();

        if (!is_readable($file)) {
            throw new \RuntimeException("Cannot read file '$file'");
        }

        // Load DesignManager library classes
        $dm_dir = $this->getApp()->get_cms_root() . '/modules/DesignManager/lib';
        foreach (['class.dm_xml_reader.php', 'class.dm_reader_base.php', 'class.dm_design_reader.php'] as $f) {
            if (!is_file("$dm_dir/$f")) {
                throw new \RuntimeException("DesignManager library not found: $f");
            }
            require_once "$dm_dir/$f";
        }

        // Validate XML structure (consumes the reader)
        $reader = new \dm_design_reader($file);
        try {
            $reader->validate();
        } catch (\CmsException $e) {
            throw new \RuntimeException("Invalid design XML: " . $e->getMessage());
        }

        // Create fresh reader for import (validate() exhausts the XML stream)
        $reader = new \dm_design_reader($file);
        $info = $reader->get_design_info();
        $name = isset($info['name']) ? $info['name'] : '';

        if (!$name) {
            throw new \RuntimeException("Could not determine design name from XML");
        }

        // Check for name conflicts
        try {
            $existing = \CmsLayoutCollection::load($name);
        } catch (\Exception $e) {
            $existing = null;
        }
        if ($existing) {
            throw new \RuntimeException(
                "Design '$name' already exists. Remove it first."
            );
        }

        $reader->import();
        echo "Design '$name' imported successfully.\n";
    }
}
