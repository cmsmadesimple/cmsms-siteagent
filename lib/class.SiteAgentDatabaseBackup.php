<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
if (!defined('CMS_VERSION')) exit;
/** Store a prefix-scoped dump privately on the server. Never stream database contents over MCP. */
final class SiteAgentDatabaseBackup
{
    public static function create()
    {
        $config=cmsms()->GetConfig();
        $prefix=$config['db_prefix'];
        if (!is_string($prefix) || $prefix==='') throw new DomainException('A site table prefix is required');
        $tables=array_values(array_filter(cmsms()->GetDb()->GetCol('SHOW TABLES'),function ($name) use ($prefix) {
            return strpos($name,$prefix)===0;
        }));
        if (!$tables) throw new DomainException('No site tables found');
        $root=realpath(CMS_ROOT_PATH);
        $tmp=realpath(sys_get_temp_dir());
        if (!$tmp || !$root || $tmp===$root || strpos($tmp,$root.DIRECTORY_SEPARATOR)===0) throw new DomainException('Private temporary storage unavailable');
        $dir=$tmp.'/siteagent-'.substr(hash('sha256',$root),0,24);
        if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) throw new DomainException('Backup directory unavailable');
        if (is_link($dir) || fileowner($dir)!==posix_geteuid() || (fileperms($dir)&0077)) throw new DomainException('Backup directory is not private');
        $file=$dir.'/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(8)).'.sql';
        $out=fopen($file,'xb');
        if (!$out) throw new DomainException('Cannot create backup');
        try {
            if (!chmod($file,0600)) throw new RuntimeException('Cannot protect backup');
            $args=array_merge(['/usr/bin/mysqldump','--no-defaults','--single-transaction','--quick',
                '--host='.$config['db_hostname'],'--user='.$config['db_username'],'--',$config['db_name']],$tables);
            // proc_open with an array argv starts /usr/bin/mysqldump directly, without a shell, so no
            // argument is shell-parsed and escapeshellarg() is not needed. The binary path is fixed, the
            // table names come from SHOW TABLES, and the password is passed in the environment, not argv.
            $proc=proc_open($args,[0=>['file','/dev/null','r'],1=>$out,2=>['file','/dev/null','w']],$pipes,null,
                ['MYSQL_PWD'=>$config['db_password'],'PATH'=>'/usr/bin:/bin']);
            if (!is_resource($proc) || proc_close($proc)!==0 || !fflush($out) || fstat($out)['size']<1) throw new RuntimeException('Dump failed');
            return ['filename'=>basename($file),'server_path'=>$file,'bytes'=>fstat($out)['size']];
        } catch (Throwable $e) {
            unlink($file);
            throw new DomainException('Database backup did not complete');
        } finally {
            fclose($out);
        }
    }
}
