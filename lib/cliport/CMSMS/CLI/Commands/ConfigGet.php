<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ConfigGet extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'config-get' );
        $this->setDescription('Get a config variable');
        $this->addOperand( Operand::create( 'var', Operand::REQUIRED ) );
    }

    public function handle()
    {
        $var = $this->getOperand('var')->getValue();
        $config = \cms_config::get_instance();
        echo $config[$var]."\n";
    }
}