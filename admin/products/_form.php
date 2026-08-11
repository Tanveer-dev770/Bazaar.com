<?php
/**
 * Admin - Edit product (shared by create via include).
 * This file contains the reusable form + save logic for products.
 * Expects: $errors, $form, $catOptions, $brandOptions, $saveAction (create|edit), $productId.
 */

if (adminIsPost()) {
    adminRequireCsrf();

    foreach ($form as $k => $v) {
        if ($k === 'category_id') {
            $form[$k] = (int)adminPost($k, 0);
        } elseif ($k === 'status') {
            $form[$k] = isset($_POST[$k]) ? 1 : 0;
        } elseif (in_array($k, ['is_featured', 'is_flash_sale', 'is_best_seller', 'is_new'], true)) {
            $form[$k] = isset($_POST[$k]) ? 1 : 0;
        } else {
            $form[$k] = adminPost($k, $v);
        }
    }
    $form['stock'] = (int)$form['stock'];

    if (mb_strlen($form['name']) < 3) {
        $errors[] = 'Product name is required (at least 3 characters).';
    }
    if ($form['category_id'] <= 0) {
        $errors[] = 'Please select a category.';
    }
    if (!is_numeric($form['price']) || (float)$form['price'] < 0) {
        $errors[] = 'Please enter a valid price.';
    }
    if ($form['sale_price'] !== '' && (!is_numeric($form['sale_price']) || (float)$form['sale_price'] < 0)) {
        $errors[] = 'Please enter a valid sale price.';
    }
    if ($form['sale_price'] !== '' && (float)$form['sale_price'] >= (float)$form['price']) {
        $errors[] = 'Sale price must be lower than the regular price.';
    }

    if (empty($errors)) {
        $slug = $form['slug'] !== '' ? slugify($form['slug']) : slugify($form['name']);
        // Ensure unique slug
        $stmt = getDB()->prepare('SELECT id FROM products WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $productId]);
        if (!$stmt->fetch()) {
            $form['slug'] = $slug;
        } else {
            $i = 1; $base = $slug;
            do {
                $slug = $base . '-' . $i;
                $stmt->execute([$slug, $productId]);
                $i++;
            } while ($stmt->fetch());
            $form['slug'] = $slug;
        }

        try {
            $pdo = getDB();
            $pdo->beginTransaction();

            if ($saveAction === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO products
                     (category_id, brand_id, name, slug, sku, short_description, description, specifications,
                      price, sale_price, cost_price, stock, low_stock_threshold, weight, status,
                      is_featured, is_flash_sale, is_best_seller, is_new, viewed_count, sold_count)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)'
                );
                $productId = null;
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE products SET
                     category_id=?, brand_id=?, name=?, slug=?, sku=?, short_description=?, description=?, specifications=?,
                     price=?, sale_price=?, cost_price=?, stock=?, low_stock_threshold=?, weight=?, status=?,
                     is_featured=?, is_flash_sale=?, is_best_seller=?, is_new=?
                     WHERE id=?'
                );
            }

            $data = [
                $form['category_id'],
                (int)$form['brand_id'] > 0 ? (int)$form['brand_id'] : null,
                $form['name'],
                $form['slug'],
                $form['sku'] !== '' ? $form['sku'] : null,
                $form['short_description'],
                $form['description'],
                $form['specifications'] !== '' ? $form['specifications'] : null,
                (float)$form['price'],
                $form['sale_price'] !== '' ? (float)$form['sale_price'] : null,
                $form['cost_price'] !== '' ? (float)$form['cost_price'] : null,
                (int)$form['stock'],
                (int)$form['low_stock_threshold'],
                $form['weight'] !== '' ? (float)$form['weight'] : null,
                (int)$form['status'],
                (int)$form['is_featured'],
                (int)$form['is_flash_sale'],
                (int)$form['is_best_seller'],
                (int)$form['is_new'],
            ];

            if ($saveAction === 'create') {
                $stmt->execute($data);
                $productId = (int)$pdo->lastInsertId();
            } else {
                $data[] = $productId;
                $stmt->execute($data);
            }

            // Handle removed images (posted as deleted_image_ids)
            if ($saveAction === 'edit' && !empty($_POST['delete_image'])) {
                $delStmt = $pdo->prepare('SELECT image FROM product_images WHERE id = ? AND product_id = ?');
                $rmStmt = $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?');
                foreach ((array)$_POST['delete_image'] as $imgId) {
                    $imgId = (int)$imgId;
                    $delStmt->execute([$imgId, $productId]);
                    $row = $delStmt->fetch();
                    if ($row) {
                        adminDeleteUploaded($row['image']);
                        $rmStmt->execute([$imgId, $productId]);
                    }
                }
            }

            // Determine current primary
            $primaryStmt = $pdo->prepare('SELECT id FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1');
            $primaryStmt->execute([$productId]);
            $hasPrimary = (bool)$primaryStmt->fetch();

            // New image uploads
            if (!empty($_FILES['images']['name'][0]) && $_FILES['images']['name'][0] !== '') {
                $files = $_FILES['images'];
                $imgStmt = $pdo->prepare('INSERT INTO product_images (product_id, image, is_primary, sort_order) VALUES (?, ?, ?, ?)');
                foreach ($files['name'] as $i => $name) {
                    $file = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i],
                    ];
                    [$ok, $path] = adminUploadImage($file, 'products');
                    if ($ok) {
                        $imgStmt->execute([$productId, $path, $hasPrimary ? 0 : 1, 99 + $i]);
                        $hasPrimary = true;
                    }
                }
            }

            // Set primary image if requested
            if ($saveAction === 'edit' && !empty($_POST['primary_image'])) {
                $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
                $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?')
                    ->execute([(int)$_POST['primary_image'], $productId]);
            }

            $pdo->commit();
            adminFlash('success', 'Product saved successfully.');
            header('Location: ' . BASE_URL . '/admin/products/edit.php?id=' . $productId);
            exit;
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Product save error: ' . $e->getMessage());
            $errors[] = 'Could not save the product. Please try again.';
        }
    }
}

