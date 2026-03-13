<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/config/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$product = getProduct($pdo, $id);

if (!$product) {
    exit('Product not found.');
}

$productTypes = getProductTypes($pdo);
$brands = getBrands($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productTypeId = (int) ($_POST['product_type_id'] ?? 0);
    $brandId = (int) ($_POST['brand_id'] ?? 0);
    $productName = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $removePicture = isset($_POST['remove_picture']);

    try {
        if ($productTypeId <= 0 || $brandId <= 0 || $productName === '') {
            throw new RuntimeException('Product type, brand, and product name are required.');
        }

        if (!isBrandValidForType($pdo, $brandId, $productTypeId)) {
            throw new RuntimeException('Selected brand does not belong to the selected product type.');
        }

        $picture = $product['picture'];
        $uploadedPicture = uploadedPictureData('picture');

        if ($removePicture) {
            $picture = null;
        }

        if ($uploadedPicture !== null) {
            $picture = $uploadedPicture;
        }

        $statement = $pdo->prepare('
            UPDATE products
            SET product_type_id = ?, brand_id = ?, product_name = ?, description = ?, picture = ?
            WHERE id = ?
        ');
        $statement->execute([
            $productTypeId,
            $brandId,
            $productName,
            $description !== '' ? $description : null,
            $picture,
            $id,
        ]);

        header('Location: index.php');
        exit;
    } catch (Throwable $throwable) {
        $error = $throwable->getMessage();
        $product = array_merge($product, [
            'product_type_id' => $productTypeId,
            'brand_id' => $brandId,
            'product_name' => $productName,
            'description' => $description,
            'picture' => $removePicture ? null : $product['picture'],
        ]);
    }
}

$picture = pictureSource($product['picture']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f7f7f9;
            --panel: #ffffff;
            --border: #e0e4ea;
            --text: #1f252d;
            --muted: #6b7480;
            --accent: #2f6fed;
            --accent-strong: #2049a8;
            --danger-bg: #fdeceb;
            --danger-text: #b13434;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
            color: var(--text);
            background: var(--bg);
        }
        .page {
            max-width: 980px;
            margin: 0 auto;
            padding: 36px 20px 60px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 26px;
        }
        .header-title h1 {
            margin: 0 0 8px;
            font-size: clamp(2rem, 4vw, 2.7rem);
        }
        .header-title p {
            margin: 0;
            color: var(--muted);
            line-height: 1.6;
            max-width: 560px;
        }
        .header-actions {
            display: flex;
            align-items: flex-start;
        }
        .pill {
            display: inline-flex;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(47, 111, 237, 0.12);
            color: var(--accent);
            font-weight: 600;
            font-size: 0.85rem;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--accent);
            font-weight: 600;
        }
        .panel {
            border-radius: 22px;
            border: 1px solid var(--border);
            background: var(--panel);
            padding: 30px;
            box-shadow: 0 24px 60px rgba(26, 32, 44, 0.08);
        }
        .panel h2 {
            margin: 0 0 8px;
            font-size: 1.35rem;
        }
        .panel > p {
            margin: 0 0 22px;
            color: var(--muted);
        }
        .error {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 14px;
            background: var(--danger-bg);
            border: 1px solid rgba(177, 52, 52, 0.2);
            color: var(--danger-text);
            font-weight: 600;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px 20px;
        }
        .form-grid.full {
            grid-template-columns: 1fr;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .hint {
            margin: -4px 0 10px;
            color: var(--muted);
            font-size: 0.88rem;
        }
        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid var(--border);
            background: #f9fafb;
            font: inherit;
            color: var(--text);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        textarea {
            min-height: 150px;
            resize: vertical;
        }
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(47, 111, 237, 0.18);
            background: #fff;
        }
        .upload-box {
            border: 1px dashed var(--border);
            border-radius: 16px;
            padding: 18px;
            background: #fcfdff;
        }
        .upload-box p {
            margin: 0 0 10px;
            color: var(--muted);
        }
        .preview-panel {
            margin-top: 18px;
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 18px;
            align-items: center;
            padding: 16px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: #f8fafc;
        }
        .preview-panel img {
            width: 160px;
            height: 160px;
            border-radius: 16px;
            object-fit: cover;
            border: 1px solid var(--border);
            background: #edf2f7;
        }
        .remove-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
            font-size: 0.9rem;
            color: var(--muted);
        }
        .remove-row input {
            width: auto;
        }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .button {
            border: none;
            border-radius: 999px;
            padding: 12px 22px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }
        .button.primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 15px 35px rgba(47, 111, 237, 0.25);
        }
        .button.secondary {
            background: rgba(47, 111, 237, 0.12);
            color: var(--accent-strong);
        }
        .button:active {
            transform: translateY(1px);
        }
        @media (max-width: 760px) {
            .panel {
                padding: 24px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .preview-panel {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <main class="page">
        <div class="header">
            <div class="header-title">
                <p class="pill">Edit Record #<?= htmlspecialchars((string) $id) ?></p>
                <h1>Edit Product</h1>
                <p>Update the essentials and keep the product type/brand pairing accurate. Replace, keep, or remove the image in one place.</p>
            </div>
            <div class="header-actions">
                <a class="back-link" href="index.php">
                    <span>&larr;</span>
                    Back to List
                </a>
            </div>
        </div>

        <section class="panel">
            <h2>Product Details</h2>
            <p>All fields stay validated against the database, so the record remains consistent.</p>

            <?php if ($error !== ''): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div>
                        <label for="product_type_id">Product Type</label>
                        <p class="hint">Choose the category first.</p>
                        <select name="product_type_id" id="product_type_id" required>
                            <option value="">Select product type</option>
                            <?php foreach ($productTypes as $type): ?>
                                <option value="<?= $type['id'] ?>" <?= (string) $product['product_type_id'] === (string) $type['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type['type_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="brand_id">Brand</label>
                        <p class="hint">Only brands from the selected type remain visible.</p>
                        <select name="brand_id" id="brand_id" required>
                            <option value="">Select brand</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>" data-type-id="<?= $brand['product_type_id'] ?>" <?= (string) $product['brand_id'] === (string) $brand['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($brand['brand_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid full">
                    <div>
                        <label for="product_name">Product Name</label>
                        <input type="text" name="product_name" id="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
                    </div>

                    <div>
                        <label for="description">Description</label>
                        <textarea name="description" id="description"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                    </div>

                    <div>
                        <label for="picture">Picture</label>
                        <div class="upload-box">
                            <p>Upload a new file to replace the existing image. Accepted formats: JPG, PNG, WEBP, GIF.</p>
                            <input type="file" name="picture" id="picture" accept=".jpg,.jpeg,.png,.webp,.gif">
                        </div>

                        <?php if ($picture): ?>
                            <div class="preview-panel">
                                <img src="<?= $picture ?>" alt="Current product image">
                                <div>
                                    <strong>Current Image</strong>
                                    <p class="hint" style="margin:4px 0 0;">Leave as is, replace it above, or remove it entirely.</p>
                                    <label class="remove-row" for="remove_picture">
                                        <input type="checkbox" name="remove_picture" id="remove_picture">
                                        Remove current picture
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="actions">
                    <a class="button secondary" href="index.php">Cancel</a>
                    <button class="button primary" type="submit">Update Product</button>
                </div>
            </form>
        </section>
    </main>

    <script>
        const typeSelect = document.getElementById('product_type_id');
        const brandSelect = document.getElementById('brand_id');

        function filterBrands() {
            const selectedType = typeSelect.value;

            Array.from(brandSelect.options).forEach((option, index) => {
                if (index === 0) {
                    option.hidden = false;
                    return;
                }

                const matches = option.dataset.typeId === selectedType;
                option.hidden = !matches;

                if (!matches && option.selected) {
                    brandSelect.value = '';
                }
            });
        }

        typeSelect.addEventListener('change', filterBrands);
        filterBrands();
    </script>
</body>
</html>
