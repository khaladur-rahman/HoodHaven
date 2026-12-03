<?php
require_once dirname(__DIR__).'/config/config.php';require_admin();
$pageTitle='Categories';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
    $description=trim((string)($_POST['description']??''));
    if(!$id)$error='Choose a valid category.';
    elseif(mb_strlen($description)>500)$error='Description must be 500 characters or fewer.';
    else{$statement=db()->prepare("UPDATE categories SET description=? WHERE id=? AND slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies')");$statement->bind_param('si',$description,$id);$statement->execute();flash('Category description saved.');redirect('admin/categories.php');}
}
$editId=filter_input(INPUT_GET,'edit',FILTER_VALIDATE_INT);$edit=null;
if($editId){$statement=db()->prepare("SELECT * FROM categories WHERE id=? AND slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies')");$statement->bind_param('i',$editId);$statement->execute();$edit=$statement->get_result()->fetch_assoc();}
$categories=db()->query("SELECT c.id,c.slug,c.description,COUNT(CASE WHEN p.is_active=1 THEN 1 END) AS active_products FROM categories c LEFT JOIN products p ON p.category_id=c.id WHERE c.slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies') GROUP BY c.id,c.slug,c.description ORDER BY FIELD(c.slug,'mens-hoodies','mens-children-hoodies','girls-hoodies','girls-children-hoodies')")->fetch_all(MYSQLI_ASSOC);
require dirname(__DIR__).'/includes/admin_header.php';
?>
<h1>Product categories</h1><p>The store uses these four fixed categories. Product counts include active products only.</p>
<?php if($edit): ?><form class="admin-form" method="post" action="<?= e(url('admin/categories.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><h2><?= e(category_display_name((string)$edit['slug']) ?? 'HoodHaven') ?></h2><div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3" maxlength="500"><?= e($edit['description']) ?></textarea></div><button class="button" type="submit">Save description</button> <a class="button button-outline" href="<?= e(url('admin/categories.php')) ?>">Cancel</a></form><?php endif; ?>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Category</th><th>Slug</th><th>Active products</th><th>Description</th><th></th></tr></thead><tbody><?php foreach($categories as $category): ?><tr><td><?= e(category_display_name($category['slug']) ?? 'HoodHaven') ?></td><td><?= e($category['slug']) ?></td><td><strong><?= (int)$category['active_products'] ?></strong></td><td><?= e($category['description']) ?></td><td><a class="button button-small" href="<?= e(url('admin/categories.php?edit='.(int)$category['id'])) ?>">Edit description</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php require dirname(__DIR__).'/includes/admin_footer.php'; ?>
