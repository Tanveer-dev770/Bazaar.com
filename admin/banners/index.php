<?php
/**
 * Admin - Banners list + inline create.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pdo = getDB();
$errors = [];

if (adminIsPost()) {
    adminRequireCsrf();
    $action = adminPost('action', 'create');

    if ($action === 'create') {
        $title = trim(adminPost('title'));
        $subtitle = trim(adminPost('subtitle'));
        $link = trim(adminPost('link'));
        $position = adminPost('position', 'hero');
        $sortOrder = (int)adminPost('sort_order', 0);
        $status = isset($_POST['status']) ? 1 : 0;
        $startDate = adminPost('start_date');
        $endDate = adminPost('end_date');

        if (!in_array($position, ['hero', 'promo', 'category', 'deal'], true)) {
            $position = 'hero';
        }

        if ($title === '' && $subtitle === '' && $link === '') {
            $errors[] = 'Please fill in at least a title, subtitle or link.';
        }
        if (empty($_FILES['image']['name'])) {
            $errors[] = 'A banner image is required.';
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
            $pdo->prepare('INSERT INTO banners (title, subtitle, image, link, position, status, sort_order, start_date, end_date) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $title ?: null,
                    $subtitle ?: null,
                    $imagePath,
                    $link ?: null,
                    $position,
                    $status,
                    $sortOrder,
                    $startDate ?: null,
                    $endDate ?: null,
                ]);
            adminFlash('success', 'Banner created.');
            header('Location: index.php');
            exit;
        }
    }
}

$banners = $pdo->query('SELECT * FROM banners ORDER BY position, sort_order ASC, id DESC')->fetchAll();
$positions = ['hero' => 'Homepage Hero', 'promo' => 'Promo Strip', 'category' => 'Category Banner', 'deal' => 'Deal Banner'];

$adminTitle = 'Banners';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>All Banners <span class="sub"><?php echo count($banners); ?></span></h3></div>
  <div class="card-body flush">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Banner</th><th>Position</th><th>Link</th><th>Order</th><th>Schedule</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($banners as $b): ?>
          <tr>
            <td>
              <span style="display:inline-flex;align-items:center;gap:10px;">
                <img src="<?php echo e(is_file(ROOT_PATH . '/' . $b['image']) ? BASE_URL . '/' . $b['image'] : BASE_URL . '/placeholder.php?text=banner'); ?>" alt="" class="thumb" style="width:80px;height:44px;object-fit:cover;border-radius:4px;">
                <span>
                  <span class="prod-name"><?php echo e($b['title'] ?: '(untitled)'); ?></span>
                  <?php if ($b['subtitle']): ?><br><small class="muted"><?php echo e($b['subtitle']); ?></small><?php endif; ?>
                </span>
              </span>
            </td>
            <td><span class="pill active"><?php echo e($positions[$b['position']] ?? $b['position']); ?></span></td>
            <td><?php echo $b['link'] ? e($b['link']) : '&mdash;'; ?></td>
            <td><?php echo (int)$b['sort_order']; ?></td>
            <td>
              <?php if ($b['start_date'] || $b['end_date']): ?>
                <small class="muted"><?php echo $b['start_date'] ? date('M d', strtotime($b['start_date'])) : 'Now'; ?> &rarr; <?php echo $b['end_date'] ? date('M d', strtotime($b['end_date'])) : 'Forever'; ?></small>
              <?php else: ?>
                <small class="muted">Always shown</small>
              <?php endif; ?>
            </td>
            <td><span class="pill <?php echo (int)$b['status'] ? 'active' : 'inactive'; ?>"><?php echo (int)$b['status'] ? 'Active' : 'Hidden'; ?></span></td>
            <td>
              <div style="display:flex;gap:6px;justify-content:flex-end;">
                <a class="act-btn" href="edit.php?id=<?php echo (int)$b['id']; ?>" title="Edit">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="delete.php" data-confirm="Delete this banner?">
                  <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                  <button type="submit" class="act-btn danger" title="Delete">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($banners)): ?>
          <tr><td colspan="7" class="text-center muted">No banners yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card" style="margin-top:18px;">
  <div class="card-header"><h3>Add Banner</h3></div>
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <?php echo adminCsrfField(); ?>
      <input type="hidden" name="action" value="create">
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Title</label>
          <input type="text" name="title" value="<?php echo e(adminPost('title', '')); ?>">
        </div>
        <div class="form-field">
          <label>Subtitle</label>
          <input type="text" name="subtitle" value="<?php echo e(adminPost('subtitle', '')); ?>">
        </div>
        <div class="form-field">
          <label>Link <span class="help">(internal path or full URL)</span></label>
          <input type="text" name="link" value="<?php echo e(adminPost('link', '')); ?>" placeholder="/deals.php">
        </div>
        <div class="form-field">
          <label>Position</label>
          <select name="position">
            <?php foreach ($positions as $key => $label): ?>
            <option value="<?php echo e($key); ?>" <?php echo adminPost('position', 'hero') === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label>Sort Order</label>
          <input type="number" name="sort_order" value="0">
        </div>
        <div class="form-field">
          <label>Image <span class="req">*</span></label>
          <input type="file" name="image" accept="image/*" data-preview="newBannerPreview">
          <div class="image-preview" id="newBannerPreview"></div>
        </div>
        <div class="form-field">
          <label>Start Date</label>
          <input type="datetime-local" name="start_date" value="<?php echo e(adminPost('start_date', '')); ?>">
        </div>
        <div class="form-field">
          <label>End Date</label>
          <input type="datetime-local" name="end_date" value="<?php echo e(adminPost('end_date', '')); ?>">
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" checked> Active</label>
        </div>
      </div>
      <div class="mt-3"><button type="submit" class="abtn abtn-primary">Create Banner</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>