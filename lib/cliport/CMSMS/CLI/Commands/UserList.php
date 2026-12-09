<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserList extends Command
{
    private $group_list;

    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-list' );
        $this->addOption( Option::Create('b','brief')->setDescription('Output a brief list of usernames') );
        $this->addOption( Option::Create('e','emails')->setDescription('Output a brief list of email addresses (if supplied)') );
    }

    public function getShortDescription()
    {
        return 'List admin users';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command can can be used to output a list of admin users in tabular or brief format, or a list of admin.  Or optionally a list of email addresses associated with admin accounts.
EOT;
    }

    protected function get_groups_string( array $gid_list )
    {
        $arr = null;
        foreach( $gid_list as $gid ) {
            if( !isset($this->group_list[$gid]) ) throw new \RuntimeException('Internal: There is no known group with the id '.$gid);
            $arr[] = $this->group_list[$gid];
        }
        if( $arr ) return implode(',',$arr);
    }

    public function handle()
    {
        $groupops = \CmsApp::get_instance()->GetGroupOperations();
        $allgroups = $groupops->LoadGroups();
        if( ! count($allgroups) ) throw new \RuntimeException("No admin groups found");
        foreach( $allgroups as $grp ) {
            $this->group_list[$grp->id] = $grp->name;
        }

        $userops = \UserOperations::get_instance();
        $users = $userops->LoadUsers();
        $brief = $this->getOption('brief')->getValue();
        $emails = $this->getOption('emails')->getValue();

        if( $emails ) {
            foreach( $users as $user ) {
                if( !$user->email ) continue;
                printf("%s\n",$user->email);
            }
            return;
        }
        else if( $brief ) {
            foreach( $users as $user ) {
                printf("%s\n",$user->username);
            }
            return;
        }

        $users2 = [];
        $username_len = strlen('Username');
        $displayname_len = strlen('Name');
        $email_len = strlen('Email');
        $uid_len = strlen('Id');
        foreach( $users as $user ) {
            $uid_len = max($uid_len,strlen($user->id));
            $username_len = max($username_len,strlen($user->username));
            $email_len = max($email_len,strlen($user->email));
            $user->displayname = trim($user->firstname.' '.$user->lastname);
            $displayname_len = max($displayname_len,strlen($user->displayname));
            $member_gids = $userops->GetMemberGroups($user->id);
            $user->groups_str = $this->get_groups_string( $member_gids );
            $users2[] = $user;
        }

        $fmt = "%{$uid_len}s %-{$username_len}s / %-{$email_len}s / %-{$displayname_len}s / %-7s / %-7s / %s\n";
        $out = null;
        $out .= sprintf($fmt,'Id','Username','Email','Name','Active','Special','Groups');
        $len = strlen($out)-1;
        $out .= str_repeat('-',strlen($out)-1)."\n";
        foreach( $users2 as $user ) {
            $out .= sprintf($fmt,$user->id,$user->username, $user->email, $user->displayname, ($user->active) ? 'Yes' : 'No', ($user->id == 1) ? 'Yes' : '',
                $user->groups_str);
        }
        echo $out;
    }
}