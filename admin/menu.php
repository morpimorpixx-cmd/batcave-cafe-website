<?php
require __DIR__ . '/_layout.php';

// Accepts only real JPG, PNG or WebP images and gives them a new random name.
function save_upload(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $info = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024 ? @getimagesize($file['tmp_name']) : false;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) throw new InvalidArgumentException('Photo must be a JPG, PNG or WebP under 2 MB.');
    $path = 'uploads/' . bin2hex(random_bytes(8)) . ".$ext";
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/../$path")) throw new InvalidArgumentException('Could not save the photo.');
    return $path;
}

// Staff may only change stock and whether an item is on sale.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !has_role('admin')) {
    $stock = trim((string) ($_POST['stock'] ?? ''));
    q('UPDATE menu_items SET stock = ?, available = ? WHERE id = ?',
        [$stock === '' ? null : max(0, (int) $stock), (int) !empty($_POST['available']), (int) ($_POST['id'] ?? 0)]);
    flash('Saved.');
    redirect('admin/menu.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $price = (float) ($_POST['price'] ?? 0);
    $category = (string) ($_POST['category'] ?? '');
    $stock = trim((string) ($_POST['stock'] ?? ''));
    $stock = $stock === '' ? null : max(0, (int) $stock);
    $available = (int) !empty($_POST['available']);
    try {
        if (!preg_match('/^.{2,80}$/u', $name) || $price <= 0 || $price > 10000 || !isset(CATEGORIES[$category])) throw new InvalidArgumentException('Check the name, price and category.');
        if (row('SELECT id FROM menu_items WHERE name = ? AND id <> ?', [$name, $id])) throw new InvalidArgumentException('Another item already has that name.');
        $image = save_upload($_FILES['photo'] ?? []);
        if ($id) {
            q('UPDATE menu_items SET name=?, category=?, price=?, stock=?, available=?, image=COALESCE(?, image) WHERE id=?', [$name, $category, $price, $stock, $available, $image, $id]);
        } else {
            q('INSERT INTO menu_items (name, category, price, stock, available, image) VALUES (?,?,?,?,?,?)', [$name, $category, $price, $stock, $available, $image ?? '']);
        }
        flash("Saved $name.");
    } catch (InvalidArgumentException $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('admin/menu.php');
}

function item_form(array $m): void { ?>
  <form method="post" enctype="multipart/form-data" class="item-row">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
    <?php if (!empty($m['image'])): ?><img src="<?= base_url(e($m['image'])) ?>" alt=""><?php else: ?><span></span><?php endif; ?>
    <label>Name <input name="name" value="<?= e($m['name']) ?>" required maxlength="80"></label>
    <label>Category <select name="category"><?php foreach (CATEGORIES as $k => $v): ?><option value="<?= $k ?>"<?= $m['category'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label>Price <input type="number" name="price" step="0.01" min="1" value="<?= e($m['price']) ?>" required></label>
    <label>Stock <input type="number" name="stock" min="0" value="<?= e($m['stock']) ?>" placeholder="none"></label>
    <label>Photo <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <label class="check"><input type="checkbox" name="available" value="1"<?= $m['available'] ? ' checked' : '' ?>> On sale</label>
    <button class="button small"><?= $m['id'] ? 'Save' : 'Add item' ?></button>
  </form>
<?php }

admin_header('Menu and stock', 'menu');
if (!has_role('admin')) {
    echo '<p class="muted">Untick “On sale” to show an item as sold out. Leave stock empty if you do not count it.</p>';
    foreach (rows('SELECT * FROM menu_items ORDER BY category, name') as $m) { ?>
  <form method="post" class="stock-row">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
    <p><b><?= e($m['name']) ?></b><br><span class="muted"><?= money($m['price']) ?></span></p>
    <label>Stock <input type="number" name="stock" min="0" value="<?= e($m['stock']) ?>" placeholder="none"></label>
    <label class="check"><input type="checkbox" name="available" value="1"<?= $m['available'] ? ' checked' : '' ?>> On sale</label>
    <button class="button small">Save</button>
  </form>
<?php }
    admin_footer();
    exit;
}
echo '<p class="muted">Untick “On sale” to show an item as sold out. Leave stock empty if you do not count it.</p>';
echo '<details class="adder"><summary class="button">Add an item</summary>';
item_form(['id' => 0, 'name' => '', 'category' => 'hot', 'price' => '', 'stock' => null, 'available' => 1]);
echo '</details>';
foreach (CATEGORIES as $key => $label) {
    $items = rows('SELECT * FROM menu_items WHERE category = ? ORDER BY name', [$key]);
    if (!$items) continue;
    echo '<h2>' . e($label) . '</h2>';
    foreach ($items as $m) item_form($m);
}
admin_footer();
