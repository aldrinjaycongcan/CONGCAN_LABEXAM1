<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/config/functions.php';

$requestedId = null;
$invalidId = false;

if (array_key_exists('id', $_GET)) {
    $filteredId = filter_var($_GET['id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);

    if ($filteredId === false) {
        $invalidId = true;
    } else {
        $requestedId = $filteredId;
    }
}

$product = null;
$fallbackUsed = false;

if (!$invalidId) {
    if ($requestedId !== null) {
        $product = getProduct($pdo, $requestedId);
    } else {
        $latestId = (int) ($pdo->query('SELECT id FROM products ORDER BY id DESC LIMIT 1')->fetchColumn() ?: 0);

        if ($latestId > 0) {
            $product = getProduct($pdo, $latestId);
            $fallbackUsed = true;
        }
    }
}

$errorMessage = '';

if (!$product) {
    http_response_code(404);
    $errorMessage = $invalidId
        ? 'The product identifier is invalid.'
        : ($requestedId !== null ? 'Product not found.' : 'There are no products to display yet.');
}

$picture = $product ? pictureSource($product['picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Product</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f6f7f8;
            --panel: #ffffff;
            --border: #e0e4ea;
            --text: #1f252d;
            --muted: #6f7782;
            --accent: #2f6fed;
            --danger: #d64545;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        .container {
            max-width: 980px;
            margin: 0 auto;
            padding: 36px 20px 60px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            margin-bottom: 24px;
        }
        .header h1 {
            margin: 0 0 8px;
            font-size: clamp(2rem, 4vw, 3rem);
        }
        .button {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 999px;
            border: 1px solid transparent;
            text-decoration: none;
            color: white;
            background: var(--accent);
            font-weight: 600;
            transition: transform 0.1s ease;
        }
        .button:active { transform: translateY(1px); }
        .button.secondary {
            background: transparent;
            color: var(--accent);
            border-color: var(--accent);
        }
        .button.danger {
            background: var(--danger);
        }
        .button.link {
            border: none;
            padding: 0;
            background: none;
            color: var(--accent);
        }
        .layout {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
        }
        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(31, 37, 45, 0.08);
        }
        .image-wrap {
            background: #f2f4f7;
            min-height: 280px;
            display: grid;
            place-items: center;
        }
        .image-wrap img {
            width: 100%;
            height: 100%;
            max-height: 420px;
            object-fit: cover;
        }
        .placeholder {
            width: 100%;
            min-height: 280px;
            display: grid;
            place-items: center;
            color: var(--muted);
            font-size: 0.95rem;
        }
        .content {
            padding: 24px;
        }
        .content h2 {
            margin-top: 0;
            margin-bottom: 12px;
            font-size: 1.8rem;
        }
        .meta {
            display: grid;
            gap: 16px;
        }
        .meta-item {
            padding: 16px 18px;
            border-radius: 16px;
            border: 1px dashed var(--border);
            background: #fdfefe;
        }
        .meta-item strong {
            display: block;
            margin-bottom: 4px;
            font-size: 0.9rem;
            text-transform: uppercase;
            color: var(--muted);
            letter-spacing: 0.08em;
        }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        .notice {
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: 12px;
            background: rgba(47, 111, 237, 0.08);
            color: var(--accent);
            border: 1px solid rgba(47, 111, 237, 0.2);
            font-weight: 600;
        }
        .empty {
            margin-top: 20px;
            padding: 40px 28px;
            border-radius: 20px;
            border: 1px dashed var(--border);
            background: var(--panel);
            text-align: center;
            box-shadow: 0 20px 50px rgba(31, 37, 45, 0.06);
        }
        .empty p {
            max-width: 520px;
            margin: 12px auto 0;
            color: var(--muted);
            line-height: 1.6;
        }
        .empty-actions {
            margin-top: 24px;
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        p.description {
            margin: 0;
            line-height: 1.7;
        }
        @media (max-width: 820px) {
            .layout {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>View Product</h1>
                <p style="color: var(--muted); margin: 0;">Full details with joined type and brand information.</p>
            </div>
            <div class="actions">
                <a class="button secondary" href="index.php">Back to List</a>
                <?php if ($product): ?>
                    <a class="button" href="edit.php?id=<?= htmlspecialchars((string) $product['id']) ?>">Edit Product</a>
                    <a class="button danger" href="delete.php?id=<?= htmlspecialchars((string) $product['id']) ?>" onclick="return confirm('Delete this product?');">Delete Product</a>
                <?php elseif ($errorMessage === 'There are no products to display yet.'): ?>
                    <a class="button" href="create.php">Add Product</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($product): ?>
            <?php if ($fallbackUsed): ?>
                <div class="notice">Showing the most recent product because no product ID was provided.</div>
            <?php endif; ?>

            <div class="layout">
                <div class="card">
                    <div class="image-wrap">
                        <?php if ($picture): ?>
                            <img src="<?= $picture ?>" alt="Product image">
                        <?php else: ?>
                            <div class="placeholder">No image uploaded</div>
                        <?php endif; ?>
                    </div>
                    <div class="content">
                        <h2><?= htmlspecialchars($product['product_name']) ?></h2>
                        <p class="description"><?= nl2br(htmlspecialchars($product['description'] ?? '')) ?></p>
                    </div>
                </div>

                <div class="meta">
                    <div class="meta-item">
                        <strong>Product ID</strong>
                        <span><?= htmlspecialchars((string) $product['id']) ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Product Type</strong>
                        <span><?= htmlspecialchars($product['type_name']) ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Brand</strong>
                        <span><?= htmlspecialchars($product['brand_name']) ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Created At</strong>
                        <span><?= htmlspecialchars($product['created_at']) ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Updated At</strong>
                        <span><?= htmlspecialchars($product['updated_at']) ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Picture Status</strong>
                        <span><?= $picture ? 'Uploaded' : 'Not uploaded' ?></span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty">
                <h2><?= htmlspecialchars($errorMessage) ?></h2>
                <?php if ($errorMessage === 'There are no products to display yet.'): ?>
                    <p>Add a product first, then return here to preview its full details.</p>
                <?php elseif ($invalidId): ?>
                    <p>The supplied product ID must be a positive whole number. Use the list to pick a valid record.</p>
                <?php else: ?>
                    <p>The requested product could not be found. Go back to the list and choose another record to continue.</p>
                <?php endif; ?>
                <div class="empty-actions">
                    <a class="button secondary" href="index.php">Back to List</a>
                    <?php if ($errorMessage === 'There are no products to display yet.'): ?>
                        <a class="button" href="create.php">Add Product</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
