<?php
if (!defined('CMS_VERSION')) exit;

final class SiteAgentMedia
{
    public static function tool()
    {
        return ['name'=>'media_upload_image','description'=>'Upload a JPEG or PNG of up to 45 KiB to the CMS images directory.',
            'inputSchema'=>['type'=>'object','properties'=>[
                'filename'=>['type'=>'string','description'=>'Simple filename ending in .jpg, .jpeg or .png'],
                'data_base64'=>['type'=>'string','maxLength'=>61440]],
                'required'=>['filename','data_base64'],'additionalProperties'=>false]];
    }

    public static function upload($uid,$args)
    {
        if (!check_permission($uid,'Use FileManager Advanced') || !SiteAgentSelection::allows('tool/media_upload_image'))
            throw new DomainException('Image upload unavailable');
        $name=$args['filename'] ?? null;
        $data=$args['data_base64'] ?? null;
        if (!is_array($args) || count($args)!==2 || !is_string($name) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,80}\.(png|jpe?g)$/iD',$name,$ext) ||
            !is_string($data) || strlen($data)>61440) throw new DomainException('Invalid image arguments');
        $bytes=base64_decode($data,true);
        $info=$bytes ? @getimagesizefromstring($bytes) : false;
        $png=strtolower($ext[1])==='png';
        if (!$info || $info[2]!==($png ? IMAGETYPE_PNG : IMAGETYPE_JPEG) || $info[0]*$info[1]>4000000)
            throw new DomainException('Unsupported image');
        $image=@imagecreatefromstring($bytes);
        if (!$image) throw new DomainException('Invalid image');
        $config=cmsms()->GetConfig();
        $root=realpath($config['uploads_path']);
        $dir=$root.'/images';
        if (!$root || realpath($dir)!==$dir) throw new DomainException('Images directory unavailable');
        $temp=tempnam($dir,'.siteagent-');
        if (!$temp) throw new DomainException('Could not write image');
        try {
            if (dirname($temp)!==$dir) throw new DomainException('Images directory unavailable');
            imagesavealpha($image,true);
            $ok=$png ? imagepng($image,$temp) : imagejpeg($image,$temp,90);
            if (!$ok || !chmod($temp,0644) || !@link($temp,$dir.'/'.$name)) throw new DomainException('Filename unavailable or image write failed');
        } finally {
            unlink($temp);
        }
        audit(0,'SiteAgent','Uploaded image '.$name.' by CMSMS user '.(int)$uid);
        return ['value'=>['url'=>rtrim(parse_url($config['uploads_url'],PHP_URL_PATH),'/').'/images/'.$name]];
    }
}
