<?php
/**
 * Order Model
 * Handles order creation and payment processing
 */

class Order {
    private $db;

    // Pricing configuration
    private $pricing = [
        'standard' => ['setup' => 297, 'recurring' => 49],
        'premium' => ['setup' => 697, 'recurring' => 97],
        'whitelabel' => ['setup' => 1997, 'recurring' => 247]
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create new order
     */
    public function create($accountId, $orderType, $planType, $affiliateId = null) {
        // Validate order type and plan
        if (!in_array($orderType, ['setup', 'recurring'])) {
            throw new Exception("Invalid order type");
        }

        if (!isset($this->pricing[$planType])) {
            throw new Exception("Invalid plan type");
        }

        // Get amount
        $amount = $this->pricing[$planType][$orderType];

        // Calculate commission
        $commission = $this->calculateCommission($planType, $orderType, $amount, $affiliateId);

        // Create order
        $orderId = $this->db->insert(
            "INSERT INTO orders (account_id, affiliate_id, order_type, plan_type, amount_usd, commission_usd, commission_percentage, payment_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')",
            [
                $accountId,
                $affiliateId,
                $orderType,
                $planType,
                $amount,
                $commission['amount'],
                $commission['percentage']
            ]
        );

        logActivity(User::getCurrentUserId(), 'order_created', 'orders', $orderId, [
            'order_type' => $orderType,
            'plan_type' => $planType,
            'amount' => $amount
        ]);

        return [
            'id' => $orderId,
            'amount' => $amount,
            'commission' => $commission
        ];
    }

    /**
     * Calculate commission for order
     */
    private function calculateCommission($planType, $orderType, $amount, $affiliateId) {
        if (!$affiliateId) {
            return ['amount' => 0, 'percentage' => 0];
        }

        // Get payout rule
        $rule = $this->db->fetchOne(
            "SELECT * FROM payout_rules WHERE plan_type = ? AND order_type = ?",
            [$planType, $orderType]
        );

        if (!$rule) {
            return ['amount' => 0, 'percentage' => 0];
        }

        $percentage = $rule['base_percentage'];

        // Check if affiliate is eligible for performance bonus
        if ($affiliateId) {
            $affiliate = $this->db->fetchOne(
                "SELECT performance_bonus_eligible FROM affiliates WHERE id = ?",
                [$affiliateId]
            );

            if ($affiliate && $affiliate['performance_bonus_eligible']) {
                $percentage += $rule['performance_bonus_percentage'];
            }
        }

        // For recurring orders, check if within limit
        if ($orderType === 'recurring') {
            $recurringCount = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM orders
                 WHERE account_id = (SELECT account_id FROM orders WHERE id = ?)
                 AND order_type = 'recurring'
                 AND payment_status = 'completed'",
                [$affiliateId]
            );

            if ($recurringCount && $recurringCount['count'] >= $rule['recurring_months_limit']) {
                return ['amount' => 0, 'percentage' => 0];
            }
        }

        $commissionAmount = round($amount * ($percentage / 100), 2);

        return [
            'amount' => $commissionAmount,
            'percentage' => $percentage
        ];
    }

    /**
     * Get order by ID
     */
    public function getById($orderId) {
        return $this->db->fetchOne(
            "SELECT o.*, a.company_name, a.plan_type as account_plan,
                    af.referral_code, af.wallet_address
             FROM orders o
             JOIN accounts a ON o.account_id = a.id
             LEFT JOIN affiliates af ON o.affiliate_id = af.id
             WHERE o.id = ?",
            [$orderId]
        );
    }

    /**
     * Create payment via Cryptomus
     */
    public function createPayment($orderId) {
        $order = $this->getById($orderId);
        if (!$order) {
            throw new Exception("Order not found");
        }

        if ($order['payment_status'] !== 'pending') {
            throw new Exception("Order already processed");
        }

        // Initialize Cryptomus
        $cryptomus = new Cryptomus();

        // Create payment
        $payment = $cryptomus->createPayment([
            'amount' => Cryptomus::formatAmount($order['amount_usd']),
            'currency' => 'USD',
            'order_id' => $orderId,
            'callback_url' => APP_URL . '/api/webhooks/cryptomus.php',
            'success_url' => APP_URL . '/invoice?order=' . $orderId . '&status=success',
            'return_url' => APP_URL . '/invoice?order=' . $orderId,
            'metadata' => [
                'order_id' => $orderId,
                'account_id' => $order['account_id'],
                'affiliate_id' => $order['affiliate_id']
            ]
        ]);

        // Update order with payment info
        $this->db->execute(
            "UPDATE orders SET payment_id = ?, payment_url = ?, payment_status = 'processing' WHERE id = ?",
            [$payment['uuid'], $payment['url'], $orderId]
        );

        logActivity(User::getCurrentUserId(), 'payment_created', 'orders', $orderId, [
            'payment_id' => $payment['uuid']
        ]);

        return [
            'payment_id' => $payment['uuid'],
            'payment_url' => $payment['url'],
            'amount' => $order['amount_usd']
        ];
    }

