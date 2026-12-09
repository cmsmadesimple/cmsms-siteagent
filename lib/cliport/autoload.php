<?php
// Autoloader for the ported cmscli runtime (CMSMS\CLI\*) and the bundled getopt-php library (GetOpt\*).
spl_autoload_register(function ($class) {
    $map = ['GetOpt\\'=>__DIR__.'/GetOpt/src/', 'CMSMS\\CLI\\'=>__DIR__.'/CMSMS/CLI/'];
    foreach ($map as $prefix=>$directory) {
        if (strpos($class,$prefix)!==0) continue;
        $relative = str_replace('\\','/',substr($class,strlen($prefix)));
        if (!preg_match('/^[A-Za-z0-9_\/]+$/D',$relative)) return;
        $file = $directory.$relative.'.php';
        if (is_file($file)) require $file;
        return;
    }
});
