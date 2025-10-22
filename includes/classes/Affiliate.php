<?php
/**
 * Affiliate Model
 * Handles affiliate/referral program management
 */

class Affiliate {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create new affiliate
     */
    public function create($userId, $walletAddress) {
        // Validate wallet address
        if (!validateWalletAddress($walletAddress)) {
            throw new Exception("Invalid wallet address");
        }

        // Check if user already has affiliate account
        $existing = $this->db->fetchOne(
            "SELECT id FROM affiliates WHERE user_id = ?",
            [$userId]
        );

        if ($existing) {
            throw new Exception("Affiliate account already exists");
        }

        // Generate unique referral code
        $referralCode = $this->generateUniqueReferralCode();

        // Insert affiliate
        $affiliateId = $this->db->insert(
            "INSERT INTO affiliates (user_id, referral_code, wallet_address, status)
             VALUES (?, ?, ?, 'active')",
            [$userId, $referralCode, $walletAddress]
        );

        // Update user role to affiliate
        $this->db->execute(
            "UPDATE users SET role = 'affiliate' WHERE id = ?",
            [$userId]
        );

        logActivity($userId, 'affiliate_created', 'affiliates', $affiliateId);

        return [
            'id' => $affiliateId,
            'referral_code' => $referralCode,
            'wallet_address' => $walletAddress
        ];
    }

    /**
     * Generate unique referral code
     */
    private function generateUniqueReferralCode() {
        $maxAttempts = 10;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $code = generateReferralCode(8);

            $exists = $this->db->fetchOne(
                "SELECT id FROM affiliates WHERE referral_code = ?",
                [$code]
            );

            if (!$exists) {
                return $code;
            }
        }

