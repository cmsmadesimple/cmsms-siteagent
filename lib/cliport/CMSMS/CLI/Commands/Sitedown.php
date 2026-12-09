<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class SiteDown extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'site-down' );
        $this->addOption( Option::Create('c','complete')->setDescription('Set site completely down, for all users') );
    }

    public function getShortDescription()
    {
        return 'Set the website as down for maintenance';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command will ensure that anonymous website visitors are greeted with a "Down for Maintenance" message.
This is useful when performing upgrades, or when the site is not ready for public consumption.
CMSMS allows for some exceptions to this setting.  Depending on options set within CMSMS, currently logged in administrators, or visitors from a certain IP address range
may be able to view the live site.

There is no output from this command.
EOT;
    }

    public function handle()
    {
        if( $this->getOption('complete')->getValue() ) {
            touch(TMP_CACHE_LOCATION.'/SITEDOWN');
            return;
        }
        \cms_siteprefs::set('enablesitedownmessage','1');
    }
}