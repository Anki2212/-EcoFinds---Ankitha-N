<?php
header('Content-Type: application/json');
session_start();
require_once '../includes/auth.php';
require_once '../includes/products.php';

$auth = new Auth();
$products = new Products();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Check if user is logged in for protected actions
$protected_actions = ['create', 'update', 'delete', 'add_image'];
if(in_array($action, $protected_actions) && !$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

switch($method) {
    case 'GET':
        if(isset($_GET['id'])) {
            // Get single product
            $product = $products->getProduct($_GET['id']);
            if($product && !isset($product['error'])) {
                echo json_encode(['success' => true, 'product' => $product]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
            }
        } else {
            // Get products list
            $filters = [
                'search' => $_GET['search'] ?? '',
                'category_id' => $_GET['category_id'] ?? '',
                'min_price' => $_GET['min_price'] ?? '',
                'max_price' => $_GET['max_price'] ?? '',
                'condition' => $_GET['condition'] ?? '',
                'location' => $_GET['location'] ?? '',
                'limit' => $_GET['limit'] ?? 20
            ];
            
            $products_list = $products->getProducts($filters);
            if(is_array($products_list) && !isset($products_list['error'])) {
                echo json_encode(['success' => true, 'products' => $products_list]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to fetch products']);
            }
        }
        break;
        
    case 'POST':
        switch($action) {
            case 'create':
                $data = [
                    'seller_id' => $_SESSION['user_id'],
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'category_id' => $_POST['category_id'] ?? '',
                    'price' => $_POST['price'] ?? 0,
                    'original_price' => $_POST['original_price'] ?? null,
                    'condition_type' => $_POST['condition_type'] ?? 'good',
                    'brand' => $_POST['brand'] ?? '',
                    'model' => $_POST['model'] ?? '',
                    'year_of_purchase' => $_POST['year_of_purchase'] ?? null,
                    'negotiable' => isset($_POST['negotiable']) ? 1 : 0,
                    'location' => $_POST['location'] ?? '',
                    'latitude' => $_POST['latitude'] ?? null,
                    'longitude' => $_POST['longitude'] ?? null
                ];
                
                $result = $products->createProduct($data);
                echo json_encode($result);
                break;
                
            case 'add_image':
                $product_id = $_POST['product_id'] ?? '';
                $image_url = $_POST['image_url'] ?? '';
                $is_primary = isset($_POST['is_primary']) ? 1 : 0;
                
                $result = $products->addProductImage($product_id, $image_url, $is_primary);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        break;
        
    case 'PUT':
        parse_str(file_get_contents("php://input"), $put_data);
        $product_id = $_GET['id'] ?? '';
        
        $data = [];
        $allowed_fields = ['title', 'description', 'category_id', 'price', 'original_price', 'condition_type', 'brand', 'model', 'year_of_purchase', 'negotiable', 'location', 'latitude', 'longitude'];
        
        foreach($allowed_fields as $field) {
            if(isset($put_data[$field])) {
                $data[$field] = $put_data[$field];
            }
        }
        
        $result = $products->updateProduct($product_id, $_SESSION['user_id'], $data);
        echo json_encode($result);
        break;
        
    case 'DELETE':
        $product_id = $_GET['id'] ?? '';
        $result = $products->deleteProduct($product_id, $_SESSION['user_id']);
        echo json_encode($result);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
