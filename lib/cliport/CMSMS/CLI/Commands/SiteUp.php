<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class SiteUp extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'site-up' );
    }

    public function getShortDescription()
    {
        return 'Set the website as operational';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command is the opposite of the site-down command.  Once executed visitors will no longer see the 'down for maintenance' message.
EOT;
    }

    public function handle()
    {
        @unlink(TMP_CACHE_LOCATION.'/SITEDOWN');
        \cms_siteprefs::remove('enablesitedownmessage');
    }
}