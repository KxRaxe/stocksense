<?php
// Category Management (Manager): five default categories, plus any the SME adds.
require __DIR__ . '/includes/auth.php';
require_role('Manager');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('category_id');
    $name = post('category_name');
    if (post('action') === 'delete') {
        if (val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id])) {
            flash('This category still has products. Move them to another category first.', 'error');
        } else {
            q('DELETE FROM categories WHERE category_id = ?', [$id]);
            flash('Category deleted.');
        }
    } elseif ($name === '') {
        flash('The category name is required.', 'error');
    } elseif (val('SELECT COUNT(*) FROM categories WHERE category_name = ? AND category_id <> ?', [$name, $id])) {
        flash('A category with that name already exists.', 'error');
    } elseif ($id) {
        q('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?', [$name, post('description'), $id]);
        flash('Category updated.');
    } else {
        q('INSERT INTO categories (category_name, description) VALUES (?, ?)', [$name, post('description')]);
        flash('Category added.');
    }
    redirect('categories.php');
}

$edit = isset($_GET['edit']) ? row('SELECT * FROM categories WHERE category_id = ?', [(int) $_GET['edit']]) : null;
$categories = rows('SELECT c.*, COUNT(p.product_id) AS products FROM categories c
                    LEFT JOIN products p ON p.category_id = c.category_id
                    GROUP BY c.category_id ORDER BY c.is_default DESC, c.category_name');

$title = 'Categories';
require __DIR__ . '/includes/header.php';
?>
<div class="grid gap-4 lg:grid-cols-3">
  <div class="card lg:col-span-2">
    <table class="table">
      <tr><th>Category</th><th>Description</th><th>Type</th><th>Products</th><th></th></tr>
      <?php foreach ($categories as $c): ?>
      <tr>
        <td class="font-medium"><?= e($c['category_name']) ?></td>
        <td><?= e($c['description']) ?></td>
        <td><?= $c['is_default'] ? 'Default' : 'Custom' ?></td>
        <td><?= (int) $c['products'] ?></td>
        <td class="whitespace-nowrap">
          <a class="btn btn-light btn-sm" href="?edit=<?= $c['category_id'] ?>">Edit</a>
          <?php if (!$c['products']): ?>
          <form method="post" class="inline" data-confirm="Delete this category?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= $c['category_id'] ?>">
            <button class="btn btn-danger btn-sm">Delete</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <form method="post" class="card self-start">
    <?= csrf_field() ?>
    <input type="hidden" name="category_id" value="<?= e($edit['category_id'] ?? 0) ?>">
    <h2 class="mb-3 font-semibold"><?= $edit ? 'Edit category' : 'Add category' ?></h2>
    <label class="label">Category name</label>
    <input class="input mb-3" name="category_name" value="<?= e($edit['category_name'] ?? '') ?>" required>
    <label class="label">Description</label>
    <input class="input mb-4" name="description" value="<?= e($edit['description'] ?? '') ?>">
    <button class="btn"><?= $edit ? 'Save changes' : 'Add category' ?></button>
    <?php if ($edit): ?><a class="btn btn-light" href="categories.php">Cancel</a><?php endif; ?>
    <p class="mt-3 text-xs text-slate-500">A category can be deleted only when no product uses it.</p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
