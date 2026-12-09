# SiteAgent module reference

Working notes for the SiteAgent CMSMS module (version 0.3.0, work in progress). Read this before changing the module.

Location: `modules/SiteAgent` on cmsmadesimple.local (Windows UNC `\\wsl.localhost\Ubuntu-24.04\home\pixelsolutions\sites\cmsmadesimple.local\modules\SiteAgent`, WSL `/home/pixelsolutions/sites/cmsmadesimple.local/modules/SiteAgent`). The module is NOT under git. Make a copy before large edits.

## What it does

SiteAgent hosts an HTTP MCP endpoint (`/siteagent/mcp`, Streamable HTTP) inside CMSMS, with its own OAuth server. An MCP client (Codex, Kiro CLI and similar) signs in through the CMSMS admin login and then gets tools:

- Native tools for pages, settings and `module_commands`.
- CLI commands discovered from installed sibling modules, run through a PHP port of the cmscli runtime. cmscli does not need to be installed.
- The cmscli built-in commands that SiteAgent exposes. They ship in `lib/cliport`, so cmscli is not needed.

An admin decides which commands are exposed by ticking them on the MCP commands tab.

Requirements: HTTPS, Apache mod_rewrite, PHP sodium, CMSMS 2.2.24 or later, a working viewable default page (the route runs through the front controller). Use `php8.3` on this host. The default `php` is 8.5 and lacks curl and mbstring.

## Files

| Path | Purpose |
|---|---|
| `SiteAgent.module.php` | Module class. Constants `CONNECT = 'Use SiteAgent'`, `MANAGE = 'Manage SiteAgent Commands'`. Registers the routes. Admin section `siteadmin`. `GetHelp()` returns `help.html`. |
| `action.defaultadmin.php` | Admin page and the OAuth consent step. Builds the command list, saves the selection, disconnect. |
| `action.mcp.php` | MCP endpoint. Do not change its external behavior. |
| `action.oauth.php` | OAuth metadata, registration, authorize and token endpoints. |
| `method.install.php` | Creates the two permissions and writes the default selection. |
| `method.uninstall.php`, `method.upgrade.php` | Lifecycle. |
| `lib/class.SiteAgentOAuth.php` | Client registration rules, PKCE, grants and expiry. |
| `lib/class.SiteAgentSelection.php` | Saved selection, key formats, default commands, grouping. |
| `lib/class.SiteAgentCommandCatalog.php` | Discovers commands from active sibling modules and cmscli built-ins. Read-only and destructive name hints. |
| `lib/class.SiteAgentCli.php` | Argument layout, `entries()`, running discovered commands. Holds `BUILTINS`, the permission table for cmscli built-ins. |
| `lib/class.SiteAgentCliRuntime.php`, `class.SiteAgentCliApp.php` | Pick the real cmscli classes or the ported ones. |
| `lib/class.SiteAgentTools.php` | Native tools (`pages_*`, `module_commands` and the original get and update tools). |
| `lib/class.SiteAgentPages.php`, `CmscliPageOperations.php` | Page operations. |
| `lib/class.SiteAgentDeployment.php` | Operation-ID based commands (design, GCB, stylesheet, template, UDT, event). Reads `lib/deployment-operations.php`. |
| `lib/class.SiteAgentDatabaseBackup.php` | `db-dump` (runs `mysqldump` through `proc_open` with an argument array, no shell). |
| `lib/cliport/` | Ported cmscli runtime and the exposed built-in commands (`CMSMS/CLI/Commands`, `doc/about.txt`). See below. |
| `templates/` | `defaultadmin.tpl`, `admin_tab_connection.tpl`, `admin_tab_commands.tpl`, `consent.tpl`. |
| `assets/` | `consent.css` and images. The consent page is deliberately custom styled. |
| `lang/en_US.php` | All strings. Only English exists. |
| `help.html` | In-admin help (client setup, discovery, troubleshooting). |
| `docs/README.md` | Long-form description. |
| `tests/` | Isolated CLI tests, a live e2e test and a fixture helper. |
| `mcp/.htaccess`, `tests/.htaccess` | Block direct web access. |

