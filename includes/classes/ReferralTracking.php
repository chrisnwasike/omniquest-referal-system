<?php
/**
 * Referral Tracking Model
 * Handles referral link clicks and session tracking
 */

class ReferralTracking {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Track referral click
     */
    public function trackClick($referralCode, $landingPage = null) {
        // Get affiliate by referral code
        $affiliate = $this->db->fetchOne(
            "SELECT id FROM affiliates WHERE referral_code = ? AND status = 'active'",
            [$referralCode]
        );

        if (!$affiliate) {
            throw new Exception("Invalid referral code");
        }

        $affiliateId = $affiliate['id'];

        // Parse user agent
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $deviceType = $this->detectDeviceType($userAgent);
        $browser = $this->detectBrowser($userAgent);

        // Track click
        $clickId = $this->db->insert(
            "INSERT INTO referral_clicks (affiliate_id, referral_code, ip_address, user_agent, referer, landing_page, device_type, browser)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $affiliateId,
                $referralCode,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $userAgent,
                $_SERVER['HTTP_REFERER'] ?? null,
                $landingPage,
                $deviceType,
                $browser
            ]
        );

        // Update affiliate click count
        $this->db->execute(
            "UPDATE affiliates SET total_clicks = total_clicks + 1 WHERE id = ?",
            [$affiliateId]
        );

        // Create or update session
        $sessionToken = $this->createSession($affiliateId, $referralCode);

