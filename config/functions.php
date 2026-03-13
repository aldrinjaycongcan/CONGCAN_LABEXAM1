<?php

function getProductTypes(PDO $pdo): array
{
    $statement = $pdo->query('SELECT id, type_name FROM product_types ORDER BY type_name');
    return $statement->fetchAll();
}

function getBrands(PDO $pdo): array
{
    $statement = $pdo->query('SELECT id, product_type_id, brand_name FROM brands ORDER BY brand_name');
    return $statement->fetchAll();
}

function getBrandsByType(PDO $pdo, int $productTypeId): array
{
    $statement = $pdo->prepare('SELECT id, brand_name FROM brands WHERE product_type_id = ? ORDER BY brand_name');
    $statement->execute([$productTypeId]);
    return $statement->fetchAll();
}

function getProduct(PDO $pdo, int $id): array|false
{
    $statement = $pdo->prepare('
        SELECT p.*, pt.type_name, b.brand_name
        FROM products p
        INNER JOIN product_types pt ON pt.id = p.product_type_id
        INNER JOIN brands b ON b.id = p.brand_id
        WHERE p.id = ?
    ');
    $statement->execute([$id]);
    return $statement->fetch();
}

function isBrandValidForType(PDO $pdo, int $brandId, int $productTypeId): bool
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM brands WHERE id = ? AND product_type_id = ?');
    $statement->execute([$brandId, $productTypeId]);
    return (bool) $statement->fetchColumn();
}

function uploadedPictureData(string $fieldName): ?string
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }

    $tmpName = $_FILES[$fieldName]['tmp_name'];
    $mimeType = mime_content_type($tmpName) ?: '';
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    if (!in_array($mimeType, $allowedTypes, true)) {
        throw new RuntimeException('Only JPG, PNG, WEBP, or GIF images are allowed.');
    }

    return file_get_contents($tmpName) ?: null;
}

function pictureSource(?string $blob): ?string
{
    if ($blob === null) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->buffer($blob) ?: 'image/jpeg';
    return 'data:' . $mimeType . ';base64,' . base64_encode($blob);
}

function oldValue(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $default;
}