// Build category/brand options (shared with list)
$categories = getDB()->query('SELECT id, name, parent_id FROM categories ORDER BY COALESCE(parent_id,0), sort_order, name')->fetchAll();
$brands = getDB()->query('SELECT id, name FROM brands WHERE status = 1 ORDER BY name')->fetchAll();

$catOptions = '';
foreach ($categories as $c) {
    $sel = (int)$c['id'] === (int)$form['category_id'] ? ' selected' : '';
    $prefix = $c['parent_id'] ? '&nbsp;&nbsp;&nbsp;&mdash; ' : '';
    $catOptions .= '<option value="' . (int)$c['id'] . '"' . $sel . '>' . $prefix . e($c['name']) . '</option>';
}
$brandOptions = '<option value="">No brand</option>';
foreach ($brands as $b) {
    $sel = (int)$b['id'] === (int)$form['brand_id'] ? ' selected' : '';
    $brandOptions .= '<option value="' . (int)$b['id'] . '"' . $sel . '>' . e($b['name']) . '</option>';
}
?>
<div class="card">
  <div class="card-header">
    <h3><?php echo $saveAction === 'create' ? 'Add Product' : 'Edit Product'; ?></h3>
    <a class="abtn abtn-secondary" href="index.php">Back to list</a>
  </div>
  <div class="card-body">
    <?php foreach ($errors as $err): ?><div class="admin-alert error"><?php echo e($err); ?></div><?php endforeach; ?>

    <form method="post" action="<?php echo $saveAction === 'create' ? 'create.php' : 'edit.php?id=' . (int)$productId; ?>" enctype="multipart/form-data">
      <?php echo adminCsrfField(); ?>

      <div class="admin-form-grid">
        <div class="form-field full">
          <label>Product Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?php echo e($form['name']); ?>" required>
        </div>
        <div class="form-field">
          <label>Slug <span class="help">(auto from name if empty)</span></label>
          <input type="text" name="slug" value="<?php echo e($form['slug']); ?>">
        </div>
        <div class="form-field">
          <label>SKU <span class="help">(optional)</span></label>
          <input type="text" name="sku" value="<?php echo e($form['sku']); ?>">
        </div>

        <div class="form-field">
          <label>Category <span class="req">*</span></label>
          <select name="category_id" required><option value="">Select category</option><?php echo $catOptions; ?></select>
        </div>
        <div class="form-field">
          <label>Brand</label>
          <select name="brand_id"><?php echo $brandOptions; ?></select>
        </div>

        <div class="form-field">
          <label>Regular Price <span class="req">*</span></label>
          <input type="number" step="0.01" min="0" name="price" value="<?php echo e($form['price']); ?>" required>
        </div>
        <div class="form-field">
          <label>Sale Price</label>
          <input type="number" step="0.01" min="0" name="sale_price" value="<?php echo e($form['sale_price']); ?>">
        </div>
        <div class="form-field">
          <label>Cost Price</label>
          <input type="number" step="0.01" min="0" name="cost_price" value="<?php echo e($form['cost_price']); ?>">
        </div>
        <div class="form-field">
          <label>Stock Quantity</label>
          <input type="number" min="0" name="stock" value="<?php echo (int)$form['stock']; ?>">
        </div>
        <div class="form-field">
          <label>Low Stock Threshold</label>
          <input type="number" min="0" name="low_stock_threshold" value="<?php echo (int)$form['low_stock_threshold']; ?>">
        </div>
        <div class="form-field">
          <label>Weight (kg)</label>
          <input type="number" step="0.01" min="0" name="weight" value="<?php echo e($form['weight']); ?>">
        </div>

        <div class="form-field full">
          <label>Short Description</label>
          <textarea name="short_description" rows="2" maxlength="500"><?php echo e($form['short_description']); ?></textarea>
        </div>
        <div class="form-field full">
          <label>Full Description</label>
          <textarea name="description" rows="6"><?php echo e($form['description']); ?></textarea>
        </div>
        <div class="form-field full">
          <label>Specifications <span class="help">(plain text, one per line: "Key: Value")</span></label>
          <textarea name="specifications" rows="5"><?php echo e($form['specifications']); ?></textarea>
        </div>

        <?php if ($saveAction === 'edit' && !empty($existingImages)): ?>
        <div class="form-field full">
          <label>Existing Images <span class="help">(select the primary or tick images to remove)</span></label>
          <div class="flex wrap gap-2" style="display:flex;flex-wrap:wrap;gap:12px;">
            <?php foreach ($existingImages as $img): ?>
            <div style="border:1px solid #eee;border-radius:8px;padding:8px;text-align:center;width:110px;">
              <img src="<?php echo e(BASE_URL . '/' . $img['image']); ?>" alt="" style="width:90px;height:90px;object-fit:cover;border-radius:6px;">
              <div style="display:flex;gap:6px;justify-content:center;margin-top:6px;font-size:12px;">
                <label class="checkbox-field" style="font-size:12px;"><input type="radio" name="primary_image" value="<?php echo (int)$img['id']; ?>" <?php echo $img['is_primary'] ? 'checked' : ''; ?>> Primary</label>
              </div>
              <label class="checkbox-field" style="font-size:12px;"><input type="checkbox" name="delete_image[]" value="<?php echo (int)$img['id']; ?>"> Remove</label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="form-field full">
          <label>Add More Images <span class="help">(JPG, PNG, WEBP, GIF. Max 5MB each)</span></label>
          <input type="file" name="images[]" accept="image/*" multiple>
        </div>

        <div class="form-field full" style="flex-direction:row;flex-wrap:wrap;gap:16px;">
          <label class="checkbox-field"><input type="checkbox" name="status" value="1" <?php echo $form['status'] ? 'checked' : ''; ?>> Active</label>
          <label class="checkbox-field"><input type="checkbox" name="is_featured" value="1" <?php echo $form['is_featured'] ? 'checked' : ''; ?>> Featured</label>
          <label class="checkbox-field"><input type="checkbox" name="is_flash_sale" value="1" <?php echo $form['is_flash_sale'] ? 'checked' : ''; ?>> Flash Sale</label>
          <label class="checkbox-field"><input type="checkbox" name="is_best_seller" value="1" <?php echo $form['is_best_seller'] ? 'checked' : ''; ?>> Best Seller</label>
          <label class="checkbox-field"><input type="checkbox" name="is_new" value="1" <?php echo $form['is_new'] ? 'checked' : ''; ?>> New Arrival</label>
        </div>
      </div>

      <div class="mt-3" style="display:flex;gap:10px;">
        <button type="submit" class="abtn abtn-primary"><?php echo $saveAction === 'create' ? 'Create Product' : 'Save Changes'; ?></button>
        <a class="abtn abtn-secondary" href="index.php">Cancel</a>
      </div>
    </form>
  </div>
</div>