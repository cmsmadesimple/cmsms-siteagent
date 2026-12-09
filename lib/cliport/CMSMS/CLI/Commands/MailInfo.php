<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;

class MailInfo extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'mail-info' );
        $this->setDescription('Display mail configuration');
    }

    public function handle()
    {
        $mod = \cms_utils::get_module('CMSMailer');
        if( !$mod ) {
            throw new \RuntimeException("cms_mailer module is not available");
        }

        $mailer_type = $mod->GetPreference('mailer', 'mail');
        $from = $mod->GetPreference('from', '');
        $from_name = $mod->GetPreference('fromuser', '');

        echo "Mailer Type: $mailer_type\n";
        echo "From Address: $from\n";
        echo "From Name: $from_name\n";

        if( $mailer_type === 'smtp' ) {
            $host = $mod->GetPreference('host', '');
            $port = $mod->GetPreference('port', '25');
            $auth = (bool) $mod->GetPreference('smtpauth', 0);
            echo "SMTP Host: $host\n";
            echo "SMTP Port: $port\n";
            echo "SMTP Auth: " . ($auth ? 'enabled' : 'disabled') . "\n";
        }
    }
}
