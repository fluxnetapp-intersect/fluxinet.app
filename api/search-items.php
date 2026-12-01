<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // Adjust CORS permissions as needed

require_once __DIR__ . '/../config/db.php';

// Retrieve and sanitize search parameters
$query    = trim($_GET['q'] ?? '');
$userLat  = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$userLng  = filter_var($_GET['lng'] ?? null, FILTER_VALIDATE_FLOAT);
$radius   = filter_var($_GET['radius'] ?? 50, FILTER_VALIDATE_FLOAT) ?: 50; // Default radius: 50 km
$category = trim($_GET['category'] ?? '');
$sort     = $_GET['sort'] ?? 'distance'; 
$limit    = filter_var($_GET['limit'] ?? 30, FILTER_VALIDATE_INT) ?: 30;

$hasLocation = ($userLat !== false && $userLat !== null && $userLng !== false && $userLng !== null);

$params = [];
$whereClauses = ["i.is_available = 1"];

// Text Search Filter
if (!empty($query)) {
    $whereClauses[] = "(i.name LIKE ? OR i.description LIKE ? OR s.name LIKE ? OR s.address LIKE ?)";
    $searchTerm = "%{$query}%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}

// Category Filter
if (!empty($category)) {
    $whereClauses[] = "s.category = ?";
    $params[] = $category;
}

$whereSql = implode(" AND ", $whereClauses);

if ($hasLocation) {
    // Haversine formula calculation in kilometers
    $sql = "
        SELECT 
            i.id AS item_id,
            i.name AS item_name,
            i.description AS item_description,
            i.price,
            i.stock_count,
            i.is_available,
            s.id AS store_id,
            s.name AS store_name,
            s.slug AS store_slug,
            s.category AS store_category,
            s.address,
            s.city,
            s.phone,
            s.opening_hours,
            s.is_open,
            s.latitude,
            s.longitude,
            ROUND(
                6371 * ACOS(
                    COS(RADIANS(?)) * COS(RADIANS(s.latitude)) * COS(RADIANS(s.longitude) - RADIANS(?)) + 
                    SIN(RADIANS(?)) * SIN(RADIANS(s.latitude))
                ), 2
            ) AS distance_km
        FROM inventory i
        JOIN stores s ON i.store_id = s.id
        WHERE {$whereSql}
        HAVING distance_km <= ?
    ";

    // Bind parameters for Haversine SELECT calculation
    array_unshift($params, $userLat, $userLng, $userLat);
    $params[] = $radius;

    // Sorting strategies
    if ($sort === 'price_asc') {
        $sql .= " ORDER BY i.price ASC, distance_km ASC";
    } elseif ($sort === 'price_desc') {
        $sql .= " ORDER BY i.price DESC, distance_km ASC";
    } else {
        $sql .= " ORDER BY distance_km ASC";
    }
} else {
    // Fallback SQL query without geolocation math
    $sql = "
        SELECT 
            i.id AS item_id,
            i.name AS item_name,
            i.description AS item_description,
            i.price,
            i.stock_count,
            i.is_available,
            s.id AS store_id,
            s.name AS store_name,
            s.slug AS store_slug,
            s.category AS store_category,
            s.address,
            s.city,
            s.phone,
            s.opening_hours,
            s.is_open,
            s.latitude,
            s.longitude,
            NULL AS distance_km
        FROM inventory i
        JOIN stores s ON i.store_id = s.id
        WHERE {$whereSql}
    ";

    if ($sort === 'price_asc') {
        $sql .= " ORDER BY i.price ASC";
    } elseif ($sort === 'price_desc') {
        $sql .= " ORDER BY i.price DESC";
    } else {
        $sql .= " ORDER BY i.id DESC";
    }
}

$sql .= " LIMIT ?";
$params[] = $limit;

try {
    $stmt = $pdo->prepare($sql);
    
    // Bind values with explicit types where required
    foreach ($params as $index => $param) {
        $paramType = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue($index + 1, $param, $paramType);
    }

    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format output items
    $data = array_map(function($item) {
        $phoneClean = preg_replace('/[^0-9]/', '', $item['phone']);
        $item['price_formatted'] = '₦' . number_format((float)$item['price'], 2);
        $item['whatsapp_link'] = "https://wa.me/{$phoneClean}?text=" . urlencode("Hello, I am inquiring about '{$item['item_name']}' found on Fluxinet.");
        $item['directions_link'] = "https://www.google.com/maps/dir/?api=1&destination={$item['latitude']},{$item['longitude']}";
        $item['distance_km'] = $item['distance_km'] !== null ? (float)$item['distance_km'] : null;
        $item['stock_count'] = (int)$item['stock_count'];
        $item['is_available'] = (bool)$item['is_available'];
        $item['is_open'] = (bool)$item['is_open'];
        return $item;
    }, $items);

    echo json_encode([
        'status'       => 'success',
        'count'        => count($data),
        'has_location' => $hasLocation,
        'params'       => [
            'query'    => $query,
            'lat'      => $userLat,
            'lng'      => $userLng,
            'radius'   => $radius,
            'category' => $category,
            'sort'     => $sort
        ],
        'data'         => $data
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    error_log("API Search Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'An internal database error occurred while querying nearby items.'
    ]);
}