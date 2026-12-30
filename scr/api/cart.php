<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
$method = api_require_method(['GET', 'POST']);
if ($method === 'GET') {
    $input = [];
} else {
    $input = api_request_data();
}

if (!is_logged_in()) {
    api_json_response([
        'success' => false,
        'login_required' => true,
        'message' => 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng!'
    ], 401);
}

sync_cart_from_database();
$cart = &$_SESSION['cart'];
if (!is_array($cart)) {
    $cart = [];
}

if ($method === 'GET') {
    $items = [];
    foreach ($cart as $item) {
        $quantity = (int)($item['quantity'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        $items[] = [
            'product_id' => (int)($item['id'] ?? 0),
            'name' => (string)($item['name'] ?? ''),
            'sku' => (string)($item['sku'] ?? ''),
            'price' => $price,
            'quantity' => $quantity,
            'line_total' => $price * $quantity,
            'image_url' => product_image_url((int)($item['id'] ?? 0)),
        ];
    }
    api_json_response([
        'success' => true,
        'data' => [
            'items' => $items,
            'count' => cart_count(),
            'total' => cart_total(),
        ],
    ]);
}

$action = $input['action'] ?? '';
if (!is_string($action)) {
    api_json_response(['success'=>false,'message'=>'action không hợp lệ.'], 400);
}
if ($action === 'add') {
    $id = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($input['quantity'] ?? 1, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1 || $quantity === false || $quantity < 1) {
        api_json_response(['success'=>false,'message'=>'product_id và quantity phải là số nguyên dương.'], 400);
    }
    $stmt = db()->prepare('SELECT p.id,p.name,p.slug,p.sku,COALESCE(p.sale_price,p.price) AS price,p.stock,(SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) AS image_url FROM products p WHERE p.id=? AND p.status=\'active\' AND ' . seller_public_product_condition('p'));
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { api_json_response(['success'=>false,'message'=>'Sản phẩm không tồn tại'], 404); }
    $current = (int)($cart[$id]['quantity'] ?? 0);
    $stock = (int)$product['stock'];
    $newQuantity = min($stock, $current + min($quantity, $stock));
    if ($newQuantity < 1) { api_json_response(['success'=>false,'message'=>'Sản phẩm đã hết hàng'], 409); }
    $cart[$id] = ['id'=>$product['id'],'name'=>$product['name'],'slug'=>$product['slug'],'sku'=>$product['sku'],'price'=>(float)$product['price'],'image_url'=>$product['image_url'],'quantity'=>$newQuantity];
    persist_cart_to_database();
    api_json_response(['success'=>true,'message'=>'Đã thêm vào giỏ hàng','count'=>cart_count(),'total'=>cart_total()]);
}
if ($action === 'set') {
    $id=filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity=filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1 || $quantity === false || $quantity === null) {
        api_json_response(['success'=>false,'message'=>'product_id và quantity phải là số nguyên hợp lệ.'], 400);
    }
    if ($quantity <= 0) unset($cart[$id]);
    elseif (isset($cart[$id])) {
        $stmt = db()->prepare('SELECT p.id,COALESCE(p.sale_price,p.price) AS price,p.stock FROM products p WHERE p.id=? AND p.status=\'active\' AND ' . seller_public_product_condition('p'));
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) {
            unset($cart[$id]);
        } else {
            $stock = (int)$product['stock'];
            if ($stock < 1) {
                unset($cart[$id]);
                persist_cart_to_database();
                api_json_response(['success'=>false,'message'=>'Sản phẩm đã hết hàng'], 409);
            }
            $cart[$id]['price'] = (float)$product['price'];
            $cart[$id]['quantity'] = min($quantity, $stock);
        }
    }
    persist_cart_to_database();
    api_json_response(['success'=>true,'count'=>cart_count(),'total'=>cart_total()]);
}
if ($action === 'remove') {
    $id=filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        api_json_response(['success'=>false,'message'=>'product_id phải là số nguyên dương.'], 400);
    }
    unset($cart[$id]);
    persist_cart_to_database();
    api_json_response(['success'=>true,'count'=>cart_count(),'total'=>cart_total()]);
}
if ($action === 'clear') {
    $cart=[];
    persist_cart_to_database();
    api_json_response(['success'=>true,'count'=>0,'total'=>0]);
}
api_json_response(['success'=>false,'message'=>'action nhận add, set, remove hoặc clear.'], 400);
