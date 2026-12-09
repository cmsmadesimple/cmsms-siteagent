<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleInstall extends Command
{
    const API_URL = 'https://api.cmsmadesimple.org/ModuleRepository/request/v2/moduledetailsgetall';
    const DEPS_URL = 'https://api.cmsmadesimple.org/ModuleRepository/request/v2/moduledepends';

    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-install' );
        $this->setDescription('Install a module (supports --forge and --with-deps)');
        $this->addOperand( new Operand( 'module', Operand::REQUIRED ) );
        $this->addOption( Option::Create(null, 'forge')
            ->setDescription('Download the latest version from the Forge before installing') );
        $this->addOption( Option::Create(null, 'with-deps')
            ->setDescription('Also download and install dependencies from the Forge (implies --forge)') );
    }

    public function handle()
    {
        $module_name = $this->getOperand('module')->getValue();
        $forge = $this->getOption('forge')->getValue();
        $with_deps = $this->getOption('with-deps')->getValue();
        $cms_root = $this->getApp()->get_cms_root();

        if ($with_deps) $forge = true;

        if ($forge) {
            $info = $this->getForgeInfo($module_name);
            if (!$info) {
                throw new \RuntimeException("Module '$module_name' not found on the Forge");
            }

            if ($with_deps) {
                $this->installWithDeps($module_name, $info, $cms_root);
                return;
            }

            $this->downloadFromForge($module_name, $info, $cms_root);
        }

        $this->installLocal($module_name, $cms_root);
    }

    private function installWithDeps($module_name, $info, $cms_root)
    {
        // Resolve dependency tree
        $to_install = $this->resolveDeps($info['filename'], []);

        // Add the target module itself
        $to_install[$module_name] = $info;

        $modops = \ModuleOperations::get_instance();
        $installed_info = $modops->GetAllModuleInfo();

        // Filter out already-installed modules
        foreach ($to_install as $name => $mod_info) {
            if (isset($installed_info[$name]) && $installed_info[$name]['status'] === 'installed') {
                echo "$name is already installed, skipping.\n";
                unset($to_install[$name]);
            }
        }

        if (empty($to_install)) {
            echo "Nothing to install.\n";
            return;
        }

        // Phase 1: Download and extract all
        foreach ($to_install as $name => $mod_info) {
            $this->downloadFromForge($name, $mod_info, $cms_root);
        }

        // Phase 2: Install all in dependency order
        foreach ($to_install as $name => $mod_info) {
            $result = $modops->InstallModule($name);
            if (is_array($result) && !$result[0]) {
                throw new \RuntimeException("Failed to install $name: " . ($result[1] ?? 'unknown error'));
            }
            $mod = \cms_utils::get_module($name);
            $version = $mod ? $mod->GetVersion() : $mod_info['version'];
            echo "Installed $name v$version\n";
        }
    }

    private function resolveDeps($filename, $resolved)
    {
        $deps = $this->fetchDeps($filename);
        $result = [];

        foreach ($deps as $dep) {
            $dep_name = $dep['name'];
            if (isset($resolved[$dep_name])) continue;

            $dep_info = $this->getForgeInfo($dep_name);
            if (!$dep_info) {
                throw new \RuntimeException("Dependency '$dep_name' not found on the Forge");
            }

            // Recurse into this dependency's deps
            $resolved[$dep_name] = true;
            $sub_deps = $this->resolveDeps($dep_info['filename'], $resolved);
            foreach ($sub_deps as $k => $v) $result[$k] = $v;

            $result[$dep_name] = $dep_info;
        }

        return $result;
    }

    private function fetchDeps($filename)
    {
        $url = self::DEPS_URL . '?name=' . urlencode($filename);
        $response = $this->curlGet($url);
        if (!$response) return [];

        $data = json_decode($response, true);
        if (!is_array($data) || !$data[0] || empty($data[1])) return [];

        return $data[1];
    }

    private function getForgeInfo($module_name)
    {
        $url = self::API_URL . '?prefix=' . urlencode($module_name) . '&exact=1&newest=1';
        $response = $this->curlGet($url);
        if (!$response) return null;

        $modules = json_decode($response, true);
        if (!is_array($modules)) return null;

        foreach ($modules as $mod) {
            if ($mod['name'] === $module_name) return $mod;
        }
        return null;
    }

    private function downloadFromForge($module_name, $info, $cms_root)
    {
        $filename = $info['filename'];
        $size = (int) $info['size'];
        $md5sum = $info['md5sum'];
        $version = $info['version'];

        echo "Downloading $module_name v$version from Forge...\n";

        $mm = \cms_utils::get_module('ModuleManager');
        if (!$mm) {
            throw new \RuntimeException("ModuleManager module is required for Forge downloads");
        }

        $rep_client = $mm->GetModulePath() . '/lib/class.modmgr_rep_client.php';
        if (!class_exists('modmgr_rep_client', false)) {
            // Fall back to legacy filename for older ModuleManager versions
            if (!is_file($rep_client)) {
                $rep_client = $mm->GetModulePath() . '/lib/class.modulerep_client.php';
            }
            require_once $rep_client;
        }

        $class = class_exists('modmgr_rep_client', false) ? 'modmgr_rep_client' : 'modulerep_client';
        $xml_file = $class::get_repository_xml($filename, $size);
        if (!$xml_file) {
            throw new \RuntimeException("Failed to download $module_name package");
        }

        // Verify checksum
        if ($md5sum) {
            $dl_md5 = md5_file($xml_file);
            if ($dl_md5 !== $md5sum) {
                @unlink($xml_file);
                throw new \RuntimeException("Checksum mismatch for $module_name");
            }
        }

        // Expand XML package
        $modops = \ModuleOperations::get_instance();
        $modops->ExpandXMLPackage($xml_file, 1);
        @unlink($xml_file);
    }

    private function installLocal($module_name, $cms_root)
    {
        $module_dir = $cms_root . '/modules/' . $module_name;
        if (!is_dir($module_dir)) {
            throw new \RuntimeException("Module directory '$module_name' not found. Use --forge to download from the Forge.");
        }

        $modops = \ModuleOperations::get_instance();
        $info = $modops->GetAllModuleInfo();
        if (isset($info[$module_name]) && $info[$module_name]['status'] === 'installed') {
            echo "Module '$module_name' is already installed.\n";
            return;
        }

        // Check dependencies before attempting install
        $missing = $this->checkDependencies($module_name, $module_dir);
        if (!empty($missing)) {
            $list = implode(', ', $missing);
            throw new \RuntimeException("Cannot install '$module_name': missing dependencies: $list\nUse --with-deps to automatically download and install dependencies from the Forge.");
        }

        $result = $modops->InstallModule($module_name);
        if (is_array($result) && !$result[0]) {
            throw new \RuntimeException($result[1] ?? 'Unknown installation error');
        }

        $mod = \cms_utils::get_module($module_name);
        $version = $mod ? $mod->GetVersion() : 'unknown';
        echo "Module '$module_name' v$version installed successfully.\n";
    }

    private function checkDependencies($module_name, $module_dir)
    {
        $missing = [];
        $deps = [];

        // Method 1: Check GetDependencies() from the module class
        $module_file = $module_dir . '/' . $module_name . '.module.php';
        if (is_file($module_file)) {
            $content = file_get_contents($module_file);
            if (preg_match('/function\s+GetDependencies\s*\(\s*\)\s*\{[^}]*return\s+(\[.*?\]|array\s*\(.*?\))\s*;/s', $content, $m)) {
                $arr_str = $m[1];
                if (!preg_match('/[\$\\\\]/', $arr_str)) {
                    try {
                        $deps = @eval('return ' . $arr_str . ';');
                        if (!is_array($deps)) $deps = [];
                    } catch (\Throwable $e) {
                        $deps = [];
                    }
                }
            }
        }

        // Method 2: Scan PHP files for require/include referencing other module directories
        $modules_dir = dirname($module_dir);
        $files = glob($module_dir . '/{*.php,lang/*.php,lib/*.php}', GLOB_BRACE);
        if ($files) {
            foreach ($files as $file) {
                $lines = file($file);
                if (!$lines) continue;
                foreach ($lines as $line) {
                    // Only check lines with require/include
                    if (!preg_match('/(?:require|include)(?:_once)?/', $line)) continue;
                    // Extract module names referenced as "/ModuleName/" in the line
                    if (preg_match_all('#["\'/]([A-Z][A-Za-z0-9_]+)/#', $line, $name_matches)) {
                        foreach ($name_matches[1] as $dep_name) {
                            if ($dep_name !== $module_name && $dep_name !== 'DIRECTORY_SEPARATOR') {
                                $deps[$dep_name] = '';
                            }
                        }
                    }
                }
            }
        }

        if (empty($deps)) return [];

        $modops = \ModuleOperations::get_instance();
        $installed = $modops->GetInstalledModules();

        foreach ($deps as $dep_name => $dep_version) {
            if (!in_array($dep_name, $installed)) {
                $dep_dir = $modules_dir . '/' . $dep_name;
                if (!is_dir($dep_dir)) {
                    $missing[] = $dep_name;
                }
            }
        }

        return $missing;
    }

    private function curlGet($url)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'cmscli/' . App::VERSION);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($code === 200 && $response) ? $response : null;
    }
}
