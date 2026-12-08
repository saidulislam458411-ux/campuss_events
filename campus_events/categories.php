<?php
// Organizer: manage event categories (add, rename, recolour, delete).
require 'includes/init.php';
require_admin();

$editing = (int) input('edit', $_GET);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (input('action') === 'delete') {
            delete_category((int) input('id'));
            flash('Category deleted.', 'success');
        } else {
            $id = (int) input('id');
            save_category($id, input('name'), input('color'));
            flash($id ? 'Category updated.' : 'Category added.', 'success');
        }
        redirect('categories.php');
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
        redirect('categories.php' . (input('id') ? '?edit=' . (int) input('id') : ''));
    }
}

$rows = query('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id) AS total FROM categories c ORDER BY c.name')->fetchAll();
$current = null;
foreach ($rows as $row) {
    if ($row['id'] == $editing) {
        $current = $row;
    }
}

$title = 'Categories';
$page = 'categories';
require 'includes/header.php';
?>
<div class="page-head"><h1>Categories</h1></div>
<div class="split">
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>Category</th><th>Events</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td><span class="swatch" style="background: <?= e(safe_color($c['color'])) ?>"></span><b><?= e($c['name']) ?></b></td>
          <td><?= (int) $c['total'] ?></td>
          <td><div class="actions">
            <a class="btn ghost small" href="categories.php?edit=<?= (int) $c['id'] ?>">Edit</a>
            <details class="confirm">
              <summary class="btn danger small">Delete</summary>
              <form method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <p>Only unused categories can be deleted.</p>
                <button class="btn danger small">Yes, delete</button>
              </form>
            </details>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <form class="panel form" method="post">
    <h2><?= $current ? 'Edit category' : 'Add category' ?></h2>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $current ? (int) $current['id'] : 0 ?>">
    <label>Name <input name="name" required maxlength="40" value="<?= e($current['name'] ?? '') ?>"></label>
    <fieldset class="colors"><legend>Colour</legend>
      <?php foreach (PALETTE as $i => $hex): ?>
        <input type="radio" id="col<?= $i ?>" name="color" value="<?= $hex ?>" <?= ($current['color'] ?? PALETTE[0]) === $hex ? 'checked' : '' ?>>
        <label for="col<?= $i ?>" style="background: <?= $hex ?>"><span class="sr"><?= $hex ?></span></label>
      <?php endforeach; ?>
    </fieldset>
    <div class="actions"><button class="btn"><?= $current ? 'Save' : 'Add category' ?></button>
      <?php if ($current): ?><a class="btn ghost" href="categories.php">Cancel</a><?php endif; ?></div>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
