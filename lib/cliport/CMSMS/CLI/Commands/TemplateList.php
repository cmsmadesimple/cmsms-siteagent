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

class TemplateList extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'template-list');
        $this->setDescription('List all templates');
        $this->addOption(Option::Create('b', 'brief')
            ->setDescription('Output only template names'));
        $this->addOption(Option::Create('D', 'design', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by design name'));
        $this->addOption(Option::Create('t', 'type', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Filter by template type'));
    }

    public function handle()
    {
        $design_name = $this->getOption('design')->getValue();
        $type_filter = $this->getOption('type')->getValue();
        $brief = $this->getOption('brief')->getValue();

        // If design specified, load it and get template IDs
        $template_ids = null;
        if ($design_name) {
            try {
                $design = \CmsLayoutCollection::load($design_name);
            } catch (\Exception $e) {
                $design = null;
            }
            if (!$design) {
                throw new \RuntimeException("Design '$design_name' not found");
            }
            $template_ids = $design->get_templates();
        }

        // Get template id => name list
        $list = \CmsLayoutTemplate::template_query(['as_list' => 1]);
        if (!$list) $list = [];

        // Apply design filter
        if ($template_ids !== null) {
            $list = array_intersect_key($list, array_flip($template_ids));
        }

        if (empty($list)) return;

        if ($brief) {
            foreach ($list as $name) {
                echo $name . "\n";
            }
            return;
        }

        // Tabular output
        $fmt = "%-6s %-40s %-20s %-30s\n";
        echo sprintf($fmt, 'ID', 'Name', 'Type', 'Design');
        echo sprintf($fmt, '--', '----', '----', '------');
        foreach ($list as $id => $name) {
            try {
                $tpl = \CmsLayoutTemplate::load($id);
            } catch (\Exception $e) {
                continue;
            }
            if (!$tpl) continue;

            // Get type name
            $type_obj = $tpl->get_type();
            $type = (is_object($type_obj) && method_exists($type_obj, 'get_name'))
                ? $type_obj->get_name() : '';
            if ($type_filter && stripos($type, $type_filter) === false) continue;

            $design_names = [];
            $tpl_designs = $tpl->get_designs();
            if ($tpl_designs) {
                foreach ($tpl_designs as $did) {
                    try {
                        $d = \CmsLayoutCollection::load($did);
                        if ($d) $design_names[] = $d->get_name();
                    } catch (\Exception $e) {}
                }
            }
            echo sprintf($fmt, $tpl->get_id(), $tpl->get_name(),
                $type, implode(', ', $design_names));
        }
    }
}
