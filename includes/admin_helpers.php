<?php
function save_product_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('The image upload failed.');
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) throw new RuntimeException('Choose an image smaller than 3 MB.');
    $imageInfo=getimagesize($file['tmp_name']);
    $fileInfo=finfo_open(FILEINFO_MIME_TYPE);
    $mime=$fileInfo ? finfo_file($fileInfo,$file['tmp_name']) : '';
    if($fileInfo)finfo_close($fileInfo);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!$imageInfo||!isset($extensions[$mime])||($imageInfo['mime']??'')!==$mime)throw new RuntimeException('Upload a valid JPG, PNG or WebP image.');
    $directory=dirname(__DIR__).'/assets/uploads';
    if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory))throw new RuntimeException('The image upload folder could not be created.');
    $filename=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$filename))throw new RuntimeException('The product image could not be saved.');
    return 'assets/uploads/'.$filename;
}

function make_slug(string $value): string
{
    $slug=strtolower(trim($value));
    $slug=preg_replace('/[^a-z0-9]+/','-',$slug);
    return trim((string)$slug,'-') ?: 'item-'.bin2hex(random_bytes(4));
}
