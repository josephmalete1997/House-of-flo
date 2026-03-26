<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';
require_once dirname(__DIR__) . '/includes/product_categories.php';
require_once dirname(__DIR__) . '/includes/product_upload.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $did = (int) $_POST['delete_id'];
        if ($did > 0) {
            try {
                $st = $pdo->prepare('SELECT image_path FROM products WHERE id = ?');
                $st->execute([$did]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    hof_product_delete_uploaded_file($row['image_path'] ?? null);
                }
                $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$did]);
                $msg = 'Product deleted.';
            } catch (Throwable $e) {
                $err = 'Cannot delete: product may appear on past orders. Deactivate it instead.';
            }
        }
    } elseif (isset($_POST['save'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceLabel = trim((string) ($_POST['price'] ?? ''));
        $manualPath = trim((string) ($_POST['image_path'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $active = isset($_POST['active']) ? 1 : 0;
        $availableInStore = isset($_POST['available_in_store']) ? 1 : 0;
        $roomCategory = hof_normalize_room_category((string) ($_POST['room_category'] ?? ''));
        $removeImage = isset($_POST['remove_image']);
        $file = $_FILES['product_image'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        $pendingUpload = ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($name === '') {
            $err = 'Name is required.';
        } else {
            if ($slug === '') {
                $slug = hof_slug($name);
            }
            $cents = hof_parse_rand_to_cents($priceLabel);
            if ($cents <= 0) {
                $err = 'Enter a valid price (e.g. R6 500 or 6500).';
            } else {
                $uploadErr = hof_product_validate_upload($file);
                if ($uploadErr !== null) {
                    $err = $uploadErr;
                }
            }
        }

        if ($err === '') {
            $oldImg = null;
            if ($id > 0) {
                $st = $pdo->prepare('SELECT image_path FROM products WHERE id = ?');
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                $oldImg = $row['image_path'] ?? null;
            }

            try {
                if ($id > 0) {
                    if ($pendingUpload) {
                        $saved = hof_product_save_uploaded_file($file, $id);
                        if ($saved === null) {
                            $err = 'Could not save image.';
                        } else {
                            if ($oldImg !== null && $oldImg !== $saved && hof_product_is_deletable_product_image($oldImg)) {
                                hof_product_delete_uploaded_file($oldImg);
                            }
                            $finalPath = $saved;
                        }
                    } elseif ($removeImage) {
                        hof_product_delete_uploaded_file($oldImg);
                        $finalPath = null;
                    } elseif ($manualPath !== '') {
                        if ($oldImg !== null && $oldImg !== $manualPath && hof_product_is_deletable_product_image($oldImg)) {
                            hof_product_delete_uploaded_file($oldImg);
                        }
                        $finalPath = $manualPath;
                    } else {
                        $finalPath = $oldImg;
                    }

                    if ($err === '') {
                        $pdo->prepare(
                            'UPDATE products SET name=?, slug=?, description=?, price_cents=?, image_path=?, room_category=?, sort_order=?, active=?, available_in_store=?, updated_at=NOW() WHERE id=?'
                        )->execute([$name, $slug, $description, $cents, $finalPath, $roomCategory, $sortOrder, $active, $availableInStore, $id]);
                        $msg = 'Product updated.';
                    }
                } else {
                    $finalPath = null;
                    if (!$pendingUpload && $manualPath !== '') {
                        $finalPath = $manualPath;
                    }

                    $pdo->prepare(
                        'INSERT INTO products (name, slug, description, price_cents, image_path, room_category, sort_order, active, available_in_store) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$name, $slug, $description, $cents, $finalPath, $roomCategory, $sortOrder, $active, $availableInStore]);
                    $newId = (int) $pdo->lastInsertId();

                    if ($pendingUpload) {
                        $saved = hof_product_save_uploaded_file($file, $newId);
                        if ($saved === null) {
                            $err = 'Could not save image.';
                        } else {
                            $pdo->prepare('UPDATE products SET image_path=? WHERE id=?')->execute([$saved, $newId]);
                        }
                    }

                    if ($err === '') {
                        $msg = 'Product added.';
                    }
                }
            } catch (Throwable $e) {
                $err = 'Could not save (duplicate slug?).';
            }
        }
    }
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch(PDO::FETCH_ASSOC);
}

/** Server-side values for the edit modal (GET ?edit=, or repopulate after failed update). */
$modalEdit = null;
$autoOpenEditModal = false;
if ($err !== '' && isset($_POST['save']) && (int) ($_POST['id'] ?? 0) > 0) {
    $autoOpenEditModal = true;
    $modalEdit = [
        'id' => (int) $_POST['id'],
        'name' => (string) ($_POST['name'] ?? ''),
        'slug' => (string) ($_POST['slug'] ?? ''),
        'description' => (string) ($_POST['description'] ?? ''),
        'price' => (string) ($_POST['price'] ?? ''),
        'image_path' => (string) ($_POST['image_path'] ?? ''),
        'room_category' => hof_normalize_room_category((string) ($_POST['room_category'] ?? '')),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'active' => isset($_POST['active']) ? 1 : 0,
        'available_in_store' => isset($_POST['available_in_store']) ? 1 : 0,
    ];
} elseif ($edit && $editId > 0) {
    $autoOpenEditModal = true;
    $modalEdit = $edit;
}

/** Repopulate add-product modal after failed create (id = 0). */
$modalAdd = null;
$autoOpenAddModal = false;
if ($err !== '' && isset($_POST['save']) && (int) ($_POST['id'] ?? 0) === 0) {
    $autoOpenAddModal = true;
    $modalAdd = [
        'name' => (string) ($_POST['name'] ?? ''),
        'slug' => (string) ($_POST['slug'] ?? ''),
        'description' => (string) ($_POST['description'] ?? ''),
        'price' => (string) ($_POST['price'] ?? ''),
        'image_path' => (string) ($_POST['image_path'] ?? ''),
        'room_category' => hof_normalize_room_category((string) ($_POST['room_category'] ?? '')),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'active' => isset($_POST['active']) ? 1 : 0,
        'available_in_store' => isset($_POST['available_in_store']) ? 1 : 0,
    ];
}

if ($autoOpenAddModal) {
    $autoOpenEditModal = false;
    $modalEdit = null;
}

$products = $pdo->query('SELECT * FROM products ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Products';
require __DIR__ . '/includes/header.php';
?>

<?php if ($msg !== ''): ?><p class="hof-alert ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<div class="hof-products-page-head">
    <h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin:0;">Products</h1>
    <button type="button" class="hof-btn" id="hof-product-add-open"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add product</button>
</div>

<div style="overflow-x:auto;margin-bottom:32px;">
    <table class="hof-table">
        <thead>
            <tr>
                <th></th>
                <th>ID</th>
                <th>Name</th>
                <th>Room</th>
                <th>From price</th>
                <th>In store</th>
                <th>Active</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <?php
                $thumb = (string) ($p['image_path'] ?? '');
                $thumbUrl = hof_product_image_src($thumb) ?? '';
                $inStore = isset($p['available_in_store']) ? (int) $p['available_in_store'] : 1;
                $roomSlug = hof_normalize_room_category($p['room_category'] ?? null);
                $roomLabel = hof_product_categories()[$roomSlug]['label'] ?? $roomSlug;
                $editPayload = [
                    'id' => (int) $p['id'],
                    'name' => (string) $p['name'],
                    'slug' => (string) $p['slug'],
                    'description' => (string) ($p['description'] ?? ''),
                    'price' => hof_format_rand((int) $p['price_cents']),
                    'image_path' => (string) ($p['image_path'] ?? ''),
                    'image_url' => $thumbUrl,
                    'room_category' => $roomSlug,
                    'sort_order' => (int) ($p['sort_order'] ?? 0),
                    'active' => (int) $p['active'],
                    'available_in_store' => $inStore,
                    'has_image' => $thumb !== '',
                ];
                $editJson = htmlspecialchars(
                    json_encode($editPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
                <tr>
                    <td style="width:48px;">
                        <?php if ($thumbUrl !== ''): ?>
                            <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="" width="40" height="40" style="object-fit:cover;border-radius:4px;border:1px solid rgba(212,175,55,0.25);">
                        <?php else: ?>
                            <span style="display:inline-block;width:40px;height:40px;background:rgba(255,255,255,0.06);border-radius:4px;"></span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $p['id'] ?></td>
                    <td><?= htmlspecialchars((string) $p['name']) ?></td>
                    <td><?= htmlspecialchars($roomLabel) ?></td>
                    <td><?= htmlspecialchars(hof_format_rand_from((int) $p['price_cents'])) ?></td>
                    <td><?= $inStore ? 'Yes' : 'No' ?></td>
                    <td><?= (int) $p['active'] ? 'Yes' : 'No' ?></td>
                    <td>
                        <button type="button" class="hof-btn-ghost hof-product-edit-open" style="padding:6px 12px;font-size:0.85rem;" data-product="<?= $editJson ?>">Edit</button>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this product?');">
                            <input type="hidden" name="delete_id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="hof-btn-ghost" style="padding:6px 12px;font-size:0.7rem;margin-left:8px;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$a = $modalAdd;
$m = $modalEdit;
$editPriceVal = '';
if ($m) {
    if (isset($m['price_cents'])) {
        $editPriceVal = hof_format_rand((int) $m['price_cents']);
    } else {
        $editPriceVal = (string) ($m['price'] ?? '');
    }
}
$editShowRemove = $m && (($m['image_path'] ?? '') !== '');
$editPreviewUrl = '';
if ($m && (($m['image_path'] ?? '') !== '')) {
    $editPreviewUrl = hof_product_image_src((string) $m['image_path']) ?? '';
}
$addRoom = $a ? hof_normalize_room_category($a['room_category'] ?? null) : 'living_room';
?>
<dialog id="hof-product-add-dialog" class="hof-admin-modal" aria-labelledby="hof-product-add-title">
    <div class="hof-admin-modal-inner">
        <div class="hof-admin-modal-head">
            <h2 id="hof-product-add-title" class="hof-admin-modal-title">Add product</h2>
            <button type="button" class="hof-admin-modal-close" aria-label="Close">&times;</button>
        </div>
        <form class="hof-form hof-form--compact" method="post" action="<?= htmlspecialchars(hof_admin_url('products')) ?>" enctype="multipart/form-data" id="hof-product-add-form">
            <input type="hidden" name="save" value="1">
            <input type="hidden" name="id" id="add-id" value="0">

            <label for="add-name">Name</label>
            <input type="text" id="add-name" name="name" required maxlength="200" value="<?= $a ? htmlspecialchars((string) ($a['name'] ?? '')) : '' ?>">

            <label for="add-slug">Slug (URL)</label>
            <input type="text" id="add-slug" name="slug" maxlength="200" placeholder="auto from name if empty" value="<?= $a ? htmlspecialchars((string) ($a['slug'] ?? '')) : '' ?>">

            <label for="add-description">Description</label>
            <textarea id="add-description" name="description" maxlength="8000"><?= $a ? htmlspecialchars((string) ($a['description'] ?? '')) : '' ?></textarea>

            <label for="add-room_category">Room category</label>
            <select id="add-room_category" name="room_category" required>
                <?php foreach (hof_product_categories() as $cslug => $cmeta): ?>
                    <option value="<?= htmlspecialchars($cslug) ?>"<?= $addRoom === $cslug ? ' selected' : '' ?>><?= htmlspecialchars($cmeta['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="add-price">From price (e.g. R6 500 or 6500)</label>
            <input type="text" id="add-price" name="price" required value="<?= $a ? htmlspecialchars((string) ($a['price'] ?? '')) : '' ?>">

            <label for="add-product_image">Product image (JPEG, PNG, WebP, or GIF — max 5 MB)</label>
            <input type="file" id="add-product_image" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif">

            <label for="add-image_path">Or image path (relative to site root — optional if you upload)</label>
            <input type="text" id="add-image_path" name="image_path" maxlength="500" placeholder="assets/products/example.jpeg" value="<?= $a ? htmlspecialchars((string) ($a['image_path'] ?? '')) : '' ?>">

            <label for="add-sort_order">Sort order</label>
            <input type="number" id="add-sort_order" name="sort_order" value="<?= $a ? (int) ($a['sort_order'] ?? 0) : 0 ?>">

            <label class="hof-form-check">
                <input type="checkbox" name="active" value="1" id="add-active" <?= $a ? ((int) ($a['active'] ?? 0) ? 'checked' : '') : 'checked' ?>>
                <span>Active (visible in store)</span>
            </label>

            <label class="hof-form-check">
                <input type="checkbox" name="available_in_store" value="1" id="add-available_in_store" <?= $a ? ((int) ($a['available_in_store'] ?? 0) ? 'checked' : '') : 'checked' ?>>
                <span>Available in showroom (shown on shop listing)</span>
            </label>

            <div class="hof-admin-modal-actions">
                <button type="submit" class="hof-btn">Add product</button>
                <button type="button" class="hof-btn-ghost hof-admin-modal-cancel">Cancel</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="hof-product-edit-dialog" class="hof-admin-modal" aria-labelledby="hof-product-edit-title">
    <div class="hof-admin-modal-inner">
        <div class="hof-admin-modal-head">
            <h2 id="hof-product-edit-title" class="hof-admin-modal-title">Edit product</h2>
            <button type="button" class="hof-admin-modal-close" aria-label="Close">&times;</button>
        </div>
        <form class="hof-form hof-form--compact" method="post" action="<?= htmlspecialchars(hof_admin_url('products')) ?>" enctype="multipart/form-data" id="hof-product-edit-form">
            <input type="hidden" name="save" value="1">
            <input type="hidden" name="id" id="edit-id" value="<?= $m ? (int) ($m['id'] ?? 0) : 0 ?>">

            <label for="edit-name">Name</label>
            <input type="text" id="edit-name" name="name" required maxlength="200" value="<?= $m ? htmlspecialchars((string) ($m['name'] ?? '')) : '' ?>">

            <label for="edit-slug">Slug (URL)</label>
            <input type="text" id="edit-slug" name="slug" maxlength="200" placeholder="auto from name if empty" value="<?= $m ? htmlspecialchars((string) ($m['slug'] ?? '')) : '' ?>">

            <label for="edit-description">Description</label>
            <textarea id="edit-description" name="description" maxlength="8000"><?= $m ? htmlspecialchars((string) ($m['description'] ?? '')) : '' ?></textarea>

            <label for="edit-room_category">Room category</label>
            <select id="edit-room_category" name="room_category" required>
                <?php
                $editRoom = $m ? hof_normalize_room_category($m['room_category'] ?? null) : 'living_room';
                foreach (hof_product_categories() as $cslug => $cmeta):
                ?>
                    <option value="<?= htmlspecialchars($cslug) ?>"<?= $editRoom === $cslug ? ' selected' : '' ?>><?= htmlspecialchars($cmeta['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="edit-price">From price (e.g. R6 500 or 6500)</label>
            <input type="text" id="edit-price" name="price" required value="<?= $m ? htmlspecialchars($editPriceVal) : '' ?>">

            <label for="edit-product_image">Product image (JPEG, PNG, WebP, or GIF — max 5 MB)</label>
            <input type="file" id="edit-product_image" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif">

            <div class="hof-product-edit-preview" id="edit-image-preview-wrap"<?= $editPreviewUrl === '' ? ' hidden' : '' ?>>
                <p class="hof-edit-preview-caption">Current image</p>
                <img id="edit-image-preview-img" class="hof-product-edit-preview-img" src="<?= $editPreviewUrl !== '' ? htmlspecialchars($editPreviewUrl) : '' ?>" alt="">
            </div>

            <div class="hof-edit-remove-image-wrap" style="<?= $editShowRemove ? '' : 'display:none;' ?>">
                <p class="hof-edit-current-image" style="margin:8px 0 0;font-size:0.85rem;color:var(--hof-muted);"><?php if ($editShowRemove): ?>Path: <?= htmlspecialchars((string) $m['image_path']) ?><?php endif; ?></p>
                <label class="hof-form-check" style="margin-top:10px;">
                    <input type="checkbox" name="remove_image" value="1" id="edit-remove_image">
                    <span>Remove current image</span>
                </label>
            </div>

            <label for="edit-image_path">Or image path (optional if you upload)</label>
            <input type="text" id="edit-image_path" name="image_path" maxlength="500" placeholder="assets/products/example.jpeg" value="<?= $m ? htmlspecialchars((string) ($m['image_path'] ?? '')) : '' ?>">

            <label for="edit-sort_order">Sort order</label>
            <input type="number" id="edit-sort_order" name="sort_order" value="<?= $m ? (int) ($m['sort_order'] ?? 0) : 0 ?>">

            <label class="hof-form-check">
                <input type="checkbox" name="active" value="1" id="edit-active" <?= !$m || (int) ($m['active'] ?? 0) ? 'checked' : '' ?>>
                <span>Active (visible in store)</span>
            </label>

            <label class="hof-form-check">
                <input type="checkbox" name="available_in_store" value="1" id="edit-available_in_store" <?= !$m || (int) ($m['available_in_store'] ?? 1) ? 'checked' : '' ?>>
                <span>Available in showroom (shown on shop listing)</span>
            </label>

            <div class="hof-admin-modal-actions">
                <button type="submit" class="hof-btn">Update product</button>
                <button type="button" class="hof-btn-ghost hof-admin-modal-cancel">Cancel</button>
            </div>
        </form>
    </div>
</dialog>

<script>
(function () {
    var dlg = document.getElementById('hof-product-edit-dialog');
    if (!dlg) return;
    var currentPathEl = dlg.querySelector('.hof-edit-current-image');
    var removeWrap = dlg.querySelector('.hof-edit-remove-image-wrap');
    var previewWrap = document.getElementById('edit-image-preview-wrap');
    var previewImg = document.getElementById('edit-image-preview-img');
    var fileInput = document.getElementById('edit-product_image');
    var lastImageUrl = '';

    function setImagePreview(url) {
        if (!previewWrap || !previewImg) return;
        if (url) {
            previewImg.src = url;
            previewImg.alt = '';
            previewWrap.hidden = false;
        } else {
            previewImg.removeAttribute('src');
            previewImg.alt = '';
            previewWrap.hidden = true;
        }
    }

    function setEditForm(d) {
        document.getElementById('edit-id').value = d.id;
        document.getElementById('edit-name').value = d.name || '';
        document.getElementById('edit-slug').value = d.slug || '';
        document.getElementById('edit-description').value = d.description || '';
        var roomSel = document.getElementById('edit-room_category');
        if (roomSel) roomSel.value = d.room_category || 'living_room';
        document.getElementById('edit-price').value = d.price || '';
        document.getElementById('edit-image_path').value = d.image_path || '';
        document.getElementById('edit-sort_order').value = d.sort_order != null ? String(d.sort_order) : '0';
        document.getElementById('edit-active').checked = Number(d.active) === 1;
        document.getElementById('edit-available_in_store').checked = Number(d.available_in_store) === 1;
        document.getElementById('edit-remove_image').checked = false;
        document.getElementById('edit-product_image').value = '';
        lastImageUrl = d.image_url || '';
        setImagePreview(lastImageUrl);
        if (currentPathEl) {
            var p = d.image_path || '';
            if (p) {
                currentPathEl.textContent = 'Path: ' + p;
                removeWrap.style.display = '';
            } else {
                currentPathEl.textContent = '';
                removeWrap.style.display = 'none';
            }
        }
    }

    if (previewImg && previewImg.getAttribute('src')) {
        lastImageUrl = previewImg.getAttribute('src');
    }

    var removeImgCb = document.getElementById('edit-remove_image');
    if (removeImgCb) {
        removeImgCb.addEventListener('change', function () {
            if (removeImgCb.checked) {
                setImagePreview('');
            } else {
                setImagePreview(lastImageUrl);
            }
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            var f = fileInput.files && fileInput.files[0];
            if (!f || !previewImg) return;
            try {
                var u = URL.createObjectURL(f);
                previewImg.onload = function () {
                    try { URL.revokeObjectURL(u); } catch (e) {}
                    previewImg.onload = null;
                };
                previewImg.src = u;
                previewImg.alt = 'New upload preview';
                if (previewWrap) previewWrap.hidden = false;
                var rm = document.getElementById('edit-remove_image');
                if (rm) rm.checked = false;
            } catch (e) {}
        });
    }

    document.querySelectorAll('.hof-product-edit-open').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                setEditForm(JSON.parse(btn.getAttribute('data-product')));
                dlg.showModal();
                document.getElementById('edit-name').focus();
            } catch (e) {}
        });
    });

    dlg.querySelector('.hof-admin-modal-close').addEventListener('click', function () {
        dlg.close();
    });
    dlg.querySelector('.hof-admin-modal-cancel').addEventListener('click', function () {
        dlg.close();
    });
    dlg.addEventListener('click', function (e) {
        if (e.target === dlg) dlg.close();
    });

    <?php if ($autoOpenEditModal && $modalEdit): ?>
    dlg.showModal();
    <?php endif; ?>
})();
</script>

<script>
(function () {
    var addDlg = document.getElementById('hof-product-add-dialog');
    var openBtn = document.getElementById('hof-product-add-open');
    if (!addDlg || !openBtn) return;
    var addForm = document.getElementById('hof-product-add-form');

    function resetAddForm() {
        if (!addForm) return;
        addForm.reset();
        var hid = document.getElementById('add-id');
        if (hid) hid.value = '0';
        var room = document.getElementById('add-room_category');
        if (room) room.value = 'living_room';
        var ac = document.getElementById('add-active');
        if (ac) ac.checked = true;
        var st = document.getElementById('add-available_in_store');
        if (st) st.checked = true;
        var so = document.getElementById('add-sort_order');
        if (so) so.value = '0';
    }

    openBtn.addEventListener('click', function () {
        resetAddForm();
        addDlg.showModal();
        var n = document.getElementById('add-name');
        if (n) n.focus();
    });

    addDlg.querySelector('.hof-admin-modal-close').addEventListener('click', function () {
        addDlg.close();
    });
    addDlg.querySelector('.hof-admin-modal-cancel').addEventListener('click', function () {
        addDlg.close();
    });
    addDlg.addEventListener('click', function (e) {
        if (e.target === addDlg) {
            addDlg.close();
        }
    });

    <?php if ($autoOpenAddModal && $modalAdd): ?>
    addDlg.showModal();
    <?php endif; ?>
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