        throw new Exception("Failed to generate unique referral code");
    }

    /**
     * Get affiliate by user ID
     */
    public function getByUserId($userId) {
        $affiliate = $this->db->fetchOne(
            "SELECT a.*, u.email, u.name
             FROM affiliates a
             JOIN users u ON a.user_id = u.id
             WHERE a.user_id = ?",
            [$userId]
        );

        if (!$affiliate) {
            return null;
        }

        return $affiliate;
    }

    /**
     * Get affiliate by referral code
     */
    public function getByReferralCode($code) {
        return $this->db->fetchOne(
            "SELECT a.*, u.email, u.name
             FROM affiliates a
             JOIN users u ON a.user_id = u.id
             WHERE a.referral_code = ?",
            [$code]
        );
    }

    /**
     * Get affiliate by ID
     */
    public function getById($id) {
        return $this->db->fetchOne(
            "SELECT a.*, u.email, u.name
             FROM affiliates a
             JOIN users u ON a.user_id = u.id
             WHERE a.id = ?",
            [$id]
        );
    }

    /**
     * Update affiliate wallet address
     */
    public function updateWallet($affiliateId, $walletAddress) {
        if (!validateWalletAddress($walletAddress)) {
            throw new Exception("Invalid wallet address");
        }

        $this->db->execute(
            "UPDATE affiliates SET wallet_address = ? WHERE id = ?",
            [$walletAddress, $affiliateId]
        );

        logActivity(User::getCurrentUserId(), 'affiliate_wallet_updated', 'affiliates', $affiliateId);

        return true;
    }

    /**
     * Get affiliate stats
     */
    public function getStats($affiliateId) {
        $affiliate = $this->getById($affiliateId);
        if (!$affiliate) {
            throw new Exception("Affiliate not found");
        }

        // Get recent orders
        $recentOrders = $this->db->fetchAll(
            "SELECT o.*, a.company_name, u.email
             FROM orders o
             JOIN accounts a ON o.account_id = a.id
             JOIN users u ON a.user_id = u.id
             WHERE o.affiliate_id = ?
             ORDER BY o.created_at DESC
             LIMIT 10",
            [$affiliateId]
        );

        // Get pending payouts
        $pendingPayouts = $this->db->fetchAll(
            "SELECT * FROM payouts
             WHERE affiliate_id = ? AND status = 'pending'
             ORDER BY created_at DESC",
            [$affiliateId]
        );

        // Get monthly stats
        $monthlyStats = $this->db->fetchAll(
            "SELECT
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as count,
                SUM(commission_usd) as total_commission
             FROM orders
             WHERE affiliate_id = ? AND payment_status = 'completed'
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month DESC
             LIMIT 12",
            [$affiliateId]
        );

        return [
            'affiliate' => $affiliate,
            'recent_orders' => $recentOrders,
            'pending_payouts' => $pendingPayouts,
            'monthly_stats' => $monthlyStats
        ];
    }

    /**
     * Get top performing affiliates
     */
    public function getTopPerformers($limit = 10) {
        return $this->db->fetchAll(
            "SELECT a.*, u.name, u.email
             FROM affiliates a
             JOIN users u ON a.user_id = u.id
             WHERE a.status = 'active'
             ORDER BY a.total_earned_usd DESC
             LIMIT ?",
            [$limit]
        );
    }

    /**
     * Check if eligible for performance bonus
     */
    public function checkPerformanceBonus($affiliateId) {
        $affiliate = $this->getById($affiliateId);
        if (!$affiliate) {
            return false;
        }

        $threshold = PERFORMANCE_BONUS_THRESHOLD;

        if ($affiliate['total_paid_signups'] >= $threshold && !$affiliate['performance_bonus_eligible']) {
            // Update eligibility
            $this->db->execute(
                "UPDATE affiliates SET performance_bonus_eligible = TRUE WHERE id = ?",
                [$affiliateId]
            );

            logActivity($affiliate['user_id'], 'performance_bonus_unlocked', 'affiliates', $affiliateId);

            return true;
        }

        return $affiliate['performance_bonus_eligible'];
    }

    /**
     * Update affiliate stats
     */
    public function updateStats($affiliateId) {
        $stats = $this->db->fetchOne(
            "SELECT
                COUNT(DISTINCT rc.id) as total_clicks,
                COUNT(DISTINCT a.id) as total_signups,
                COUNT(DISTINCT CASE WHEN a.status = 'active' THEN a.id END) as total_paid_signups,
                COALESCE(SUM(o.commission_usd), 0) as total_earned_usd
             FROM affiliates af
             LEFT JOIN referral_clicks rc ON af.id = rc.affiliate_id
             LEFT JOIN accounts a ON af.id = a.referred_by_affiliate_id
             LEFT JOIN orders o ON a.id = o.account_id AND o.payment_status = 'completed'
             WHERE af.id = ?
             GROUP BY af.id",
            [$affiliateId]
        );

        if ($stats) {
            $this->db->execute(
                "UPDATE affiliates
                 SET total_clicks = ?,
                     total_signups = ?,
                     total_paid_signups = ?,
                     total_earned_usd = ?
                 WHERE id = ?",
                [
                    $stats['total_clicks'],
                    $stats['total_signups'],
                    $stats['total_paid_signups'],
                    $stats['total_earned_usd'],
                    $affiliateId
                ]
            );

            // Check performance bonus eligibility
            $this->checkPerformanceBonus($affiliateId);
        }

        return true;
    }

    /**
     * Get all affiliates (admin)
     */
    public function getAll($page = 1, $limit = 20, $status = null) {
        $offset = ($page - 1) * $limit;

        $where = $status ? "WHERE a.status = ?" : "";
        $params = $status ? [$status, $limit, $offset] : [$limit, $offset];

        $affiliates = $this->db->fetchAll(
            "SELECT a.*, u.name, u.email
             FROM affiliates a
             JOIN users u ON a.user_id = u.id
             $where
             ORDER BY a.created_at DESC
             LIMIT ? OFFSET ?",
            $params
        );

        $countParams = $status ? [$status] : [];
        $total = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM affiliates a $where",
            $countParams
        )['count'];

        return [
            'affiliates' => $affiliates,
            'total' => $total,
            'page' => $page,
            'pages' => ceil($total / $limit)
        ];
    }
}
