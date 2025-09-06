<?php
require_once 'config/database.php';

class Products {
    private $conn;
    private $products_table = "products";
    private $images_table = "product_images";
    private $categories_table = "categories";
    private $favorites_table = "favorites";
    private $cart_table = "cart";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Get all categories
    public function getCategories() {
        try {
            $query = "SELECT * FROM " . $this->categories_table . " ORDER BY name ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Create new product
    public function createProduct($data) {
        try {
            $query = "INSERT INTO " . $this->products_table . " 
                     (seller_id, title, description, category_id, price, original_price, condition_type, brand, model, year_of_purchase, negotiable, location, latitude, longitude) 
                     VALUES (:seller_id, :title, :description, :category_id, :price, :original_price, :condition_type, :brand, :model, :year_of_purchase, :negotiable, :location, :latitude, :longitude)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':seller_id', $data['seller_id']);
            $stmt->bindParam(':title', $data['title']);
            $stmt->bindParam(':description', $data['description']);
            $stmt->bindParam(':category_id', $data['category_id']);
            $stmt->bindParam(':price', $data['price']);
            $stmt->bindParam(':original_price', $data['original_price']);
            $stmt->bindParam(':condition_type', $data['condition_type']);
            $stmt->bindParam(':brand', $data['brand']);
            $stmt->bindParam(':model', $data['model']);
            $stmt->bindParam(':year_of_purchase', $data['year_of_purchase']);
            $stmt->bindParam(':negotiable', $data['negotiable']);
            $stmt->bindParam(':location', $data['location']);
            $stmt->bindParam(':latitude', $data['latitude']);
            $stmt->bindParam(':longitude', $data['longitude']);

            if($stmt->execute()) {
                $product_id = $this->conn->lastInsertId();
                return ['success' => true, 'message' => 'Product created successfully', 'product_id' => $product_id];
            } else {
                return ['success' => false, 'message' => 'Product creation failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Add product image
    public function addProductImage($product_id, $image_url, $is_primary = false) {
        try {
            $query = "INSERT INTO " . $this->images_table . " (product_id, image_url, is_primary) VALUES (:product_id, :image_url, :is_primary)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':image_url', $image_url);
            $stmt->bindParam(':is_primary', $is_primary);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Image added successfully'];
            } else {
                return ['success' => false, 'message' => 'Image upload failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Get all products with filters
    public function getProducts($filters = []) {
        try {
            $query = "SELECT p.*, c.name as category_name, u.username as seller_username, u.city as seller_city,
                     (SELECT image_url FROM " . $this->images_table . " WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                     FROM " . $this->products_table . " p
                     LEFT JOIN " . $this->categories_table . " c ON p.category_id = c.id
                     LEFT JOIN users u ON p.seller_id = u.id
                     WHERE p.status = 'active'";
            
            $params = [];
            
            if(isset($filters['category_id']) && !empty($filters['category_id'])) {
                $query .= " AND p.category_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }
            
            if(isset($filters['search']) && !empty($filters['search'])) {
                $query .= " AND (p.title LIKE :search OR p.description LIKE :search OR p.brand LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            if(isset($filters['min_price']) && !empty($filters['min_price'])) {
                $query .= " AND p.price >= :min_price";
                $params[':min_price'] = $filters['min_price'];
            }
            
            if(isset($filters['max_price']) && !empty($filters['max_price'])) {
                $query .= " AND p.price <= :max_price";
                $params[':max_price'] = $filters['max_price'];
            }
            
            if(isset($filters['condition']) && !empty($filters['condition'])) {
                $query .= " AND p.condition_type = :condition";
                $params[':condition'] = $filters['condition'];
            }
            
            if(isset($filters['location']) && !empty($filters['location'])) {
                $query .= " AND p.location LIKE :location";
                $params[':location'] = '%' . $filters['location'] . '%';
            }

            $query .= " ORDER BY p.created_at DESC";
            
            if(isset($filters['limit'])) {
                $query .= " LIMIT :limit";
                $params[':limit'] = (int)$filters['limit'];
            }
            
            $stmt = $this->conn->prepare($query);
            foreach($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Get single product details
    public function getProduct($product_id) {
        try {
            $query = "SELECT p.*, c.name as category_name, u.username as seller_username, u.full_name as seller_name, 
                     u.phone as seller_phone, u.city as seller_city, u.state as seller_state
                     FROM " . $this->products_table . " p
                     LEFT JOIN " . $this->categories_table . " c ON p.category_id = c.id
                     LEFT JOIN users u ON p.seller_id = u.id
                     WHERE p.id = :product_id AND p.status = 'active'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            
            $product = $stmt->fetch();
            
            if($product) {
                // Get product images
                $images_query = "SELECT * FROM " . $this->images_table . " WHERE product_id = :product_id ORDER BY is_primary DESC, id ASC";
                $images_stmt = $this->conn->prepare($images_query);
                $images_stmt->bindParam(':product_id', $product_id);
                $images_stmt->execute();
                $product['images'] = $images_stmt->fetchAll();
                
                // Increment view count
                $this->incrementViewCount($product_id);
            }
            
            return $product;
        } catch(PDOException $e) {
            return ['error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Increment view count
    private function incrementViewCount($product_id) {
        try {
            $query = "UPDATE " . $this->products_table . " SET views_count = views_count + 1 WHERE id = :product_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
        } catch(PDOException $e) {
            // Silent fail for view count
        }
    }

    // Get user's products
    public function getUserProducts($user_id) {
        try {
            $query = "SELECT p.*, c.name as category_name,
                     (SELECT image_url FROM " . $this->images_table . " WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                     FROM " . $this->products_table . " p
                     LEFT JOIN " . $this->categories_table . " c ON p.category_id = c.id
                     WHERE p.seller_id = :user_id
                     ORDER BY p.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Update product
    public function updateProduct($product_id, $user_id, $data) {
        try {
            // Check if user owns the product
            $check_query = "SELECT id FROM " . $this->products_table . " WHERE id = :product_id AND seller_id = :user_id";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':product_id', $product_id);
            $check_stmt->bindParam(':user_id', $user_id);
            $check_stmt->execute();
            
            if($check_stmt->rowCount() == 0) {
                return ['success' => false, 'message' => 'Product not found or access denied'];
            }

            $fields = [];
            $params = [':id' => $product_id];

            foreach($data as $key => $value) {
                if($key !== 'id' && $value !== null) {
                    $fields[] = "$key = :$key";
                    $params[":$key"] = $value;
                }
            }

            if(empty($fields)) {
                return ['success' => false, 'message' => 'No fields to update'];
            }

            $query = "UPDATE " . $this->products_table . " SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            
            if($stmt->execute($params)) {
                return ['success' => true, 'message' => 'Product updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Product update failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Delete product
    public function deleteProduct($product_id, $user_id) {
        try {
            // Check if user owns the product
            $check_query = "SELECT id FROM " . $this->products_table . " WHERE id = :product_id AND seller_id = :user_id";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':product_id', $product_id);
            $check_stmt->bindParam(':user_id', $user_id);
            $check_stmt->execute();
            
            if($check_stmt->rowCount() == 0) {
                return ['success' => false, 'message' => 'Product not found or access denied'];
            }

            $query = "UPDATE " . $this->products_table . " SET status = 'draft' WHERE id = :product_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Product deleted successfully'];
            } else {
                return ['success' => false, 'message' => 'Product deletion failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Add to favorites
    public function addToFavorites($user_id, $product_id) {
        try {
            $query = "INSERT IGNORE INTO " . $this->favorites_table . " (user_id, product_id) VALUES (:user_id, :product_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':product_id', $product_id);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Added to favorites'];
            } else {
                return ['success' => false, 'message' => 'Failed to add to favorites'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Remove from favorites
    public function removeFromFavorites($user_id, $product_id) {
        try {
            $query = "DELETE FROM " . $this->favorites_table . " WHERE user_id = :user_id AND product_id = :product_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':product_id', $product_id);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Removed from favorites'];
            } else {
                return ['success' => false, 'message' => 'Failed to remove from favorites'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Get user favorites
    public function getUserFavorites($user_id) {
        try {
            $query = "SELECT p.*, c.name as category_name, f.created_at as favorited_at,
                     (SELECT image_url FROM " . $this->images_table . " WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                     FROM " . $this->favorites_table . " f
                     JOIN " . $this->products_table . " p ON f.product_id = p.id
                     LEFT JOIN " . $this->categories_table . " c ON p.category_id = c.id
                     WHERE f.user_id = :user_id AND p.status = 'active'
                     ORDER BY f.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Add to cart
    public function addToCart($user_id, $product_id, $quantity = 1) {
        try {
            $query = "INSERT INTO " . $this->cart_table . " (user_id, product_id, quantity) 
                     VALUES (:user_id, :product_id, :quantity) 
                     ON DUPLICATE KEY UPDATE quantity = quantity + :quantity";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':quantity', $quantity);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Added to cart'];
            } else {
                return ['success' => false, 'message' => 'Failed to add to cart'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Get user cart
    public function getUserCart($user_id) {
        try {
            $query = "SELECT c.*, p.title, p.price, p.negotiable, p.seller_id, u.username as seller_username,
                     (SELECT image_url FROM " . $this->images_table . " WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                     FROM " . $this->cart_table . " c
                     JOIN " . $this->products_table . " p ON c.product_id = p.id
                     LEFT JOIN users u ON p.seller_id = u.id
                     WHERE c.user_id = :user_id AND p.status = 'active'
                     ORDER BY c.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Remove from cart
    public function removeFromCart($user_id, $product_id) {
        try {
            $query = "DELETE FROM " . $this->cart_table . " WHERE user_id = :user_id AND product_id = :product_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':product_id', $product_id);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Removed from cart'];
            } else {
                return ['success' => false, 'message' => 'Failed to remove from cart'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Clear cart
    public function clearCart($user_id) {
        try {
            $query = "DELETE FROM " . $this->cart_table . " WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            
            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Cart cleared'];
            } else {
                return ['success' => false, 'message' => 'Failed to clear cart'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>
