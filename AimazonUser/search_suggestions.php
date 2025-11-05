<?php
session_start();
require_once '../conn/conn.php';

header('Content-Type: application/json');

$suggestions = [];

if (isset($_GET['query']) && !empty(trim($_GET['query']))) {
    $search_query = '%' . trim($_GET['query']) . '%';

    if (isset($conn) && $conn instanceof PDO) {
        try {
            $stmt = $conn->prepare("SELECT prod_title FROM product_list WHERE prod_title LIKE ? LIMIT 10");
            $stmt->execute([$search_query]);
            $results = $stmt->fetchAll(PDO::FETCH_COLUMN); 

            if ($results) {
                $suggestions = $results;
            }

        } catch (PDOException $e) {
            error_log("Search suggestion error: " . $e->getMessage());
        }
    }
}

echo json_encode($suggestions);

exit;
?>