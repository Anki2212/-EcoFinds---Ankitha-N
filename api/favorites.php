<?php
header('Content-Type: application/json');
session_start();
require_once '../includes/auth.php';
require_once '../includes/products.php';

$auth = new Auth();
$products = new Products();

if(!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch($method) {
    case 'GET':
        // Get user's favorites
        $favorites = $products->getUserFavorites($_SESSION['user_id']);
        if(is_array($favorites) && !isset($favorites['error'])) {
            echo json_encode(['success' => true, 'favorites' => $favorites]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to fetch favorites']);
        }
        break;
        
    case 'POST':
        switch($action) {
            case 'add':
                $product_id = $_POST['product_id'] ?? '';
                
                if(empty($product_id)) {
                    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                    break;
                }
                
                $result = $products->addToFavorites($_SESSION['user_id'], $product_id);
                echo json_encode($result);
                break;
                
            case 'remove':
                $product_id = $_POST['product_id'] ?? '';
                
                if(empty($product_id)) {
                    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                    break;
                }
                
                $result = $products->removeFromFavorites($_SESSION['user_id'], $product_id);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
