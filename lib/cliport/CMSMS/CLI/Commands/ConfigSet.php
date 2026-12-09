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

class ConfigSet extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'config-set' );
        $this->setDescription('Set a CMSMS configuration variable');
        $this->addOperand( Operand::create( 'var', Operand::REQUIRED ) );
        $this->addOperand( Operand::create( 'value', Operand::REQUIRED ) );
    }

    /**
     * Apply the regex replacement to config.php content.
     *
     * This is a static method to allow property-based testing
     * of the regex logic in isolation.
     *
     * @param string $contents The config.php file content
     * @param string $var The variable name to replace
     * @param string $value The new value to set
     * @return string|null The modified content, or null if variable not found
     */
    public static function applyReplacement( $contents, $var, $value )
    {
        $pattern = '/(\$config\s*\[\s*[\'"]' . preg_quote($var, '/')
            . '[\'"]\s*\]\s*=\s*).+?;/';
        $escaped_value = var_export($value, true);
        $replacement = '${1}' . $escaped_value . ';';

        $new_contents = preg_replace($pattern, $replacement, $contents, 1, $count);
        if ($count === 0) {
            return null;
        }

        return $new_contents;
    }

    public function handle()
    {
        $var = $this->getOperand('var')->getValue();
        $value = $this->getOperand('value')->getValue();

        // Verify the variable exists in current config
        $config = \cms_config::get_instance();
        if (!isset($config[$var])) {
            throw new \RuntimeException("Config variable '$var' not found");
        }

        // Locate config.php
        $config_file = $this->getApp()->get_cms_root() . '/config.php';
        if (!is_writable($config_file)) {
            throw new \RuntimeException("Cannot write to config.php");
        }

        $contents = file_get_contents($config_file);

        $new_contents = self::applyReplacement($contents, $var, $value);
        if ($new_contents === null) {
            throw new \RuntimeException("Config variable '$var' not found in config.php");
        }

        file_put_contents($config_file, $new_contents);
        echo "$value\n";
    }
}
