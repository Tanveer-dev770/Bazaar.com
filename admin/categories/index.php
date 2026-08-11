<?php
/**
 * Admin - Categories list + inline create.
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
        $slug = trim(adminPost('slug'));
        $parentId = (int)adminPost('parent_id', 0);
        $sortOrder = (int)adminPost('sort_order', 0);
        $showOnHome = isset($_POST['show_on_home']) ? 1 : 0;
        $status = isset($_POST['status']) ? 1 : 0;
        $description = trim(adminPost('description'));

        if (mb_strlen($name) < 2) {
            $errors[] = 'Category name is required (min 2 characters).';
        } else {
            if ($slug === '') {
                $slug = slugify($name);
            }
            // unique slug
            $base = $slug;
            $i = 1;
            $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
            $stmt->execute([$slug]);
            while ($stmt->fetch()) {
                $slug = $base . '-' . $i;
                $stmt->execute([$slug]);
                $i++;
            }

            $imagePath = null;
            if (!empty($_FILES['image']['name'])) {
                [$ok, $path, $msg] = adminUploadImage($_FILES['image'], 'categories');
                if ($ok) {
                    $imagePath = $path;
                } else {
                    $errors[] = $msg;
                }
            }

            if (empty($errors)) {
                $pdo->prepare('INSERT INTO categories (parent_id, name, slug, description, image, status, show_on_home, sort_order) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$parentId ?: null, $name, $slug, $description ?: null, $imagePath, $status, $showOnHome, $sortOrder]);
                adminFlash('success', 'Category "' . $name . '" created.');
                header('Location: index.php');
                exit;
            }
        }
    }
}

$stmt = $pdo->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count,
            (SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id) AS child_count
     FROM categories c
     ORDER BY COALESCE(c.parent_id,0), c.sort_order, c.name"
);
$cats = $stmt->fetchAll();

// Build parent dropdown
$opt = '';
foreach ($cats as $c) {
    $prefix = $c['parent_id'] ? '&nbsp;&nbsp;&mdash; ' : '';
    $opt .= '<option value="' . (int)$c['id'] . '">' . $prefix . e($c['name']) . '</option>';
}

$adminTitle = 'Categories';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h3>All Categories <span class="sub"><?php echo count($cats); ?></span></h3></div>
  <div class="card-body flush">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Category</th><th>Parent</th><th>Products</th><th>Sort</th><th>Home</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($cats as $c): ?>
          <tr>
            <td>
              <span style="display:inline-flex;align-items:center;gap:10px;">
                <?php if ($c['image'] && is_file(ROOT_PATH . '/' . $c['image'])): ?>
                  <img src="<?php echo e(BASE_URL . '/' . $c['image']); ?>" alt="" class="thumb">
                <?php endif; ?>
                <span class="prod-name"><?php echo e($c['name']); ?></span>
              </span>
            </td>
            <td><?php echo $c['parent_id'] ? 'Sub-category' : '&mdash;'; ?></td>
            <td><?php echo (int)$c['product_count']; ?></td>
            <td><?php echo (int)$c['sort_order']; ?></td>
            <td><span class="pill <?php echo (int)$c['show_on_home'] ? 'active' : 'inactive'; ?>"><?php echo (int)$c['show_on_home'] ? 'Yes' : 'No'; ?></span></td>
            <td><span class="pill <?php echo (int)$c['status'] ? 'active' : 'inactive'; ?>"><?php echo (int)$c['status'] ? 'Active' : 'Hidden'; ?></span></td>
            <td>
              <div style="display:flex;gap:6px;justify-content:flex-end;">
                <a class="act-btn" href="edit.php?id=<?php echo (int)$c['id']; ?>" title="Edit">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <form method="post" action="delete.php" data-confirm="Delete this category? Products in it will become uncategorized.">
                  <input type="hidden" name="csrf_token" value="<?php echo e(adminCsrfToken()); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                  <button type="submit" class="act-btn danger" title="Delete">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card" style="margin-top:18px;">
  <div class="card-header"><h3>Add Category</h3></div>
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
          <label>Slug <span class="help">(auto from name)</span></label>
          <input type="text" name="slug" value="<?php echo e(adminPost('slug', '')); ?>">
        </div>
        <div class="form-field">
          <label>Parent Category</label>
          <select name="parent_id"><option value="0">None (top level)</option><?php echo $opt; ?></select>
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
          <label>Image</label>
          <input type="file" name="image" accept="image/*" data-preview="newCatPreview">
          <div class="image-preview" id="newCatPreview"></div>
        </div>
        <div style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" checked> Active</label>
          <label class="checkbox-field"><input type="checkbox" name="show_on_home" value="1" checked> Show on Home</label>
        </div>
      </div>
      <div class="mt-3"><button type="submit" class="abtn abtn-primary">Create Category</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>