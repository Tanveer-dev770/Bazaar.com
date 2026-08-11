<?php
/**
 * Admin - Brands list + inline create.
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
        $name = trim(adminPost('name'));
        $description = trim(adminPost('description'));
        $sortOrder = (int)adminPost('sort_order', 0);
        $status = isset($_POST['status']) ? 1 : 0;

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
            $slug = slugify($name);
            $base = $slug;
            $i = 1;
            $stmt = $pdo->prepare('SELECT id FROM brands WHERE slug = ?');
            $stmt->execute([$slug]);
            while ($stmt->fetch()) {
                $slug = $base . '-' . $i;
                $stmt->execute([$slug]);
                $i++;
            }

            $pdo->prepare('INSERT INTO brands (name, slug, logo, description, status, sort_order) VALUES (?,?,?,?,?,?)')
                ->execute([$name, $slug, $imagePath, $description ?: null, $status, $sortOrder]);
            adminFlash('success', 'Brand "' . $name . '" created.');
            header('Location: index.php');
            exit;
        }
    }
}

$brands = $pdo->query(
    "SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id) AS product_count
     FROM brands b ORDER BY b.sort_order ASC, b.name ASC"
)->fetchAll();

$adminTitle = 'Brands';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>All Brands <span class="sub"><?php echo count($brands); ?></span></h3></div>
  <div class="card-body flush">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Brand</th><th>Slug</th><th>Products</th><th>Sort</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($brands as $b): ?>
          <tr>
            <td>
              <span style="display:inline-flex;align-items:center;gap:10px;">
                <?php if ($b['logo'] && is_file(ROOT_PATH . '/' . $b['logo'])): ?>
                  <img src="<?php echo e(BASE_URL . '/' . $b['logo']); ?>" alt="" class="thumb">
                <?php endif; ?>
                <span class="prod-name"><?php echo e($b['name']); ?></span>
              </span>
            </td>
            <td><?php echo e($b['slug']); ?></td>
            <td><?php echo (int)$b['product_count']; ?></td>
            <td><?php echo (int)$b['sort_order']; ?></td>
            <td><span class="pill <?php echo (int)$b['status'] ? 'active' : 'inactive'; ?>"><?php echo (int)$b['status'] ? 'Active' : 'Hidden'; ?></span></td>
            <td>
              <div style="display:flex;gap:6px;justify-content:flex-end;">
                <a class="act-btn" href="edit.php?id=<?php echo (int)$b['id']; ?>" title="Edit">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="delete.php" data-confirm="Delete this brand? Its products will become unbranded.">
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
          <?php if (empty($brands)): ?>
          <tr><td colspan="6" class="text-center muted">No brands yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card" style="margin-top:18px;">
  <div class="card-header"><h3>Add Brand</h3></div>
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <?php echo adminCsrfField(); ?>
      <input type="hidden" name="action" value="create">
      <div class="admin-form-grid">
        <div class="form-field">
          <label>Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?php echo e(adminPost('name', '')); ?>" required>
        </div>
        <div class="form-field">
          <label>Sort Order</label>
          <input type="number" name="sort_order" value="0">
        </div>
        <div class="form-field full">
          <label>Description</label>
          <textarea name="description" rows="3"></textarea>
        </div>
        <div class="form-field full">
          <label>Logo <span class="help">(optional)</span></label>
          <input type="file" name="logo" accept="image/*" data-preview="newBrandPreview">
          <div class="image-preview" id="newBrandPreview"></div>
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" checked> Active</label>
        </div>
      </div>
      <div class="mt-3"><button type="submit" class="abtn abtn-primary">Create Brand</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>