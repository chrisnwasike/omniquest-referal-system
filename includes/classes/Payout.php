<?php
/**
 * Payout Model
 * Handles OMNI-1 token minting and payouts to affiliates
 */

class Payout {
    private $db;
    private $blockchain;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->blockchain = new Blockchain();
    }

    /**
     * Create new payout
     */
    public function create($orderId, $affiliateId, $walletAddress, $amountUsd) {
        // Validate inputs
        if (!validateWalletAddress($walletAddress)) {
            throw new Exception("Invalid wallet address");
        }

        if ($amountUsd < MIN_PAYOUT_USD) {
            throw new Exception("Amount below minimum payout threshold");
        }

        // Get current OMNI/USD rate
        $omniRate = $this->getOmniUsdRate();

        // Calculate OMNI amount
        $amountOmni = round($amountUsd / $omniRate, 6);

        // Create payout record
        $payoutId = $this->db->insert(
            "INSERT INTO payouts (order_id, affiliate_id, wallet_address, amount_usd, omni_usd_rate, amount_omni, status)
             VALUES (?, ?, ?, ?, ?, ?, 'pending')",
            [$orderId, $affiliateId, $walletAddress, $amountUsd, $omniRate, $amountOmni]
        );

        logActivity(User::getCurrentUserId(), 'payout_created', 'payouts', $payoutId, [
            'amount_usd' => $amountUsd,
            'amount_omni' => $amountOmni,
            'wallet' => $walletAddress
        ]);

        return [
            'id' => $payoutId,
            'amount_usd' => $amountUsd,
            'amount_omni' => $amountOmni,
            'wallet_address' => $walletAddress
        ];
    }

    /**
     * Process payout (mint tokens)
     */
    public function process($payoutId) {
        $payout = $this->getById($payoutId);

        if (!$payout) {
            throw new Exception("Payout not found");
        }

        if ($payout['status'] !== 'pending') {
            throw new Exception("Payout already processed or processing");
        }

        // Update status to processing
        $this->updateStatus($payoutId, 'processing');

        try {
            // Generate nonce
            $nonce = $this->blockchain->generateNonce();

            // Generate EIP-712 signature for minting
            $signatureData = $this->blockchain->signMintRequest(
                $payout['wallet_address'],
                $payout['amount_omni'],
                $nonce
            );

            // Store signature data
            $this->db->execute(
                "UPDATE payouts SET signature = ? WHERE id = ?",
                [json_encode($signatureData), $payoutId]
            );

            logActivity(null, 'payout_signature_generated', 'payouts', $payoutId);

            return [
                'payout_id' => $payoutId,
                'signature_data' => $signatureData,
                'status' => 'processing'
            ];

        } catch (Exception $e) {
            // Update status to failed
            $this->updateStatus($payoutId, 'failed', $e->getMessage());

            logActivity(null, 'payout_failed', 'payouts', $payoutId, [
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Complete payout with transaction hash
     */
    public function complete($payoutId, $txHash) {
        $payout = $this->getById($payoutId);

        if (!$payout) {
            throw new Exception("Payout not found");
        }

        // Verify transaction
        $txReceipt = $this->blockchain->verifyTransaction($txHash);

        if (!$txReceipt || !$txReceipt['success']) {
            throw new Exception("Transaction verification failed");
        }

        // Update payout
        $this->db->execute(
            "UPDATE payouts SET status = 'completed', tx_hash = ?, processed_at = NOW() WHERE id = ?",
            [$txHash, $payoutId]
        );

        // Update order payout status
        $this->db->execute(
            "UPDATE orders SET payout_status = 'completed' WHERE id = ?",
            [$payout['order_id']]
        );

        // Update affiliate total earned
        $this->db->execute(
            "UPDATE affiliates SET total_earned_omni = total_earned_omni + ? WHERE id = ?",
            [$payout['amount_omni'], $payout['affiliate_id']]
        );

        logActivity(null, 'payout_completed', 'payouts', $payoutId, [
            'tx_hash' => $txHash,
            'amount_omni' => $payout['amount_omni']
        ]);

        return true;
    }

    /**
     * Update payout status
     */
    public function updateStatus($payoutId, $status, $errorMessage = null) {
        $validStatuses = ['pending', 'processing', 'completed', 'failed'];

        if (!in_array($status, $validStatuses)) {
            throw new Exception("Invalid payout status");
        }

        $sql = "UPDATE payouts SET status = ?";
        $params = [$status];

        if ($errorMessage) {
            $sql .= ", error_message = ?";
            $params[] = $errorMessage;
        }

        if ($status === 'completed') {
            $sql .= ", processed_at = NOW()";
        }

        $sql .= " WHERE id = ?";
        $params[] = $payoutId;

        $this->db->execute($sql, $params);

        return true;
    }

    /**
     * Get payout by ID
     */
    public function getById($payoutId) {
        return $this->db->fetchOne(
            "SELECT p.*, a.referral_code, u.name, u.email
             FROM payouts p
             JOIN affiliates a ON p.affiliate_id = a.id
             JOIN users u ON a.user_id = u.id
             WHERE p.id = ?",
            [$payoutId]
        );
    }

    /**
     * Get pending payouts
     */
    public function getPending($limit = 100) {
        return $this->db->fetchAll(
            "SELECT p.*, a.referral_code, u.name, u.email
             FROM payouts p
             JOIN affiliates a ON p.affiliate_id = a.id
             JOIN users u ON a.user_id = u.id
             WHERE p.status = 'pending'
             ORDER BY p.created_at ASC
             LIMIT ?",
            [$limit]
        );
    }

    /**
     * Get payouts by affiliate
     */
    public function getByAffiliateId($affiliateId, $limit = 50) {
        return $this->db->fetchAll(
            "SELECT p.*, o.order_type, o.plan_type
             FROM payouts p
             JOIN orders o ON p.order_id = o.id
             WHERE p.affiliate_id = ?
             ORDER BY p.created_at DESC
             LIMIT ?",
            [$affiliateId, $limit]
        );
    }

    /**
     * Get all payouts (admin)
     */
    public function getAll($page = 1, $limit = 20, $status = null) {
        $offset = ($page - 1) * $limit;

        $where = $status ? "WHERE p.status = ?" : "";
        $params = $status ? [$status, $limit, $offset] : [$limit, $offset];

        $payouts = $this->db->fetchAll(
            "SELECT p.*, a.referral_code, u.name, u.email
             FROM payouts p
             JOIN affiliates a ON p.affiliate_id = a.id
             JOIN users u ON a.user_id = u.id
             $where
             ORDER BY p.created_at DESC
             LIMIT ? OFFSET ?",
            $params
        );

        $countParams = $status ? [$status] : [];
        $total = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM payouts p $where",
            $countParams
        )['count'];

        return [
            'payouts' => $payouts,
            'total' => $total,
            'page' => $page,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * Get OMNI/USD exchange rate
     */
    private function getOmniUsdRate() {
        $rate = $this->db->fetchOne(
            "SELECT setting_value FROM system_settings WHERE setting_key = 'omni_usd_rate'"
        );

        return $rate ? (float)$rate['setting_value'] : 1.00;
    }

    /**
     * Update OMNI/USD rate (admin)
     */
    public function updateOmniRate($rate) {
        if ($rate <= 0) {
            throw new Exception("Invalid exchange rate");
        }

        $this->db->execute(
            "UPDATE system_settings SET setting_value = ? WHERE setting_key = 'omni_usd_rate'",
            [$rate]
        );

        logActivity(User::getCurrentUserId(), 'omni_rate_updated', 'system_settings', null, [
            'new_rate' => $rate
        ]);

        return true;
    }

    /**
     * Get payout statistics
     */
    public function getStatistics() {
        $stats = $this->db->fetchOne(
            "SELECT
                COUNT(*) as total_payouts,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing_count,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count,
                COALESCE(SUM(amount_usd), 0) as total_amount_usd,
                COALESCE(SUM(amount_omni), 0) as total_amount_omni,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN amount_usd END), 0) as paid_amount_usd,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN amount_omni END), 0) as paid_amount_omni
             FROM payouts"
        );

        return $stats;
    }
}
