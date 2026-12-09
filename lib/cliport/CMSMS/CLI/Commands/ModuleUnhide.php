<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleUnhide extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-unhide' );
        $this->addOperand( new Operand( 'module', Operand::REQUIRED ) );
    }

    public function getShortDescription()
    {
        return 'Un-hide a module from CMSMS';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
Un-hide a previously hidden module from CMSMS
This does not install the module, or create any data.  It merely renames the module directory so that CMSMS can once again find the module.
This tool may be useful when disagnosing errors
EOT;
    }

    protected function get_module_dir( $module )
    {
        $root = $this->getApp()->get_cms_root();
        $list = [ 'lib/modules', 'assets/modules', 'modules' ];

        foreach( $list as $one ) {
            $dir = $root.'/'.$one.'/'.$module.'.hidden';
            if( is_dir( $dir) ) return $dir;
        }
    }

    public function handle()
    {
        $module = $this->getOperand('module')->getValue();
        $dir = $this->get_module_dir($module);
        if( !$dir ) return; // no such module directory.

        $dirname = dirname( $dir );
        $newname = $dirname.'/'.$module;
        if( !is_writable( $dirname ) || !is_writable( $dir) ) throw new \RuntimeException("Permission denied: Cannot write in module directories");
        rename( $dir, $newname );
    }
}