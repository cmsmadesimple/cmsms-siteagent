<?php
namespace CMSMS\CLI;

class Auditor implements \CMSMS\IAuditManager
{
    public function audit( $subject, $tmp, $item_id = null )
    {
        // ignore these complately.
    }

    public function notice( $msg, $subject = null )
    {
        // ignore these complately.
    }

    public function warning( $msg, $subject = null )
    {
        $msg = "CMSMS WARNING: SUBJECT=$subject, $msg";
        @error_log( $msg, 0, TMP_CACHE_LOCATION.'/audit_log' );
    }

    public function error( $msg, $subject = null )
    {
        $msg = "CMSMS ERROR: SUBJECT=$subject, $msg";
        @error_log( $msg, 0, TMP_CACHE_LOCATION.'/audit_log' );
    }

}