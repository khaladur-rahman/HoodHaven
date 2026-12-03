<?php
require_once dirname(__DIR__).'/config/config.php';require_admin();require_once dirname(__DIR__).'/includes/admin_helpers.php';
$pageTitle='Products';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$action=(string)($_POST['action']??'save');
    if($action==='delete'){$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);if($id){$statement=db()->prepare('DELETE FROM products WHERE id=?');$statement->bind_param('i',$id);$statement->execute();flash('Product deleted.');}redirect('admin/products.php');}
    $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT)?:0;
    $categoryId=filter_var($_POST['category_id']??0,FILTER_VALIDATE_INT)?:0;
    $sku=strtoupper(trim((string)($_POST['sku']??'')));$name=trim((string)($_POST['name']??''));$description=trim((string)($_POST['description']??''));
    $price=filter_var($_POST['price']??null,FILTER_VALIDATE_FLOAT);$stock=filter_var($_POST['stock']??null,FILTER_VALIDATE_INT);
    $sizes=trim((string)($_POST['sizes']??''));$colors=trim((string)($_POST['colors']??''));$featured=isset($_POST['is_featured'])?1:0;$active=isset($_POST['is_active'])?1:0;
    try{$newImage=save_product_image($_FILES['image']??[]);}catch(RuntimeException $exception){$newImage=null;$error=$exception->getMessage();}
    if(!$error&&($name===''||mb_strlen($name)>180))$error='Enter a product name (up to 180 characters).';
    elseif(!$error&&($sku===''||mb_strlen($sku)>50||!preg_match('/^[A-Z0-9-]+$/',$sku)))$error='Enter a SKU using letters, numbers and hyphens (up to 50 characters).';
    elseif(!$error&&!$categoryId)$error='Choose one of the four store categories.';
    elseif(!$error&&($description===''||$price===false||$price<0||$price>99999999||$stock===false||$stock<0))$error='Enter a description, a non-negative price and a valid stock count.';
    elseif(!$error&&(mb_strlen($sizes)>150||mb_strlen($colors)>200||$sizes===''||$colors===''))$error='Add at least one size and color.';
    elseif(!$error&&(count(array_filter(array_map('trim',explode(',',$sizes)),static function($option){return $option===''||mb_strlen($option)>30||strpos($option,'|')!==false;}))>0||count(array_filter(array_map('trim',explode(',',$colors)),static function($option){return $option===''||mb_strlen($option)>30||strpos($option,'|')!==false;}))>0))$error='Each size and color must be non-empty, 30 characters or fewer, and cannot contain a pipe character.';
    elseif(!$error&&$categoryId){$check=db()->prepare('SELECT id FROM categories WHERE id=?');$check->bind_param('i',$categoryId);$check->execute();if(!$check->get_result()->fetch_assoc())$error='Choose an existing category.';}
    if(!$error){
        $slug=make_slug($name);
        try{
            if($id){
                if($newImage){$statement=db()->prepare('UPDATE products SET category_id=NULLIF(?,0),sku=?,name=?,slug=?,description=?,price=?,stock=?,sizes=?,colors=?,image=?,is_featured=?,is_active=? WHERE id=?');$statement->bind_param('issssdisssiii',$categoryId,$sku,$name,$slug,$description,$price,$stock,$sizes,$colors,$newImage,$featured,$active,$id);}
                else{$statement=db()->prepare('UPDATE products SET category_id=NULLIF(?,0),sku=?,name=?,slug=?,description=?,price=?,stock=?,sizes=?,colors=?,is_featured=?,is_active=? WHERE id=?');$statement->bind_param('issssdissiii',$categoryId,$sku,$name,$slug,$description,$price,$stock,$sizes,$colors,$featured,$active,$id);}
                $statement->execute();$productId=$id;
            }else{
                $image=$newImage??'';
                $statement=db()->prepare('INSERT INTO products (category_id,sku,name,slug,description,price,stock,sizes,colors,image,is_featured,is_active) VALUES (NULLIF(?,0),?,?,?,?,?,?,?,?,?,?,?)');
                $statement->bind_param('issssdisssii',$categoryId,$sku,$name,$slug,$description,$price,$stock,$sizes,$colors,$image,$featured,$active);$statement->execute();$productId=(int)db()->insert_id;
            }
            if($newImage){$imageStatement=db()->prepare('INSERT INTO product_images (product_id,image_path,alt_text) VALUES (?,?,?)');$imageStatement->bind_param('iss',$productId,$newImage,$name);$imageStatement->execute();}
            flash('Product saved.');redirect('admin/products.php');
        }catch(mysqli_sql_exception $exception){if($exception->getCode()===1062)$error='That product name or SKU is already in use.';else throw $exception;}
    }
}
$editId=filter_input(INPUT_GET,'edit',FILTER_VALIDATE_INT);$edit=null;if($editId){$statement=db()->prepare('SELECT * FROM products WHERE id=?');$statement->bind_param('i',$editId);$statement->execute();$edit=$statement->get_result()->fetch_assoc();}
$categories=db()->query("SELECT id,slug FROM categories ORDER BY FIELD(slug,'mens-hoodies','mens-children-hoodies','girls-hoodies','girls-children-hoodies')")->fetch_all(MYSQLI_ASSOC);
$products=db()->query('SELECT p.*,c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC')->fetch_all(MYSQLI_ASSOC);
require dirname(__DIR__).'/includes/admin_header.php';
?>
<h1>Products</h1><p>Add and maintain the items in your storefront.</p>
<form class="admin-form" method="post" enctype="multipart/form-data" action="<?= e(url('admin/products.php'.($edit?('?edit='.(int)$edit['id']):''))) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><h2><?= $edit?'Edit product':'Add product' ?></h2><?php if($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <div class="inline-fields"><div class="form-group"><label for="sku">SKU</label><input class="field" id="sku" name="sku" maxlength="50" pattern="[A-Za-z0-9-]+" value="<?= e($_POST['sku']??$edit['sku']??'') ?>" required></div><div class="form-group"><label for="name">Name</label><input class="field" id="name" name="name" maxlength="180" value="<?= e($_POST['name']??$edit['name']??'') ?>" required></div></div>
    <div class="form-group"><label for="category">Category</label><select id="category" name="category_id" required><?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($_POST['category_id']??$edit['category_id']??0)===(int)$category['id']?'selected':'' ?>><?= e(category_display_name($category['slug']) ?? 'HoodHaven') ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="4" required><?= e($_POST['description']??$edit['description']??'') ?></textarea></div>
    <div class="inline-fields"><div class="form-group"><label for="price">Price (৳)</label><input class="field" id="price" type="number" step="0.01" min="0" name="price" value="<?= e($_POST['price']??$edit['price']??'') ?>" required></div><div class="form-group"><label for="stock">Stock</label><input class="field" id="stock" type="number" min="0" name="stock" value="<?= e($_POST['stock']??$edit['stock']??'0') ?>" required></div></div>
    <div class="inline-fields"><div class="form-group"><label for="sizes">Sizes (comma-separated)</label><input class="field" id="sizes" name="sizes" maxlength="150" value="<?= e($_POST['sizes']??$edit['sizes']??'S,M,L,XL') ?>" required></div><div class="form-group"><label for="colors">Colors (comma-separated)</label><input class="field" id="colors" name="colors" maxlength="200" value="<?= e($_POST['colors']??$edit['colors']??'Black') ?>" required></div></div>
    <div class="form-group"><label for="image">Product image (JPG, PNG or WebP; up to 3 MB) <?= $edit?' — leave blank to keep current image':'' ?></label><input class="field" id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
    <label style="display:inline-flex;gap:8px;margin:6px 15px 16px 0"><input type="checkbox" name="is_featured" value="1" <?= !empty($_POST)?(isset($_POST['is_featured'])?'checked':''):(!empty($edit['is_featured'])?'checked':'') ?>> Featured</label><label style="display:inline-flex;gap:8px;margin:6px 0 16px"><input type="checkbox" name="is_active" value="1" <?= !empty($_POST)?(isset($_POST['is_active'])?'checked':''):(!isset($edit['is_active'])||(int)$edit['is_active']===1?'checked':'') ?>> Active in shop</label><br>
    <button class="button" type="submit">Save product</button><?php if($edit): ?> <a class="button button-outline" href="<?= e(url('admin/products.php')) ?>">Cancel</a><?php endif; ?>
</form>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($products as $product): ?><tr><td><?= e($product['sku']) ?></td><td><?= e($product['name']) ?></td><td><?= e(category_display_name((string)($product['category_slug']??'')) ?? '—') ?></td><td><?= money($product['price']) ?></td><td><?= (int)$product['stock'] ?></td><td><?= (int)$product['is_active']?'Active':'Hidden' ?></td><td><div class="admin-actions"><a class="button button-small" href="<?= e(url('admin/products.php?edit='.(int)$product['id'])) ?>">Edit</a><form method="post" action="<?= e(url('admin/products.php')) ?>" onsubmit="return confirm('Delete this product?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button class="button button-small button-outline" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?></tbody></table></div>
<?php require dirname(__DIR__).'/includes/admin_footer.php'; ?>
