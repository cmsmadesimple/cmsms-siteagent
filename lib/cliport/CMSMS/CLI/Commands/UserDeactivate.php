<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserDeactivate extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-deactivate' );
        $this->addOperand( new Operand('user') );
    }

    public function getShortDescription()
    {
        return 'Deactivate an active admin account.';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command will de-activate an active admin user account.
If the user is currrently logged in to the admin environmnent they will not be immediately logged out.
There is no output from this command.
EOT;
    }

    public function handle()
    {
        $username = $this->getOperand('user')->getValue();
        if( !$username ) throw new \RuntimeException("Please specify a valid username for the user-deactivate command.");

        $ops = \UserOperations::get_instance();
        $user = $ops->LoadUserByUsername( $username, '', false );
        if( !$user ) throw new \RuntimeException("User $username not found");

        if( $user->id == 1 ) throw new \RuntimeException("This special account cannot be deactivated");

        if( version_compare(CMS_VERSION,'2.3') >= 0 ) {
            $user->SetActive( FALSE );
            $user->Save();
        }
        else {
            $db = \CmsApp::get_instance()->GetDb();
            $sql = 'UPDATE '.CMS_DB_PREFIX.'users SET active = 0 WHERE user_id = ?';
            $db->Execute( $sql, [ $user->id ] );
        }
    }
}