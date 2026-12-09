<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
if (!defined('CMS_VERSION')) exit;
/** Makes the CMSCLI command base classes available, from cmscli if present or from the ported copy in lib/cliport. */
final class SiteAgentCliRuntime
{
    /** @return string 'phar' when the real cmscli classes are loaded, otherwise 'ported' */
    public static function ensure()
    {
        if (!class_exists('CMSMS\CLI\App',false)) {
            $root = cmsms()->GetConfig()['root_path'];
            foreach ([$root.'/modules/cmscli/cmscli.phar', $root.'/cmscli.phar'] as $phar) {
                if (is_file($phar)) {
                    require_once 'phar://'.$phar.'/vendor/autoload.php';
                    break;
                }
            }
            if (!class_exists('CMSMS\CLI\App',false)) require_once __DIR__.'/cliport/autoload.php';
        }
        $kind = self::real() ? 'phar' : 'ported';
        // Load explicitly: this class extends CMSMS\CLI\App, so it can only load after the lines above. Do not rely on the autoloader.
        require_once __DIR__.'/class.SiteAgentCliApp.php';
        return $kind;
    }

    private static function real()
    {
        if (!class_exists('CMSMS\CLI\App')) return false;
        $file = (new ReflectionClass('CMSMS\CLI\App'))->getFileName();
        return $file !== false && realpath($file) !== realpath(__DIR__.'/cliport/CMSMS/CLI/App.php');
    }
}
