<?php
require_once '../controllers/clientSideController.php';

if (!ClientSideModel::isStudentLoggedIn()) {
    header('Location: studentLogin.php');
    exit;
}

$studentId = $_SESSION['student_id'];
$cartItems = ClientSideModel::getCartItems($studentId);

// If cart is empty, kick them back to home
if (empty($cartItems)) {
    header('Location: home.php');
    exit;
}

// Get Student Data for the read-only constants
$db = Database::pdo();
$stmt = $db->prepare("SELECT student_no, full_name, email FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

// Calculate Total
$total = 0;
foreach ($cartItems as $item) {
    $total += ($item['price'] * $item['quantity']);
}

// ==========================================
// DYNAMIC GCASH QR GENERATOR (CRC16 Logic)
// ==========================================
// REPLACE THIS with your actual static Merchant GCash Payload String!
$merchantBasePayload = "00020101021127830012com.p2pqrpay0111GXCHPHM2XXX02089996440303152170200000006560417DWQM4TK3JDO8GSWOA5204601653036085802PH5905Hello6014Barangay 23 (P610412346304D4F2"; 

function crc16_ccitt($str) {
    $crc = 0xFFFF;
    for ($i = 0; $i < strlen($str); $i++) {
        $crc ^= ord($str[$i]) << 8;
        for ($j = 0; $j < 8; $j++) { 
            $crc = ($crc & 0x8000) ? ($crc << 1) ^ 0x1021 : ($crc << 1); 
        }
    }
    return strtoupper(str_pad(dechex($crc & 0xFFFF), 4, '0', STR_PAD_LEFT));
}

$amountStr = number_format($total, 2, '.', '');
$amountTag = '54' . str_pad(strlen($amountStr), 2, '0', STR_PAD_LEFT) . $amountStr;

$payload = str_replace('010211', '010212', $merchantBasePayload);   
$payload = preg_replace('/63[0-9A-Fa-f]{4}$/', '', $payload);
$payload .= $amountTag . '6304';
$crc = crc16_ccitt($payload);
$payload .= $crc;

$dynamicQrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&data=" . urlencode($payload);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - CHMSTORE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/orderProcess.css">
</head>
<body>

    <div class="checkout-wrapper">
        <a href="home.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Store</a>
        <h1 class="checkout-title">Secure Checkout</h1>

        <form action="../controllers/clientSideController.php" method="POST" enctype="multipart/form-data" class="checkout-grid" id="checkoutForm">
            <input type="hidden" name="action" value="process_checkout">
            
            <!-- Left Column: Details & Payment -->
            <div class="checkout-col">
                
                <!-- Account Details (Read-only Constants) -->
                <div class="checkout-card">
                    <h3><i class="fas fa-user-circle"></i> Account Details</h3>
                    <div class="input-group">
                        <label>Student Name</label>
                        <input type="text" value="<?= htmlspecialchars($student['full_name']) ?>" readonly>
                    </div>
                    <div class="input-row">
                        <div class="input-group">
                            <label>Student ID</label>
                            <input type="text" value="<?= htmlspecialchars($student['student_no']) ?>" readonly>
                        </div>
                        <div class="input-group">
                            <label>Email Address</label>
                            <input type="text" value="<?= htmlspecialchars($student['email']) ?>" readonly>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="checkout-card">
                    <h3><i class="fas fa-wallet"></i> Payment Method</h3>
                    
                    <label class="payment-option active" id="optCash">
                        <input type="radio" name="payment_method" value="Cash at BOA" checked>
                        <div class="pay-icon"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="pay-info">
                            <h4>Cash at BOA</h4>
                            <p>Pay exactly upon item pickup.</p>
                        </div>
                    </label>

                    <label class="payment-option" id="optGcash">
                        <input type="radio" name="payment_method" value="Online Payment">
                        <div class="pay-icon" style="color: #005ce6;"><i class="fas fa-qrcode"></i></div>
                        <div class="pay-info">
                            <h4>GCash QR Payment</h4>
                            <p>Scan and upload proof of payment.</p>
                        </div>
                    </label>

                    <!-- Hidden GCash Window -->
                    <div class="gcash-window" id="gcashWindow">
                        <div class="qr-container">
                            <img src="<?= $dynamicQrUrl ?>" alt="GCash QR Code">
                            <p>Scan to pay exactly: <strong>₱<?= $amountStr ?></strong></p>
                        </div>
                        <div class="upload-container">
                            <label for="proof_image">Upload Proof of Payment (Required)</label>
                            <input type="file" name="proof_image" id="proof_image" accept="image/*">
                            <small>Please upload a clear screenshot of your GCash receipt.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="checkout-col">
                <div class="checkout-card summary-card">
                    <h3>Order Summary</h3>
                    <div class="summary-items">
                        <?php foreach($cartItems as $item): ?>
                            <div class="s-item">
                                <div class="s-img" style="background-image: url('<?= htmlspecialchars(ClientSideController::resolveImage($item['image'])) ?>');"></div>
                                <div class="s-details">
                                    <h4><?= htmlspecialchars($item['name']) ?></h4>
                                    <p>Qty: <?= $item['quantity'] ?></p>
                                </div>
                                <div class="s-price">₱<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="summary-totals">
                        <div class="total-row"><span>Subtotal</span><span>₱<?= number_format($total, 2) ?></span></div>
                        <div class="total-row"><span>Fees</span><span>₱0.00</span></div>
                        <div class="total-row grand-total"><span>Total</span><span>₱<?= number_format($total, 2) ?></span></div>
                    </div>
                    
                    <button type="submit" class="btn-place-order" id="submitBtn">Place Order</button>
                </div>
            </div>
        </form>
    </div>

    <script src="js/orderProcess.js"></script>
</body>
</html>