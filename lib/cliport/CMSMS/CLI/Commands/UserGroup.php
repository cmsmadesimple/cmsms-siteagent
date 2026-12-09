<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserGroup extends Command
{
    private $group_list;

    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-group' );
        $this->addOperand( new Operand( 'user', Operand::REQUIRED ) );
        $this->addOperand( new Operand( 'groups', Operand::MULTIPLE ) );
        $this->addOption( Option::Create('r','remove' )->setDescription('Remove the user from the specified groups') );
    }

    public function getShortDescription()
    {
        return 'Add or remove an admin user from admin groups';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
Add or remove an admin user from one or more admin groups. Only the add or delete options may be specified on the same command, not both.
This command will abort if attempting to modify the 'special' account (userid==1). Group names are case sensitive.
This command does not provide any output.
EOT;
    }

    protected function removeUserFromGroup( $uid, $gid )
    {
        $uid = (int) $uid;
        $gid = (int) $gid;
        $db = \CmsApp::get_instance()->GetDb();
        $sql = 'DELETE FROM '.CMS_DB_PREFIX.'user_groups WHERE user_id = ? AND group_id = ?';
        $db->Execute( $sql, [ $uid, $gid ] );
    }

    public function handle()
    {
        $groupops = \CmsApp::get_instance()->GetGroupOperations();
        $allgroups = $groupops->LoadGroups();
        if( ! count($allgroups) ) throw new \RuntimeException("No admin groups found");
        foreach( $allgroups as $grp ) {
            $this->group_list[$grp->id] = $grp->name;
        }

        $del = $this->GetOption('remove')->getValue();

        $username = $this->GetOperand('user')->getValue();
        if( !$username ) throw new \RuntimeException("Please specify a username");
        $groups = $this->GetOperand('groups')->getValue();
        if( !$groups ) throw new \RuntimeException( 'Please specify one or more admin group names');

        $gids = null;
        foreach( $groups as $group ) {
            $gid = array_search( $group, $this->group_list );
            if( !$gid ) throw new \RuntimeException("Could not find an admin group with the name $group");
            $gids[] = $gid;
        }
        $gids = array_unique( $gids );
        if( !count($gids) ) throw new \RuntimeException("No valid groups found");

        // get the user
        $userops = \UserOperations::get_instance();
        $user = $userops->LoadUserByUsername( $username, '', false, false );
        if( ! $user ) throw new \RuntimeException("User $username could not be found");
        if( $user->id == 1 ) return;

        foreach( $gids as $gid ) {
            if( $userops->UserInGroup( $user->id, $gid ) ) {
                if( $del ) $this->removeUserFromGroup( $user->id, $gid );
            }
            else {
                if( ! $del ) $userops->AddMemberGroup( $user->id, $gid );
            }
        }
    }
}
