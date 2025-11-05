<?php
session_start();
include '../conn/conn.php'; // adjust path if needed

$category = isset($_GET['category']) ? htmlspecialchars($_GET['category']) : null;
$search_query = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : null; 
$title = 'Aimazon - ' . ucfirst($category ?? 'Home');

// --- Handle Add to Cart / Buy Now ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_to_cart']) || isset($_POST['buy_now']))) {
    $product_id = intval($_POST['product_id']);
    
    $redirect_category = htmlspecialchars($_POST['current_category'] ?? $category ?? 'All');
    

    $redirect_search = htmlspecialchars_decode($_POST['current_search_query'] ?? $search_query ?? ''); 

    // Fetch product info from DB
    $stmt = $conn->prepare("SELECT * FROM product_list WHERE prod_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $_SESSION['message'] = '❌ Invalid product.';

        $fallback_redirect_url = 'index1.php';
        if ($redirect_search) {

            $fallback_redirect_url .= '?search=' . urlencode($redirect_search);
        } elseif ($redirect_category && $redirect_category !== 'All') {
            $fallback_redirect_url .= '?category=' . urlencode($redirect_category);
        }
        header('Location: ' . $fallback_redirect_url);
        exit;
    }

    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        $_SESSION['message'] = "⚠️ Please log in to add items to your cart.";
        header('Location: login.php');
        exit;
    }

    // Check if product is already in cart
    $check = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $check->execute([$user_id, $product_id]);

    if ($check->rowCount() > 0) {
        // update quantity
        $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?")
            ->execute([$user_id, $product_id]);
    } else {
        // add new cart record
        $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $insert->execute([$user_id, $product_id, 1, $product['prod_price']]);
    }

    $redirect_url = 'index1.php';
    if ($redirect_search) {
        $redirect_url .= '?search=' . urlencode($redirect_search);
    } elseif ($redirect_category && $redirect_category !== 'All') {
        $redirect_url .= '?category=' . urlencode($redirect_category);
    }

    if (isset($_POST['buy_now'])) {
        $_SESSION['message'] = "🛒 Product added — proceeding to checkout!";
        header('Location: cart.php');
        exit;
    } else {
        $_SESSION['message'] = "✅ Product added to cart!";
        header('Location: ' . $redirect_url);
        exit;
    }
}

$sql = "SELECT * FROM product_list WHERE 1=1";
$params = [];

if ($category) {
    $sql .= " AND prod_category = ?";
    $params[] = $category;
}

if ($search_query) {
    $search_for_db = htmlspecialchars_decode($search_query);
    $search_term = '%' . $search_for_db . '%';
    
    $sql .= " AND (prod_title LIKE ? OR prod_desc LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    
    if (empty($category)) {
        $category = null;
    }
}

$sql .= " ORDER BY prod_title ASC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {

    $products = [];

$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $count_stmt = $conn->prepare("SELECT SUM(quantity) AS total FROM cart WHERE user_id = ?");
    $count_stmt->execute([$uid]);
    $cart_count = $count_stmt->fetchColumn() ?? 0;
}
?>

<?php include 'header.php'; ?>

<?php if (isset($_SESSION['message'])): ?>
    <div class="popup-center"><?php echo htmlspecialchars($_SESSION['message']); ?></div>
    <?php unset($_SESSION['message']); ?>
<?php endif; ?>

<main>

    <head>
        <link rel="stylesheet" href="aimazon.css">
    </head>

    <section class="page-content">
        <div class="container">
            <div class="section-header">
                <?php if ($search_query): ?>
                    <?php 
                        $display_query = htmlspecialchars_decode($search_query); 
                    ?>
                    <h2>Search Results for "<?php echo htmlspecialchars($display_query); ?>"</h2>
                    <p><?php echo count($products); ?> product(s) found.</p>
                <?php else: ?>
                    <h2><?php echo ucfirst(htmlspecialchars($category ?? 'All Products')); ?></h2>
                    <p>Discover high-quality products available in Aimazon.</p>
                <?php endif; ?>
            </div>
            
            <div class="product-flex">
                <div class="gun-grid">
                    <?php if (empty($products)): ?>
                        <p>No products found.</p>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <div class="card"
                                onclick="showDescription('<?php echo htmlspecialchars($product['prod_id']); ?>', event)">
                                <div class="card-image">
                                    <img src="<?php echo htmlspecialchars($product['image_path']); ?>"
                                        alt="<?php echo htmlspecialchars($product['prod_title']); ?>">
                                </div>
                                <div class="card-content">
                                    <h1><?php echo htmlspecialchars($product['prod_title']); ?></h1>
                                    <p class="price"><strong>₱<?php echo number_format($product['prod_price'], 2); ?></strong>
                                    </p><br>
                                    <div class="cart-actions">
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="product_id"
                                                value="<?php echo htmlspecialchars($product['prod_id']); ?>">
                                            <input type="hidden" name="current_category"
                                                value="<?php echo htmlspecialchars($category ?? ''); ?>">
                                            <input type="hidden" name="current_search_query"
                                                value="<?php echo htmlspecialchars($search_query ?? ''); ?>">

                                            <button type="submit" name="add_to_cart" class="btn btn-primary">Add to
                                                Cart</button>

                                            <button type="submit" name="buy_now" class="btn btn-secondary">Buy Now</button>
                                            
                                            <a href="report_form.php" type="submit" name="add_to_cart" class="btn btn-primary">
                                                Report</a>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($product['prod_desc'])): ?>
                                <div id="desc-<?php echo htmlspecialchars($product['prod_id']); ?>" class="description-box">
                                    <h2><?php echo htmlspecialchars($product['prod_title']); ?></h2>
                                    <p><?php echo htmlspecialchars($product['prod_desc']); ?></p>
                                    <button onclick="closeDescription()">Close</button>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <style>
        .description-box {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.9);
            background: #808080;
            color: white;
            padding: 25px;
            border-radius: 15px;
            width: 400px;
            max-width: 90%;
            z-index: 1000;
            box-shadow: 0 0 20px;
            opacity: 0;
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        .description-box[style*="display: block"] {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
        }

        .description-box h2 {
            text-align: center;
            color: #244F4F;
            margin-bottom: 1px;
        }

        .description-box p {
            color: #FAF0E6;
            line-height: 1.5;
        }

        body.modal-open::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 999;
        }

        .description-box button {
            background-color: transparent;
            border: 2px solid #244F4F;
            color: #244F4F;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .description-box button:hover {
            background-color: #2a4055;
            color: white;
            transform: scale(1.05);
        }

        .popup-center {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #F5FFFA;
            color: #0b0b0b;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 20px;
            font-weight: 300;
            text-align: center;
            z-index: 99999;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            opacity: 0;
            animation: fadeInOutCenter 2.8s ease forwards;
        }

        @keyframes fadeInOutCenter {
            0% {
                opacity: 0;
                transform: translate(-50%, -60%);
            }

            10%,
            80% {
                opacity: 1;
                transform: translate(-50%, -50%);
            }

            100% {
                opacity: 0;
                transform: translate(-50%, -40%);
            }
        }
    </style>

    <script>
        function showDescription(id, event) {
            if (event.target.tagName === 'BUTTON' || event.target.closest('form')) return;
            document.querySelectorAll('.description-box').forEach(b => b.style.display = 'none');
            const box = document.getElementById('desc-' + id);
            if (box) box.style.display = 'block';
        }
        function closeDescription() {
            document.querySelectorAll('.description-box').forEach(b => b.style.display = 'none');
        }
    </script>
</main>

<?php include 'footer.php'; ?>