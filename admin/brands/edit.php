<?php
/**
 * Admin - Edit brand.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM brands WHERE id = ?');
$stmt->execute([$id]);
$brand = $stmt->fetch();
if (!$brand) {
    adminFlash('error', 'Brand not found.');
    header('Location: index.php');
    exit;
}

$errors = [];

if (adminIsPost()) {
    adminRequireCsrf();

    $name = trim(adminPost('name'));
    $description = trim(adminPost('description'));
    $sortOrder = (int)adminPost('sort_order', 0);
    $status = isset($_POST['status']) ? 1 : 0;
    $removeLogo = isset($_POST['remove_logo']);

    if (mb_strlen($name) < 2) {
        $errors[] = 'Brand name is required (min 2 characters).';
    }

    $imagePath = null;
    if (empty($errors) && !empty($_FILES['logo']['name'])) {
        [$ok, $path, $msg] = adminUploadImage($_FILES['logo'], 'brands');
        if ($ok) {
            $imagePath = $path;
        } else {
            $errors[] = $msg;
        }
    }

    if (empty($errors)) {
        if ($imagePath) {
            if ($brand['logo']) {
                adminDeleteUploaded($brand['logo']);
            }
            $pdo->prepare('UPDATE brands SET name=?, logo=?, description=?, status=?, sort_order=? WHERE id=?')
                ->execute([$name, $imagePath, $description ?: null, $status, $sortOrder, $id]);
        } else {
            $logo = $removeLogo ? null : $brand['logo'];
            if ($removeLogo && $brand['logo']) {
                adminDeleteUploaded($brand['logo']);
            }
            $pdo->prepare('UPDATE brands SET name=?, logo=?, description=?, status=?, sort_order=? WHERE id=?')
                ->execute([$name, $logo, $description ?: null, $status, $sortOrder, $id]);
        }
        adminFlash('success', 'Brand updated.');
        header('Location: index.php');
        exit;
    }
}

$adminTitle = 'Edit Brand';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Edit Brand</h3><a class="abtn abtn-secondary" href="index.php">Back to list</a></div>
  <div class="card-body">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
      <?php echo adminCsrfField(); ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?php echo e($brand['name']); ?>" required>
        </div>
        <div class="form-field">
          <label>Slug</label>
          <input type="text" value="<?php echo e($brand['slug']); ?>" disabled>
        </div>
        <div class="form-field">
          <label>Sort Order</label>
          <input type="number" name="sort_order" value="<?php echo (int)$brand['sort_order']; ?>">
        </div>
        <div class="form-field full">
          <label>Description</label>
          <textarea name="description" rows="3"><?php echo e($brand['description']); ?></textarea>
        </div>
        <div class="form-field full">
          <label>Logo</label>
          <?php if ($brand['logo'] && is_file(ROOT_PATH . '/' . $brand['logo'])): ?>
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
            <img src="<?php echo e(BASE_URL . '/' . $brand['logo']); ?>" alt="" class="thumb" style="width:60px;height:60px;object-fit:cover;border-radius:50%;">
            <label class="checkbox-field"><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
          </div>
          <?php endif; ?>
          <input type="file" name="logo" accept="image/*" data-preview="editBrandPreview">
          <div class="image-preview" id="editBrandPreview"></div>
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" <?php echo (int)$brand['status'] ? 'checked' : ''; ?>> Active</label>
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