    /**
     * Update order payment status
     */
    public function updatePaymentStatus($orderId, $status, $paymentId = null) {
        $validStatuses = ['pending', 'processing', 'completed', 'failed', 'refunded'];

        if (!in_array($status, $validStatuses)) {
            throw new Exception("Invalid payment status");
        }

        $params = [$status, $orderId];
        $sql = "UPDATE orders SET payment_status = ?";

        if ($paymentId) {
            $sql .= ", payment_id = ?";
            $params = [$status, $paymentId, $orderId];
            array_splice($params, 1, 0, [$paymentId]);
        }

        $sql .= " WHERE id = ?";

        $this->db->execute($sql, $params);

        logActivity(User::getCurrentUserId(), 'payment_status_updated', 'orders', $orderId, [
            'status' => $status
        ]);

        // If payment completed, trigger payout
        if ($status === 'completed') {
            $this->processCompletedOrder($orderId);
        }

        return true;
    }

    /**
     * Process completed order
     */
    private function processCompletedOrder($orderId) {
        $order = $this->getById($orderId);

        if (!$order || !$order['affiliate_id'] || $order['commission_usd'] <= 0) {
            return;
        }

        // Check if payout already exists
        $existingPayout = $this->db->fetchOne(
            "SELECT id FROM payouts WHERE order_id = ?",
            [$orderId]
        );

        if ($existingPayout) {
            return;
        }

        // Create payout
        $payout = new Payout();
        $payout->create($orderId, $order['affiliate_id'], $order['wallet_address'], $order['commission_usd']);

        // Update affiliate stats
        $affiliate = new Affiliate();
        $affiliate->updateStats($order['affiliate_id']);

        // Update account status if setup order
        if ($order['order_type'] === 'setup') {
            $this->db->execute(
                "UPDATE accounts SET status = 'active', subscription_start_date = NOW() WHERE id = ?",
                [$order['account_id']]
            );
        }

        return true;
    }

    /**
     * Get orders for account
     */
    public function getByAccountId($accountId) {
        return $this->db->fetchAll(
            "SELECT * FROM orders WHERE account_id = ? ORDER BY created_at DESC",
            [$accountId]
        );
    }

    /**
     * Get orders for affiliate
     */
    public function getByAffiliateId($affiliateId, $limit = 50) {
        return $this->db->fetchAll(
            "SELECT o.*, a.company_name, u.email
             FROM orders o
             JOIN accounts a ON o.account_id = a.id
             JOIN users u ON a.user_id = u.id
             WHERE o.affiliate_id = ?
             ORDER BY o.created_at DESC
             LIMIT ?",
            [$affiliateId, $limit]
        );
    }

    /**
     * Get all orders (admin)
     */
    public function getAll($page = 1, $limit = 20, $status = null) {
        $offset = ($page - 1) * $limit;

        $where = $status ? "WHERE o.payment_status = ?" : "";
        $params = $status ? [$status, $limit, $offset] : [$limit, $offset];

        $orders = $this->db->fetchAll(
            "SELECT o.*, a.company_name, u.email, af.referral_code
             FROM orders o
             JOIN accounts a ON o.account_id = a.id
             JOIN users u ON a.user_id = u.id
             LEFT JOIN affiliates af ON o.affiliate_id = af.id
             $where
             ORDER BY o.created_at DESC
             LIMIT ? OFFSET ?",
            $params
        );

        $countParams = $status ? [$status] : [];
        $total = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM orders o $where",
            $countParams
        )['count'];

        return [
            'orders' => $orders,
            'total' => $total,
            'page' => $page,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * Get pricing
     */
    public function getPricing() {
        return $this->pricing;
    }
}