There is no `client/` folder. The Codex and Claude plugin files, `configure.py` and `siteagent-local.zip` were removed, because a client connects by adding the endpoint URL and signing in with OAuth. Do not document or reference them. `tests/e2e.py` still uses the legacy client id `siteagent-local` for its OAuth checks.

## Class loading

Lib classes are named lib/class.<ClassName>.php. The CMSMS autoloader (lib/autoloader.php) loads them on first use from any loaded module, so do not add equire_once for them. Only these explicit loads remain, each for a reason:

- The cmscli phar autoload and lib/cliport/autoload.php (in class.SiteAgentCliRuntime.php and class.SiteAgentPages.php).
- class.SiteAgentCliApp.php inside SiteAgentCliRuntime::ensure(). It extends CMSMS\CLI\App, so it can only load after the runtime is set up. Never reference it before ensure().
- CmscliPageOperations.php (namespaced CMSMS\CLI, not autoloadable) and the command files read from the phar directory.
- The route handlers in the module class require the action files, and method.upgrade.php requires method.install.php.

The isolated tests register their own small autoloader for lib/class.*.php.

## Permissions and authorization

- `Use SiteAgent` (`CONNECT`): allowed to connect a client.
- `Manage SiteAgent Commands` (`MANAGE`): may save the site-wide command selection. The admin nav item shows if either permission is held.
- Discovered sibling commands: the admin's tick is the only gate. It is checked on the server for every call. A command that is not ticked, or belongs to a module that is not installed and active, cannot be run even if its name is sent directly. Per-user CMSMS permissions are not checked again for these commands. This was a deliberate choice, because cmscli commands carry no permission metadata.
- cmscli built-ins and native tools: still use the connected user's CMSMS permissions (`SiteAgentCli::BUILTINS`, `SiteAgentDeployment::PERMISSIONS`). Some need group membership (for example `config-set` needs the administrator group).
- No shell is used to run commands. Arguments are passed as an argv array to the ported GetOpt parser.

## Command selection

Stored in the module preference `mcp_command_selection` (JSON list of keys, via `SetPreference`). Key formats:

- `tool/<name>`: a native tool.
- `run/<Module>/<command>`: a callable CLI command (discovered or built-in under module `CMSCLI`).
- `cli/<Module>/<command>`: informational inventory only.

`SiteAgentSelection::saved()` returns `null` when nothing is saved. In that state native tools stay on and discovered commands are off. Saving an empty list disables everything.

Defaults at install: `method.install.php` writes the selection when it is empty. It contains all native `tool/...` keys plus the core CMSCLI commands named in `SiteAgentSelection::DEFAULT_COMMANDS`: `about`, `site-info`, `module-list`, `template-list`, `stylesheet-list`, `design-list`. Commands from other modules are never defaults, because those modules may not be installed. Only built-in commands that were actually discovered are added. If discovery fails at install, the selection stays unset. Upgrades and existing installs are not touched. Known weakness: the native tool keys come from `SiteAgentTools::available()`, so they depend on the installing user's permissions.

Admin tab hints (display only, never an authorization decision):

- Destructive: command name contains `delete`, `remove` or `del` as a word (`SiteAgentCommandCatalog::DESTRUCTIVE`). Shown as a red warning icon with a tooltip.
- Read-only: name has a reading word (`READ_WORDS`) and no writing word (`WRITE_WORDS`) in `SiteAgentCommandCatalog`. Used only by the Select read-only button. Names are a guess. For example `mcheck-scan` saves a report in the database.

Buttons on the commands tab: Save selection, Select all, Select none, Select read-only. The selection form carries a revision hash and a one-time nonce. A stale revision is rejected with `selection_stale`.

## Pages

There is one set of page tools: the native pages_* tools (pages_list, pages_read, pages_create, pages_edit, plus the original pages_get and pages_update). The cmscli content-* built-ins (content-list, content-get, content-create, content-edit, content-delete) were removed from SiteAgentCli::BUILTINS along with the code that wrapped them, so they are not exposed. There is no page delete tool. Saved un/CMSCLI/content-* keys are ignored.

## Command discovery and lib/cliport