        return [
            'click_id' => $clickId,
            'session_token' => $sessionToken,
            'affiliate_id' => $affiliateId
        ];
    }

    /**
     * Create referral session
     */
    private function createSession($affiliateId, $referralCode) {
        // Check if session already exists for this IP and affiliate
        $existingSession = $this->db->fetchOne(
            "SELECT session_token, expires_at FROM referral_sessions
             WHERE affiliate_id = ? AND ip_address = ? AND expires_at > NOW() AND converted = FALSE
             ORDER BY created_at DESC
             LIMIT 1",
            [$affiliateId, $_SERVER['REMOTE_ADDR'] ?? '']
        );

        if ($existingSession) {
            // Extend existing session
            $this->db->execute(
                "UPDATE referral_sessions SET expires_at = DATE_ADD(NOW(), INTERVAL ? DAY) WHERE session_token = ?",
                [REFERRAL_COOKIE_DAYS, $existingSession['session_token']]
            );

            return $existingSession['session_token'];
        }

        // Create new session
        $sessionToken = generateToken(32);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . REFERRAL_COOKIE_DAYS . ' days'));

        $this->db->insert(
            "INSERT INTO referral_sessions (session_token, affiliate_id, referral_code, ip_address, expires_at)
             VALUES (?, ?, ?, ?, ?)",
            [$sessionToken, $affiliateId, $referralCode, $_SERVER['REMOTE_ADDR'] ?? '', $expiresAt]
        );

        return $sessionToken;
    }

    /**
     * Get active referral session
     */
    public function getActiveSession($sessionToken = null) {
        // Try to get from parameter first, then cookie
        if (!$sessionToken && isset($_COOKIE['omni_ref'])) {
            $sessionToken = $_COOKIE['omni_ref'];
        }

        if (!$sessionToken) {
            return null;
        }

        $session = $this->db->fetchOne(
            "SELECT rs.*, a.referral_code
             FROM referral_sessions rs
             JOIN affiliates a ON rs.affiliate_id = a.id
             WHERE rs.session_token = ? AND rs.expires_at > NOW() AND rs.converted = FALSE",
            [$sessionToken]
        );

        return $session;
    }

    /**
     * Attribute conversion to affiliate
     */
    public function attributeConversion($userId, $accountId) {
        // Get active session
        $session = $this->getActiveSession();

        if (!$session) {
            return null;
        }

        // Check for self-referral
        $affiliateUserId = $this->db->fetchOne(
            "SELECT user_id FROM affiliates WHERE id = ?",
            [$session['affiliate_id']]
        )['user_id'];

        if ($affiliateUserId == $userId) {
            // Self-referral, don't attribute
            return null;
        }

        // Update account with referral
        $this->db->execute(
            "UPDATE accounts SET referred_by_affiliate_id = ? WHERE id = ?",
            [$session['affiliate_id'], $accountId]
        );

        // Mark session as converted
        $this->db->execute(
            "UPDATE referral_sessions SET converted = TRUE, user_id = ? WHERE session_token = ?",
            [$userId, $session['session_token']]
        );

        // Mark click as converted
        $this->db->execute(
            "UPDATE referral_clicks
             SET converted = TRUE, conversion_date = NOW()
             WHERE affiliate_id = ? AND ip_address = ? AND converted = FALSE
             ORDER BY created_at DESC
             LIMIT 1",
            [$session['affiliate_id'], $_SERVER['REMOTE_ADDR'] ?? '']
        );

        // Update affiliate signup count
        $this->db->execute(
            "UPDATE affiliates SET total_signups = total_signups + 1 WHERE id = ?",
            [$session['affiliate_id']]
        );

        logActivity($userId, 'conversion_attributed', 'affiliates', $session['affiliate_id'], [
            'account_id' => $accountId,
            'referral_code' => $session['referral_code']
        ]);

        return [
            'affiliate_id' => $session['affiliate_id'],
            'referral_code' => $session['referral_code']
        ];
    }

    /**
     * Set referral cookie
     */
    public function setReferralCookie($sessionToken) {
        $expires = time() + (REFERRAL_COOKIE_DAYS * 24 * 60 * 60);

        setcookie(
            'omni_ref',
            $sessionToken,
            [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => APP_ENV === 'production',
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );

        return true;
    }

    /**
     * Get referral analytics
     */
    public function getAnalytics($affiliateId, $days = 30) {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));

        // Daily clicks
        $dailyClicks = $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count
             FROM referral_clicks
             WHERE affiliate_id = ? AND created_at >= ?
             GROUP BY DATE(created_at)
             ORDER BY date ASC",
            [$affiliateId, $startDate]
        );

        // Top referrers
        $topReferrers = $this->db->fetchAll(
            "SELECT referer, COUNT(*) as count
             FROM referral_clicks
             WHERE affiliate_id = ? AND created_at >= ? AND referer IS NOT NULL
             GROUP BY referer
             ORDER BY count DESC
             LIMIT 10",
            [$affiliateId, $startDate]
        );

        // Device breakdown
        $deviceBreakdown = $this->db->fetchAll(
            "SELECT device_type, COUNT(*) as count
             FROM referral_clicks
             WHERE affiliate_id = ? AND created_at >= ?
             GROUP BY device_type",
            [$affiliateId, $startDate]
        );

        // Browser breakdown
        $browserBreakdown = $this->db->fetchAll(
            "SELECT browser, COUNT(*) as count
             FROM referral_clicks
             WHERE affiliate_id = ? AND created_at >= ?
             GROUP BY browser",
            [$affiliateId, $startDate]
        );

        // Conversion rate
        $conversionStats = $this->db->fetchOne(
            "SELECT
                COUNT(*) as total_clicks,
                COUNT(CASE WHEN converted = TRUE THEN 1 END) as conversions,
                ROUND(COUNT(CASE WHEN converted = TRUE THEN 1 END) / COUNT(*) * 100, 2) as conversion_rate
             FROM referral_clicks
             WHERE affiliate_id = ? AND created_at >= ?",
            [$affiliateId, $startDate]
        );

        return [
            'daily_clicks' => $dailyClicks,
            'top_referrers' => $topReferrers,
            'device_breakdown' => $deviceBreakdown,
            'browser_breakdown' => $browserBreakdown,
            'conversion_stats' => $conversionStats
        ];
    }

    /**
     * Detect device type from user agent
     */
    private function detectDeviceType($userAgent) {
        if (preg_match('/mobile|android|iphone|ipad|phone/i', $userAgent)) {
            return 'mobile';
        } elseif (preg_match('/tablet|ipad/i', $userAgent)) {
            return 'tablet';
        }
        return 'desktop';
    }

    /**
     * Detect browser from user agent
     */
    private function detectBrowser($userAgent) {
        if (preg_match('/Chrome/i', $userAgent)) return 'Chrome';
        if (preg_match('/Safari/i', $userAgent)) return 'Safari';
        if (preg_match('/Firefox/i', $userAgent)) return 'Firefox';
        if (preg_match('/Edge/i', $userAgent)) return 'Edge';
        if (preg_match('/Opera/i', $userAgent)) return 'Opera';
        if (preg_match('/MSIE|Trident/i', $userAgent)) return 'Internet Explorer';
        return 'Other';
    }

    /**
     * Clean up expired sessions
     */
    public function cleanupExpiredSessions() {
        $deleted = $this->db->execute(
            "DELETE FROM referral_sessions WHERE expires_at < NOW()"
        );

        return $deleted;
    }
}
