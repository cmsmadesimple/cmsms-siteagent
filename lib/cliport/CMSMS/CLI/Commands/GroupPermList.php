<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class GroupPermList extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'group-perm-list' );
        $this->setDescription('List permissions associated with a group');
        $this->addOperand( new Operand('name', Operand::REQUIRED ) );
    }

    protected function load_group_by_name( $name )
    {
        $grpops = \GroupOperations::get_instance();
        $allGroups = $grpops->LoadGroups();
        if( !$allGroups ) throw new \RuntimeException("No groups exist... this is not a good sign");

        foreach( $allGroups as $group ) {
            if( $group->name == $name ) return $group;
        }
        throw new \RuntimeException("Could not find a group named ".$name);
    }

    public function handle()
    {
        $name = $this->getOperand('name')->getValue();
        $group = $this->load_group_by_name( $name );

        $gid = $group->id;
        $db = \CmsApp::get_instance()->GetDb();
        $sql = 'SELECT P.permission_name FROM '.CMS_DB_PREFIX.'permissions P LEFT JOIN '.CMS_DB_PREFIX.'group_perms G ON P.permission_id = G.permission_id
                WHERE G.group_id = ? ORDER BY P.permission_name ASC';
        $list = $db->GetCol($sql,[ $gid ] );
        if( !$list ) return;
        echo implode("\n",$list);
    }
}