<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserAdd extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-add' );
        $this->addOperand( new Operand('user', Operand::REQUIRED ) );
        $this->addOperand( new Operand('password', Operand::REQUIRED) );
        $this->addOption( Option::Create('g','group', GetOpt::REQUIRED_ARGUMENT )->setDescription('The name of an admin group to add this user to') );
    }

    public function getShortDescription()
    {
        return 'Create a new admin user';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command can be used to create a new admin user account, and optionally add that user to a single admin group.

Checks are performed to ensure that the username does not already exist.
This command does not echo any output.
EOT;
    }

    public function handle()
    {
        $username = $this->getOperand('user')->getValue();
        $password = $this->getOperand('password')->getValue();
        if( !$username || !$password ) {
            throw new \RuntimeException("Please specify a valid username and password for the user-add command.");
        }

        // check if the username already exists
        $userops = \UserOperations::get_instance();
        $user = $userops->LoadUserByUsername( $username );
        if( $user ) throw new \RuntimeException("User $username already exists");

        // check if the group name(s) exist.
        $groupname = trim($this->getOption('group')->getValue() ?? '');
        $gid = null;
        if( $groupname ) {
            $groupops = \GroupOperations::get_instance();
            $all_groups = $groupops->LoadGroups();
            if( !count($all_groups) ) throw new \RuntimeException('No admin groups found');
            foreach( $all_groups as $group ) {
                if( $group->name == $groupname ) {
                    $gid = $group->id;
                    break;
                }
            }
            if( !$gid ) throw new \RuntimeException("Admin group $groupname does not exist");
        }

        $user = new \User;
        $user->username = $username;
        $user->password = $password;
        $user->active = 1;

        if( ! $user->save() ) throw new \RuntimeException('Problem creating admin user account');
        if( $gid ) {
            if( version_compare( CMS_VERSION, '2.2.3') < 0 ) {
                // arguments were transposed prior to 2.2.3
                $userops->AddMemberGroup( $gid, $user->id );
            }
            else {
                $userops->AddMemberGroup( $user->id, $gid );
            }
        }
    }
}