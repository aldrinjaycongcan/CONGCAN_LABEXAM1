<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/config/functions.php';

$productTypes = getProductTypes($pdo);
$brands = getBrands($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productTypeId = (int) ($_POST['product_type_id'] ?? 0);
    $brandId = (int) ($_POST['brand_id'] ?? 0);
    $productName = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    try {
        if ($productTypeId <= 0 || $brandId <= 0 || $productName === '') {
            throw new RuntimeException('Product type, brand, and product name are required.');
        }

        if (!isBrandValidForType($pdo, $brandId, $productTypeId)) {
            throw new RuntimeException('Selected brand does not belong to the selected product type.');
        }

        $picture = uploadedPictureData('picture');

        $statement = $pdo->prepare('
            INSERT INTO products (product_type_id, brand_id, product_name, description, picture)
            VALUES (?, ?, ?, ?, ?)
        ');
        $statement->execute([
            $productTypeId,
            $brandId,
            $productName,
            $description !== '' ? $description : null,
            $picture,
        ]);

        header('Location: index.php');
        exit;
    } catch (Throwable $throwable) {
        $error = $throwable->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Product</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f7f6f3;
            --panel: #ffffff;
            --border: #e0ded9;
            --text: #2a2a2a;
            --muted: #6b6b6b;
            --accent: #3c6e71;
            --accent-strong: #284b52;
            --danger-bg: #fdeceb;
            --danger-text: #a33a2f;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        .page {
            max-width: 920px;
            margin: 0 auto;
            padding: 32px 18px 60px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }
        .header-title h1 {
            margin: 0 0 6px;
            font-size: clamp(2rem, 4vw, 2.7rem);
        }
        .header-title p {
            margin: 0;
            color: var(--muted);
            max-width: 560px;
            line-height: 1.6;
        }
        .header-actions {
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .pill {
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(60, 110, 113, 0.08);
            color: var(--accent-strong);
            font-weight: 600;
            font-size: 0.85rem;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--accent-strong);
            font-weight: 600;
        }
        .panel {
            border-radius: 20px;
            border: 1px solid var(--border);
            background: var(--panel);
            padding: 32px;
            box-shadow: 0 20px 60px rgba(24, 35, 30, 0.06);
        }
        .panel h2 {
            margin-top: 0;
            margin-bottom: 8px;
            font-size: 1.35rem;
        }
        .panel > p {
            margin-top: 0;
            margin-bottom: 24px;
            color: var(--muted);
        }
        .error {
            margin-bottom: 20px;
            padding: 14px 16px;
            border-radius: 14px;
            background: var(--danger-bg);
            border: 1px solid rgba(163, 58, 47, 0.3);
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
            margin-bottom: 8px;
        }
        .hint {
            margin: -6px 0 10px;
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
            background: #fbfaf8;
            font: inherit;
            color: var(--text);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        textarea {
            resize: vertical;
            min-height: 140px;
        }
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(60, 110, 113, 0.15);
            background: #fff;
        }
        .upload-box {
            border: 1px dashed var(--border);
            border-radius: 16px;
            padding: 18px;
            background: #fcfbf9;
        }
        .upload-box p {
            margin: 0 0 12px;
            color: var(--muted);
            line-height: 1.5;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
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
            box-shadow: 0 12px 30px rgba(60, 110, 113, 0.22);
        }
        .button.secondary {
            background: rgba(60, 110, 113, 0.1);
            color: var(--accent-strong);
        }
        .button:active {
            transform: translateY(1px);
        }
        @media (max-width: 780px) {
            .panel {
                padding: 24px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
            }
            .header-actions {
                justify-content: space-between;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="page">
        <div class="header">
            <div class="header-title">
                <p class="pill">Create Record</p>
                <h1>Add A Product</h1>
                <p>Keep your database tidy by entering the category first, then a matching brand. Attach a picture if you want the product to stand out on the list.</p>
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
            <p>This form validates the product type/brand relationship automatically so everything stays in sync.</p>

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
                                <option value="<?= $type['id'] ?>" <?= (string) oldValue('product_type_id') === (string) $type['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type['type_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="brand_id">Brand</label>
                        <p class="hint">Only matching brands remain visible.</p>
                        <select name="brand_id" id="brand_id" required>
                            <option value="">Select brand</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>" data-type-id="<?= $brand['product_type_id'] ?>" <?= (string) oldValue('brand_id') === (string) $brand['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($brand['brand_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid full">
                    <div>
                        <label for="product_name">Product Name</label>
                        <input type="text" name="product_name" id="product_name" value="<?= htmlspecialchars((string) oldValue('product_name')) ?>" required>
                    </div>
                    <div>
                        <label for="description">Description</label>
                        <textarea name="description" id="description"><?= htmlspecialchars((string) oldValue('description')) ?></textarea>
                    </div>
                    <div>
                        <label for="picture">Product Picture</label>
                        <div class="upload-box">
                            <p>Accepted formats: JPG, PNG, WEBP, and GIF. Leave empty if you only need the core CRUD submission.</p>
                            <input type="file" name="picture" id="picture" accept=".jpg,.jpeg,.png,.webp,.gif">
                        </div>
                    </div>
                </div>

                <div class="actions">
                    <a class="button secondary" href="index.php">Cancel</a>
                    <button class="button primary" type="submit">Save Product</button>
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
