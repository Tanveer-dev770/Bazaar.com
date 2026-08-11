<?php
/**
 * Admin - Edit category.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
$stmt->execute([$id]);
$cat = $stmt->fetch();
if (!$cat) {
    adminFlash('error', 'Category not found.');
    header('Location: index.php');
    exit;
}

$errors = [];

if (adminIsPost()) {
    adminRequireCsrf();

    $name = trim(adminPost('name'));
    $slug = trim(adminPost('slug'));
    $parentId = (int)adminPost('parent_id', 0);
    $sortOrder = (int)adminPost('sort_order', 0);
    $showOnHome = isset($_POST['show_on_home']) ? 1 : 0;
    $status = isset($_POST['status']) ? 1 : 0;
    $description = trim(adminPost('description'));

    if (mb_strlen($name) < 2) {
        $errors[] = 'Category name is required (min 2 characters).';
    }

    if ($parentId === $id) {
        $errors[] = 'A category cannot be its own parent.';
    }

    // avoid circular parent
    if (empty($errors)) {
        $checkParent = $cat;
        $cur = $parentId;
        $guard = 0;
        while ($cur > 0 && $guard++ < 20) {
            if ($cur === $id) {
                $errors[] = 'Cannot set a sub-category as parent (circular reference).';
                break;
            }
            $st = $pdo->prepare('SELECT parent_id FROM categories WHERE id = ?');
            $st->execute([$cur]);
            $cur = (int)($st->fetchColumn() ?: 0);
        }
    }

    if ($slug === '') {
        $slug = slugify($name);
    }
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $id]);
        if ($stmt->fetch()) {
            $errors[] = 'Another category uses this slug.';
        }
    }

    $imagePath = null;
    if (empty($errors) && !empty($_FILES['image']['name'])) {
        [$ok, $path, $msg] = adminUploadImage($_FILES['image'], 'categories');
        if ($ok) {
            $imagePath = $path;
        } else {
            $errors[] = $msg;
        }
    }
    $removeImage = isset($_POST['remove_image']);

    if (empty($errors)) {
        if ($imagePath) {
            if ($cat['image']) {
                adminDeleteUploaded($cat['image']);
            }
            $pdo->prepare('UPDATE categories SET parent_id=?, name=?, slug=?, description=?, image=?, status=?, show_on_home=?, sort_order=? WHERE id=?')
                ->execute([$parentId ?: null, $name, $slug, $description ?: null, $imagePath, $status, $showOnHome, $sortOrder, $id]);
        } else {
            $img = $removeImage ? null : $cat['image'];
            if ($removeImage && $cat['image']) {
                adminDeleteUploaded($cat['image']);
            }
            $pdo->prepare('UPDATE categories SET parent_id=?, name=?, slug=?, description=?, image=?, status=?, show_on_home=?, sort_order=? WHERE id=?')
                ->execute([$parentId ?: null, $name, $slug, $description ?: null, $img, $status, $showOnHome, $sortOrder, $id]);
        }
        adminFlash('success', 'Category updated.');
        header('Location: index.php');
        exit;
    }
}

// parent dropdown
$all = $pdo->query('SELECT id, name, parent_id FROM categories ORDER BY COALESCE(parent_id,0), sort_order, name')->fetchAll();
$opt = '<option value="0">None (top level)</option>';
foreach ($all as $c) {
    if ((int)$c['id'] === $id) {
        continue;
    }
    $prefix = $c['parent_id'] ? '&nbsp;&nbsp;&mdash; ' : '';
    $sel = (int)$cat['parent_id'] === (int)$c['id'] ? ' selected' : '';
    $opt .= '<option value="' . (int)$c['id'] . '"' . $sel . '>' . $prefix . e($c['name']) . '</option>';
}

$adminTitle = 'Edit Category';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Edit Category</h3><a class="abtn abtn-secondary" href="index.php">Back to list</a></div>
  <div class="card-body">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
      <?php echo adminCsrfField(); ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?php echo e(adminPost('name', $cat['name'])); ?>" required>
        </div>
        <div class="form-field">
          <label>Slug</label>
          <input type="text" name="slug" value="<?php echo e(adminPost('slug', $cat['slug'])); ?>">
        </div>
        <div class="form-field">
          <label>Parent Category</label>
          <select name="parent_id"><?php echo $opt; ?></select>
        </div>
        <div class="form-field">
          <label>Sort Order</label>
          <input type="number" name="sort_order" value="<?php echo (int)$cat['sort_order']; ?>">
        </div>
        <div class="form-field full">
          <label>Description</label>
          <textarea name="description" rows="3"><?php echo e($cat['description']); ?></textarea>
        </div>
        <div class="form-field full">
          <label>Image</label>
          <?php if ($cat['image'] && is_file(ROOT_PATH . '/' . $cat['image'])): ?>
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
            <img src="<?php echo e(BASE_URL . '/' . $cat['image']); ?>" alt="" class="thumb" style="width:60px;height:60px;border-radius:8px;">
            <label class="checkbox-field"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
          </div>
          <?php endif; ?>
          <input type="file" name="image" accept="image/*" data-preview="editCatPreview">
          <div class="image-preview" id="editCatPreview"></div>
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" <?php echo (int)$cat['status'] ? 'checked' : ''; ?>> Active</label>
          <label class="checkbox-field"><input type="checkbox" name="show_on_home" value="1" <?php echo (int)$cat['show_on_home'] ? 'checked' : ''; ?>> Show on Home</label>
        </div>
      </div>
      <div class="mt-3" style="display:flex;gap:10px;">
        <button type="submit" class="abtn abtn-primary">Save Changes</button>
        <a class="abtn abtn-secondary" href="index.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>