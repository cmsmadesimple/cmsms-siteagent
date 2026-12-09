<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserActivate extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-activate' );
        $this->addOperand( new Operand('user') );
    }

    public function getShortDescription()
    {
        return 'Activate a de-activated admin account.';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
Activate a previously de-activated admin account.  This will allow the user to once again login to the admin panel.
There is no output from this command.
EOT;
    }

    public function handle()
    {
        $username = $this->getOperand('user')->getValue();
        if( !$username ) throw new \RuntimeException("Please specify a valid username for the user-activate command.");

        $ops = \UserOperations::get_instance();
        $user = $ops->LoadUserByUsername( $username, '', false );
        if( !$user ) throw new \RuntimeException("User $username not found");

        if( version_compare(CMS_VERSION,'2.3') >= 0 ) {
            $user->SetActive( TRUE );
            $user->Save();
        }
        else {
            $db = \CmsApp::get_instance()->GetDb();
            $sql = 'UPDATE '.CMS_DB_PREFIX.'users SET active = 1 WHERE user_id = ?';
            $db->Execute( $sql, [ $user->id ] );
        }
    }
}