<?php
namespace CMSMS\CLI;

final class CmsUtils
{
    private function __construct() {}

    public static function get_module_dependants( $module )
    {
        // query the database to find all modules that are directly dependant upon this module.
        $get_quoted_string = function( array $in ) {
            $out = null;
            foreach( $in as $one ) {
                $one = trim($one);
                if( !$one ) continue;
                $out[] = "'".$one."'";
            }
            if( $out ) return implode(',',$out);
        };

        $sql = 'SELECT DISTINCT child_module FROM '.CMS_DB_PREFIX.'module_deps WHERE parent_module = ?';
        $db = \CmsApp::get_instance()->GetDb();
        $list = $db->GetCol( $sql, [ $module ] );
        if( $list && count($list) ) return $list;
        return [];
    }
}
