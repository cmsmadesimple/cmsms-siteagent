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

    /** Directory of the cmscli built-in command classes: the real package when loaded, otherwise the ported copy. */
    public static function commandsDirectory()
    {
        return self::real() ? dirname((new ReflectionClass('CMSMS\CLI\App'))->getFileName()).'/Commands' : __DIR__.'/cliport/CMSMS/CLI/Commands';
    }

    /** Path of the `about` text that belongs to the command's package. */
    public static function aboutFile($cmd)
    {
        $file = (new ReflectionClass($cmd))->getFileName();
        if ($file !== false && realpath(dirname($file)) === realpath(__DIR__.'/cliport/CMSMS/CLI/Commands')) return __DIR__.'/cliport/doc/about.txt';
        return dirname($file, 3).'/doc/about.txt';
    }

    private static function real()
    {
        if (!class_exists('CMSMS\CLI\App')) return false;
        $file = (new ReflectionClass('CMSMS\CLI\App'))->getFileName();
        return $file !== false && realpath($file) !== realpath(__DIR__.'/cliport/CMSMS/CLI/App.php');
    }
}
