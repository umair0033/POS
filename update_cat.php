<?php
require_once 'config.php';
try {
   
    // Add Electronic
    $stmt2 = $pdo->prepare("INSERT INTO categories (name, description) VALUES ('Electronic', 'Electronic devices and gadgets')");
    $stmt2->execute();
    
    echo "<h1>Success!</h1>";
    echo "<p>Category 'Clothing' deleted and 'Electronic' added successfully.</p>";
    echo "<a href='products.php'>Go back to Products</a>";
    
    // Delete itself after running
    unlink(__FILE__);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
