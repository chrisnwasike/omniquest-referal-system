<?php
/**
 * Cron Job: Process Pending Payouts
 * Run every 5 minutes: */5 * * * * php /path/to/cron/process_payouts.php
 */

require_once __DIR__ . '/../config/app.php';

echo "Starting payout processing...\n";

try {
    $payout = new Payout();

    // Get pending payouts
    $pendingPayouts = $payout->getPending(50);

    echo "Found " . count($pendingPayouts) . " pending payouts\n";

    foreach ($pendingPayouts as $payoutData) {
        echo "\nProcessing payout ID: {$payoutData['id']}\n";
        echo "  Wallet: {$payoutData['wallet_address']}\n";
        echo "  Amount: {$payoutData['amount_omni']} OMNI (${$payoutData['amount_usd']} USD)\n";

        try {
            // Process payout (generate signature)
            $result = $payout->process($payoutData['id']);

            echo "  Status: Processing\n";
            echo "  Signature generated\n";

            // Note: In a production environment, you would automatically
            // submit the transaction to the blockchain here using a backend
            // service with access to the signer private key.
            //
            // For this implementation, the signature is stored and can be
            // used by a frontend application to submit the transaction.

        } catch (Exception $e) {
            echo "  Error: " . $e->getMessage() . "\n";
        }
    }

    echo "\nPayout processing completed\n";

} catch (Exception $e) {
    echo "Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}
