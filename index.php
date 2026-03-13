<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/config/functions.php';

$statement = $pdo->query('
    SELECT
        p.id,
        p.product_name,
        p.description,
        p.picture,
        p.created_at,
        p.updated_at,
        pt.type_name,
        b.brand_name
    FROM products p
    INNER JOIN product_types pt ON pt.id = p.product_type_id
    INNER JOIN brands b ON b.id = p.brand_id
    ORDER BY p.id DESC
');
$products = $statement->fetchAll();
$totalProducts = count($products);
$withPictures = 0;

foreach ($products as $product) {
    if ($product['picture'] !== null) {
        $withPictures++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management CRUD</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f6f7f8;
            --panel: #ffffff;
            --border: #e2e5ea;
            --text: #1f252d;
            --muted: #707a85;
            --accent: #2f6fed;
            --accent-soft: rgba(47, 111, 237, 0.12);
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px 70px;
        }
        header {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }
        header h1 {
            margin: 0 0 8px;
            font-size: clamp(2rem, 4vw, 2.8rem);
        }
        header p {
            margin: 0;
            color: var(--muted);
            max-width: 620px;
            line-height: 1.6;
        }
        .cta {
            align-self: flex-start;
            padding: 12px 20px;
            border-radius: 12px;
            background: var(--accent);
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 15px 35px rgba(47, 111, 237, 0.25);
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 26px;
        }
        .stat-card {
            padding: 18px 20px;
            border-radius: 16px;
            background: var(--panel);
            border: 1px solid var(--border);
        }
        .stat-card span {
            display: block;
            font-size: 0.9rem;
            text-transform: uppercase;
            color: var(--muted);
            letter-spacing: 0.08em;
            margin-bottom: 6px;
        }
        .stat-card strong {
            font-size: 2rem;
            font-weight: 700;
        }
        .panel {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px;
        }
        .panel-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .panel-head h2 {
            margin: 0;
            font-size: 1.35rem;
        }
        .tag {
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-weight: 600;
            font-size: 0.9rem;
        }
        .table-wrap {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 960px;
        }
        th, td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
        }
        th {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            background: #f9fafb;
        }
        tr:hover td {
            background: #f5f7fb;
        }
        .picture-cell {
            width: 92px;
        }
        .product-image,
        .placeholder {
            width: 70px;
            height: 70px;
            border-radius: 10px;
            border: 1px solid var(--border);
            object-fit: cover;
            background: #f3f4f6;
        }
        .placeholder {
            display: grid;
            place-items: center;
            font-size: 0.78rem;
            color: var(--muted);
        }
        .product-name {
            margin: 0 0 4px;
            font-weight: 600;
        }
        .meta {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            font-size: 0.85rem;
            color: var(--muted);
        }
        .description {
            max-width: 280px;
            color: var(--muted);
            line-height: 1.5;
        }
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .action-link {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            text-decoration: none;
            font-weight: 600;
            color: var(--text);
            font-size: 0.88rem;
        }
        .action-link.delete {
            border-color: rgba(214, 69, 69, 0.3);
            color: var(--danger);
            background: rgba(214, 69, 69, 0.08);
        }
        @media (max-width: 720px) {
            header { flex-direction: column; }
            .panel-head { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
    <main class="container">
        <header>
            <div>
                <p class="tag">Lab Exam 2</p>
                <h1>Product Management System</h1>
                <p>Browse products along with their types, brands, and timestamps. Use the Actions menu to view details, edit records, or remove items.</p>
            </div>
            <a class="cta" href="create.php">Add New Product</a>
        </header>

        <div class="stats">
            <div class="stat-card">
                <span>Total Products</span>
                <strong><?= $totalProducts ?></strong>
            </div>
            <div class="stat-card">
                <span>With Pictures</span>
                <strong><?= $withPictures ?></strong>
            </div>
            <div class="stat-card">
                <span>No Picture Yet</span>
                <strong><?= $totalProducts - $withPictures ?></strong>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>Product List</h2>
                    <p style="margin:4px 0 0; color: var(--muted);">Joined product, type, and brand data in a single table.</p>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Picture</th>
                            <th>Product</th>
                            <th>Description</th>
                            <th>Created</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php $picture = pictureSource($product['picture']); ?>
                            <tr>
                                <td>#<?= htmlspecialchars((string) $product['id']) ?></td>
                                <td class="picture-cell">
                                    <?php if ($picture): ?>
                                        <img class="product-image" src="<?= $picture ?>" alt="Product image">
                                    <?php else: ?>
                                        <div class="placeholder">No image</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <p class="product-name"><?= htmlspecialchars($product['product_name']) ?></p>
                                    <div class="meta">
                                        <span><?= htmlspecialchars($product['type_name']) ?></span>
                                        <span>&middot;</span>
                                        <span><?= htmlspecialchars($product['brand_name']) ?></span>
                                    </div>
                                </td>
                                <td class="description"><?= htmlspecialchars($product['description'] ?? '') ?></td>
                                <td><?= htmlspecialchars($product['created_at']) ?></td>
                                <td><?= htmlspecialchars($product['updated_at']) ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="action-link" href="view.php?id=<?= $product['id'] ?>">View</a>
                                        <a class="action-link" href="edit.php?id=<?= $product['id'] ?>">Edit</a>
                                        <a class="action-link delete" href="delete.php?id=<?= $product['id'] ?>" onclick="return confirm('Delete this product?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
