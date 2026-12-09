<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI;

if (!defined('CMS_VERSION')) exit;

// Shared by the CMSCLI commands and the SiteAgent HTTP adapter.
// Callers resolve options and authorize the requested operation.
final class PageOperations
{
    public static function rows($db, array $where, array $params)
    {
        $sql = 'SELECT c.content_id, c.content_name, c.content_alias, c.type, c.template_id, c.hierarchy, c.active, c.parent_id FROM '.CMS_DB_PREFIX.'content c';
        if ($where) $sql .= ' WHERE '.implode(' AND ', $where);
        return $db->GetArray($sql.' ORDER BY c.hierarchy', $params);
    }

    public static function create($type, $title, $parent, $template, $owner, $active, $visible, $menu, $alias, $content)
    {
        $obj = \ContentOperations::get_instance()->CreateNewContent($type);
        if (!$obj) throw new \RuntimeException("Unknown content type '$type'");
        $obj->SetName($title);
        $obj->SetParentId($parent);
        $obj->SetTemplateId($template);
        $obj->SetOwner($owner);
        $obj->SetLastModifiedBy($owner);
        $obj->SetActive($active);
        $obj->SetShowInMenu($visible);
        $obj->SetMenuText($menu);
        $obj->SetAlias($alias ?: null, !$alias);
        if ($content !== null) $obj->SetPropertyValue('content_en', $content);
        $obj->Save();
        if ($obj->Id() < 1) throw new \RuntimeException('Failed to create page');
        return $obj;
    }

    public static function applyText($page, $title, $content)
    {
        if ($title !== null) $page->SetName($title);
        if ($content !== null) $page->SetPropertyValue('content_en', $content);
    }
}