`SiteAgentCommandCatalog::read()` uses `ModuleOperations::get_modules_with_capability('clicommands')`, keeps active modules, and calls each module's `get_cli_commands($app)`. It reads names, options and operands from the command objects. A command name must match `^[a-z][a-z0-9-]{0,63}$`, must not collide with a reserved or built-in name, and the first module to claim a name wins (duplicates are written to the CMSMS audit log).

The CMSCLI group is read from `SiteAgentCliRuntime::commandsDirectory()`: the real package's `Commands` directory when `cmscli.phar` is loaded, otherwise `lib/cliport/CMSMS/CLI/Commands`. Only commands in `SiteAgentCli::builtins()` become rows, so the rows are identical in both modes. The built-ins are loaded only by catalog reads, not on module load. `lib/cliport` is a copy of the cmscli runtime so this works without the phar:

- `GetOpt/`: ulrichsg/getopt-php v4.0.4 (MIT). `GetOpt.php` was split into a trait, `GetOptArrayAccess.php`, to avoid a large-file finding. `Help.php` no longer calls `tput`.
- `CMSMS/CLI/`: cmscli source (GPL-2.0-or-later), unchanged except `App.php` (CLI-only methods removed).
- `CMSMS/CLI/Commands/`: the 63 cmscli built-ins that SiteAgent can run (keys of `SiteAgentCli::BUILTINS` plus `SiteAgentDeployment::PERMISSIONS`), GPL-2.0-or-later, headers kept. Each web-request adaptation carries a `SiteAgent:` comment and is listed in `lib/cliport/README.txt`: no file output, no stdin, no URL probe, `db-dump` and `template-file-*` `handle()` disabled (SiteAgentDatabaseBackup and SiteAgentDeployment do that work), `about` reads `doc/about.txt`.
- Not copied: the other 13 built-ins (`content-*`, `db-import`, `db-reset`, `cmsms-download`, `module-purge`, `module-pref-*`, `module-install-xml`, `module-package-xml`), the help template and `Utils.php`. Their names stay reserved (`SiteAgentCommandCatalog::CMSCLI_OTHER`). If a new name is added to `BUILTINS` or `PERMISSIONS`, port its file too, or the catalog silently omits it. The isolated discovery test fails in that case.
- `autoload.php` loads the `GetOpt\` and `CMSMS\CLI\` namespaces from this folder.

The `about` text comes from `SiteAgentCliRuntime::aboutFile()`.

A sibling command that needs cmscli features the port does not provide fails inside a try and is listed as unavailable.

## OAuth and MCP

Routes (registered in the module class): `siteagent/mcp`, `siteagent/resource`, `siteagent/authorize`, `siteagent/token`, `siteagent/register`, `.well-known/oauth-protected-resource/siteagent/mcp`, `.well-known/oauth-authorization-server/siteagent`.

Rules enforced in `SiteAgentOAuth` and `action.oauth.php`:

- Public clients only (`token_endpoint_auth_method = none`), authorization code with PKCE S256. No other grant types.
- Dynamic registration needs exactly one redirect URI. It must be `http://127.0.0.1:PORT` or `http://localhost:PORT` with path `/callback` or `/oauth/callback` (optional `/id` suffix). The port may vary. The client id is a hash of the root URL, host and path.
- Authorize requires `resource` equal to `<root_url>/siteagent/mcp` and no `scope`.
- The authorize step sends the user to the admin page with a signed pending request, where they pick a duration and approve. The consent page is `consent.tpl` plus `assets/consent.css`.
- Grants are stored per user (`siteagent_grant` user pref) and expire. Logging out of CMSMS does not end a connection. Disconnect on the Connection tab does.
- A request with no token gets 401 with `WWW-Authenticate: Bearer resource_metadata="<root>/siteagent/resource"`.

Verified: Kiro CLI registered successfully after the `localhost` and `/oauth/callback` change. Registration with `http://localhost:58791/oauth/callback` returns 201. The full sign-in and a tool call through Kiro or Codex were not confirmed.

Local TLS: cmsmadesimple.local uses an mkcert certificate. Clients must trust the mkcert root (for example `SSL_CERT_FILE`). Windows `curl` needs `--ssl-no-revoke`.

