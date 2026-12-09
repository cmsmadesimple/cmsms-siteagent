Ported cmscli runtime, used when cmscli.phar is not installed.
GetOpt/      ulrichsg/getopt-php v4.0.4 (MIT, see GetOpt/LICENSE), copied from cmscli vendor/ (one change, see below).
CMSMS/CLI/   cmscli src (GPL-2.0-or-later) copied unchanged, except App.php (CLI-only methods removed).
CMSMS/CLI/Commands/  the cmscli built-in commands (cmscli src/Commands, GPL-2.0-or-later, original headers kept) that SiteAgent can run: the keys of SiteAgentCli::BUILTINS and SiteAgentDeployment::PERMISSIONS (63 commands). Origin: cmscli 2.0.3 (the sources shipped in modules/cmscli). The authorization tables stay in SiteAgentCli and SiteAgentDeployment. These files add no permission.
doc/about.txt  cmscli doc/about.txt, shown by the 'about' command.
Not copied: the other 13 built-ins (cmsms-download, content-create, content-delete, content-edit, content-get, content-list, db-import, db-reset, module-install-xml, module-package-xml, module-pref-get, module-pref-set, module-purge), the help template, and CMSMS/CLI/Utils.php (a URL probe).

Changes to copied files:
- GetOpt/src/Help.php no longer shells out to 'tput cols' to find the screen width (it falls back to 90 columns). SiteAgent never prints help.
- Commands/*: each change is marked with a "SiteAgent:" comment.
  About.php: reads doc/about.txt next to this folder, no Phar::running() or SCRIPT_FILENAME.
  DbDump.php: handle() disabled (it ran mysqldump through exec/passthru). SiteAgent runs SiteAgentDatabaseBackup for db-dump.
  TemplateFileExport.php, TemplateFileImport.php: handle() disabled. SiteAgentDeployment implements both itself.
  GcbGet, TemplateExport, UdtExport, DesignExport, StylesheetExport: the --file branch (file_put_contents to any path) throws. Output goes to stdout only.
  GcbSet, UdtImport, TemplateImport, StylesheetImport: reading php://stdin is replaced by a failed read. Only --file input works.
  SiteVerify.php: a URL as the checksum file is refused (no Utils::url_exists probe).
  ModuleActivate.php, ModuleDeactivate.php: SQL built with concatenation instead of interpolation. All heredocs (getLongDescription text, no variables) are nowdocs. Same output.
Unchanged but worth knowing: config-set writes config.php, module-hide and module-unhide rename module folders, module-install downloads packages, site-up and site-down touch tmp/cache/SITEDOWN. These behave as in cmscli and stay behind SiteAgent's permission checks and argument limits.
