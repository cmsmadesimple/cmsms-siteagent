<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserDel extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-del' );
        $this->addOperand( new Operand('user', Operand::REQUIRED ) );
    }

    public function getShortDescription()
    {
        return 'Remove an admin user account';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command can be used to remove an admin user account (except for the special user account with id=1).
EOT;
    }

    protected function DeleteUser( $uid )
    {
        $uid = (int) $uid;
        if( $uid < 1 ) throw new \LogicException('Invalid UID passed to '.__METHOD__);

        $db = \CmsApp::get_instance()->GetDb();

		$query = "DELETE FROM ".CMS_DB_PREFIX."user_groups where user_id = ?";
		$db->Execute($query, array($uid));

		$query = "DELETE FROM ".CMS_DB_PREFIX."additional_users where user_id = ?";
		$db->Execute($query, array($uid));

		$query = "DELETE FROM ".CMS_DB_PREFIX."users where user_id = ?";
		$db->Execute($query, array($uid));

		$query = "DELETE FROM ".CMS_DB_PREFIX."userprefs where user_id = ?";
		$db->Execute($query, array($uid));
    }

    public function handle()
    {
        $username = $this->getOperand('user')->getValue();
        if( !$username ) throw new \RuntimeException("Please specify a valid username the user-del command.");

        // check if the username already exists
        $userops = \UserOperations::get_instance();
        $user = $userops->LoadUserByUsername( $username, '', false, false );
        if( ! $user ) throw new \RuntimeException("User $username could not be found");
        if( $user->id == 1 ) throw new \RuntimeException('The "special" user account (uid==1) cannot be deleted.');

        // we use direct database access because the CMSMS API does permission checks.
        $this->DeleteUser( $user->id );
    }
}