Kiro CLI config (global `C:\Users\h_mag\.kiro\settings\mcp.json`):

```json
{ "mcpServers": { "siteagent": { "url": "https://cmsmadesimple.local/siteagent/mcp" } } }
```

Do not add a `headers` entry. Client log for connection errors: `C:\Users\h_mag\.kiro\logs\<session>\mcp.log`.

## Admin UI conventions

Follow `modules/StoreFront/docs/developer-guide-admin-ui.md`:

- Plain `<input type="submit" class="pagebutton">` buttons. The theme styles submit inputs automatically. `data-ui-icon` adds an icon. Buttons sit in a `pageinput`-only row at the top.
- Fields use `pageoverflow`, `pagetext` and `pageinput`. Messages use `info-box info`.
- Layout classes are defined in `defaultadmin.tpl`: `sa-row` (two column grid), `sa-row--1` (one column), `sa-columns` (CSS columns for the module groups), `sa-danger` (warning icon). They collapse to one column below 900px. The CSS is wrapped in `{literal}`.
- `consent.tpl` is deliberately not admin styled.
- All strings go through `$mod->Lang()`. Logging uses `audit('', 'SiteAgent', $message)`, not `error_log`.

## Testing

Run from the module directory with `php8.3`:

```
php8.3 tests/cli-contracts.php
php8.3 tests/discovery-contracts.php
php8.3 tests/deployment-contracts.php
```

`php8.3 -l <file>` for every changed PHP file. `tests/e2e.py` needs a live admin session. Run it as www-data: `/usr/bin/python3 modules/SiteAgent/tests/e2e.py`. It creates temporary accounts and records and restores the site name and command selection. It was edited but never run in this work.

ModuleChecker (run from the site root, `php8.3` is required):

```
cd /home/pixelsolutions/sites/cmsmadesimple.local && php8.3 modules/cmscli/cmscli.phar --nopermcheck mcheck-scan SiteAgent
```

Last scan (after the ported built-ins): see the findings below. Before: 86/100 was recorded earlier, and a re-run showed `missing_required_metadata` (GetName) and `moduleinfo_mincms_mismatch` too. The ported built-ins add findings in `lib/cliport/CMSMS/CLI/Commands` (external_service for `ModuleInstall` and `CmsmsLatestVersion`, db_query_in_loop, empty_catch, deep_nesting, adminlog table, generic preference key); they are cmscli code kept unchanged on purpose. Accepted exceptions from before: `proc_open` in `class.SiteAgentDatabaseBackup.php` (argument array, no shell), hidden `mcp/.htaccess`, and raw `$_POST`/`$_GET` in `SiteAgent.module.php` and `action.oauth.php` (the OAuth and MCP endpoints read the raw request). The score was not re-run after the install defaults, destructive icon and `audit()` changes.

## Working notes

- Run WSL commands with `wsl bash -lc`. Quoted pipes, `$` and `<` break when passed from PowerShell. Put anything complex in a script file.
- Never reset or reinstall cmsmadesimple.local.
- Do not bump the version without being asked.
- Do not change the external behavior of `action.mcp.php` and `action.oauth.php`.
- Folders outside the module hold backups from earlier refactors: `F:\cmsms.com\.agents\tasks\siteagent-discovery`, `siteagent-cliport`. A `.agents` folder also sits inside the module. None of these should ship (`.distignore` exists).

## Known issues and open decisions

- Duplicate command names: the LISE instance modules (`LISEMyProducts`, `LISETestArticles`) declare the same command names as each other. Only the first module keeps them. Each catalog read writes an audit entry per duplicate, so the admin log grows on every admin load and `tools/list`. Decide whether to log once or skip.
- Install-time tool keys depend on the installing user's permissions (see Command selection).
- `module-pref-get` and `module-pref-set` were removed from the built-ins when the contracts were deleted.
- The Codex setup steps in `help.html` were written from the app dialog and Codex docs from memory. They were not run against Codex.
- Discovered commands have no extra per-user permission check or confirmation, even for destructive ones.
- Only `lang/en_US.php` exists. New strings added this session: `select_none`, `select_readonly`. `commands_readonly` was removed.
