<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleHide extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-hide' );
        $this->addOperand( new Operand( 'module', Operand::REQUIRED ) );
    }

    public function getShortDescription()
    {
        return 'Hide a module from CMSMS';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
Hide a module from CMSMS
This does not uninstall the module, or remove any data.  It merely renames the module directory so that CMSMS cannot find the module.
This tool may be useful when disagnosing errors
This command does not provide any output.
EOT;
    }

    protected function get_module_dir( $module )
    {
        $root = $this->getApp()->get_cms_root();
        $list = [ 'lib/modules', 'assets/modules', 'modules' ];

        foreach( $list as $one ) {
            $dir = $root.'/'.$one.'/'.$module;
            if( is_dir( $dir) ) return $dir;
        }
    }

    public function handle()
    {
        $module = $this->getOperand('module')->getValue();
        $dir = $this->get_module_dir($module);
        if( !$dir ) return; // no such module directory.

        $newname = $dir.'.hidden';
        $dirname = dirname( $dir );
        if( !is_writable( $dirname ) || !is_writable( $dir) ) throw new \RuntimeException("Permission denied: Cannot write in module directories");
        rename( $dir, $newname );
    }
}