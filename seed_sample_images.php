<?php

require __DIR__ . '/config/database.php';

$imageMap = [
    1 => __DIR__ . '/assets/images/laptop.png',
    2 => __DIR__ . '/assets/images/mouse.jpg',
    3 => __DIR__ . '/assets/images/milk.jpg',
    4 => __DIR__ . '/assets/images/Tshirt.webp',
    5 => __DIR__ . '/assets/images/pencils.jpg',
];

$statement = $pdo->prepare('UPDATE products SET picture = ? WHERE id = ?');

foreach ($imageMap as $productId => $filePath) {
    if (!is_file($filePath)) {
        echo "Missing file for product {$productId}: {$filePath}" . PHP_EOL;
        continue;
    }

    $blob = file_get_contents($filePath);

    if ($blob === false) {
        echo "Failed to read file for product {$productId}: {$filePath}" . PHP_EOL;
        continue;
    }

    $statement->execute([$blob, $productId]);
    echo "Updated product {$productId} with " . basename($filePath) . PHP_EOL;
}

echo 'Finished seeding sample images.' . PHP_EOL;
