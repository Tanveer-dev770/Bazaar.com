<?php
/**
 * Admin - Edit banner.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$id = (int)adminGet('id', 0);

$stmt = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
$stmt->execute([$id]);
$banner = $stmt->fetch();
if (!$banner) {
    adminFlash('error', 'Banner not found.');
    header('Location: index.php');
    exit;
}

$errors = [];

if (adminIsPost()) {
    adminRequireCsrf();

    $title = trim(adminPost('title'));
    $subtitle = trim(adminPost('subtitle'));
    $link = trim(adminPost('link'));
    $position = adminPost('position', 'hero');
    $sortOrder = (int)adminPost('sort_order', 0);
    $status = isset($_POST['status']) ? 1 : 0;
    $startDate = adminPost('start_date');
    $endDate = adminPost('end_date');
    $removeImage = isset($_POST['remove_image']);

    if (!in_array($position, ['hero', 'promo', 'category', 'deal'], true)) {
        $position = 'hero';
    }
    if ($title === '' && $subtitle === '' && $link === '') {
        $errors[] = 'Please fill in at least a title, subtitle or link.';
    }

    $imagePath = null;
    if (empty($errors) && !empty($_FILES['image']['name'])) {
        [$ok, $path, $msg] = adminUploadImage($_FILES['image'], 'banners');
        if ($ok) {
            $imagePath = $path;
        } else {
            $errors[] = $msg;
        }
    }

    if (empty($errors)) {
        if ($imagePath) {
            if ($banner['image']) {
                adminDeleteUploaded($banner['image']);
            }
            $pdo->prepare('UPDATE banners SET title=?, subtitle=?, image=?, link=?, position=?, status=?, sort_order=?, start_date=?, end_date=? WHERE id=?')
                ->execute([$title ?: null, $subtitle ?: null, $imagePath, $link ?: null, $position, $status, $sortOrder, $startDate ?: null, $endDate ?: null, $id]);
        } else {
            $img = $removeImage ? null : $banner['image'];
            if ($removeImage && $banner['image']) {
                adminDeleteUploaded($banner['image']);
            }
            $pdo->prepare('UPDATE banners SET title=?, subtitle=?, image=?, link=?, position=?, status=?, sort_order=?, start_date=?, end_date=? WHERE id=?')
                ->execute([$title ?: null, $subtitle ?: null, $img, $link ?: null, $position, $status, $sortOrder, $startDate ?: null, $endDate ?: null, $id]);
        }
        adminFlash('success', 'Banner updated.');
        header('Location: index.php');
        exit;
    }
}

$positions = ['hero' => 'Homepage Hero', 'promo' => 'Promo Strip', 'category' => 'Category Banner', 'deal' => 'Deal Banner'];
$fmt = fn($d) => $d ? date('Y-m-d\TH:i', strtotime($d)) : '';

$adminTitle = 'Edit Banner';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>Edit Banner</h3><a class="abtn abtn-secondary" href="index.php">Back to list</a></div>
  <div class="card-body">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
      <?php echo adminCsrfField(); ?>
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Title</label>
          <input type="text" name="title" value="<?php echo e($banner['title']); ?>">
        </div>
        <div class="form-field">
          <label>Subtitle</label>
          <input type="text" name="subtitle" value="<?php echo e($banner['subtitle']); ?>">
        </div>
        <div class="form-field full">
          <label>Link</label>
          <input type="text" name="link" value="<?php echo e($banner['link']); ?>" placeholder="/deals.php">
        </div>
        <div class="form-field">
          <label>Position</label>
          <select name="position">
            <?php foreach ($positions as $key => $label): ?>
            <option value="<?php echo e($key); ?>" <?php echo $banner['position'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label>Sort Order</label>
          <input type="number" name="sort_order" value="<?php echo (int)$banner['sort_order']; ?>">
        </div>
        <div class="form-field">
          <label>Start Date</label>
          <input type="datetime-local" name="start_date" value="<?php echo e($fmt($banner['start_date'])); ?>">
        </div>
        <div class="form-field">
          <label>End Date</label>
          <input type="datetime-local" name="end_date" value="<?php echo e($fmt($banner['end_date'])); ?>">
        </div>
        <div class="form-field full">
          <label>Image</label>
          <?php if ($banner['image'] && is_file(ROOT_PATH . '/' . $banner['image'])): ?>
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
            <img src="<?php echo e(BASE_URL . '/' . $banner['image']); ?>" alt="" style="width:160px;height:80px;object-fit:cover;border-radius:6px;">
            <label class="checkbox-field"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
          </div>
          <?php endif; ?>
          <input type="file" name="image" accept="image/*" data-preview="editBannerPreview">
          <div class="image-preview" id="editBannerPreview"></div>
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" <?php echo (int)$banner['status'] ? 'checked' : ''; ?>> Active</label>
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