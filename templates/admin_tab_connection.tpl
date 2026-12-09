<fieldset><legend>{$mod->Lang('connection_legend')|escape}</legend>
{if $token_expiry}
{form_start action='defaultadmin'}
<input type="hidden" name="{$actionid}siteagent_nonce" value="{$nonce|escape}">
<div class="pageoverflow">
  <p class="pageinput"><input type="submit" class="pagebutton" name="{$actionid}disconnect" value="{$mod->Lang('disconnect')|escape}"></p>
</div>
{form_end}
{else}
<p class="info-box info">{$mod->Lang('start_oauth')|escape}</p>
{/if}
<div class="sa-row">
  <div class="pageoverflow">
    <p class="pagetext">{$mod->Lang('status')|escape}:</p>
    <p class="pageinput"><strong>{$token_status|escape}</strong></p>
  </div>
  {if $token_expiry}
  <div class="pageoverflow">
    <p class="pagetext">{$mod->Lang('expires')|escape}:</p>
    <p class="pageinput">{$token_expiry|escape}</p>
  </div>
  {/if}
</div>
<div class="sa-row sa-row--1">
  <div class="pageoverflow">
    <p class="pagetext">{$mod->Lang('endpoint')|escape}:</p>
    <p class="pageinput"><code>{$endpoint|escape}</code></p>
  </div>
</div>
</fieldset>
