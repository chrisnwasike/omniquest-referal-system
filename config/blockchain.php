<?php
/**
 * Blockchain Configuration
 * Handles EIP-712 signing and smart contract interactions
 */

class Blockchain {
    private $chainId;
    private $rpcUrl;
    private $contractAddress;
    private $signerPrivateKey;

    public function __construct() {
        $this->chainId = getenv('CHAIN_ID') ?: '8453'; // Base mainnet
        $this->rpcUrl = getenv('RPC_URL') ?: 'https://mainnet.base.org';
        $this->contractAddress = getenv('CONTRACT_ADDRESS');
        $this->signerPrivateKey = getenv('SIGNER_PRIVATE_KEY');
    }

    /**
     * Generate EIP-712 signature for minting
     */
    public function signMintRequest($recipient, $amountOmni, $nonce) {
        // EIP-712 domain
        $domain = [
            'name' => 'ReferralManager',
            'version' => '1',
            'chainId' => $this->chainId,
            'verifyingContract' => $this->contractAddress
        ];

        // EIP-712 types
        $types = [
            'EIP712Domain' => [
                ['name' => 'name', 'type' => 'string'],
                ['name' => 'version', 'type' => 'string'],
                ['name' => 'chainId', 'type' => 'uint256'],
                ['name' => 'verifyingContract', 'type' => 'address']
            ],
            'MintRequest' => [
                ['name' => 'recipient', 'type' => 'address'],
                ['name' => 'amount', 'type' => 'uint256'],
                ['name' => 'nonce', 'type' => 'uint256']
            ]
        ];

        // Convert amount to wei (18 decimals)
        $amountWei = $this->toWei($amountOmni);

        // Message to sign
        $message = [
            'recipient' => $recipient,
            'amount' => $amountWei,
            'nonce' => $nonce
        ];

        // This would typically use a Node.js service or PHP ethereum library
        // For now, we'll return the structure needed for client-side signing
        return [
            'domain' => $domain,
            'types' => $types,
            'message' => $message,
            'primaryType' => 'MintRequest'
        ];
    }

    /**
     * Convert OMNI amount to wei (18 decimals)
     */
    private function toWei($amount) {
        $decimals = 18;
        $amountStr = number_format($amount, $decimals, '.', '');
        $parts = explode('.', $amountStr);
        return $parts[0] . $parts[1];
    }

    /**
     * Get chain configuration
     */
    public function getChainConfig() {
        return [
            'chainId' => $this->chainId,
            'rpcUrl' => $this->rpcUrl,
            'contractAddress' => $this->contractAddress,
            'blockExplorer' => 'https://basescan.org'
        ];
    }

    /**
     * Verify transaction hash
     */
    public function verifyTransaction($txHash) {
        $ch = curl_init($this->rpcUrl);

        $payload = json_encode([
            'jsonrpc' => '2.0',
            'method' => 'eth_getTransactionReceipt',
            'params' => [$txHash],
            'id' => 1
        ]);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        if (isset($result['result']) && $result['result']) {
            $receipt = $result['result'];
            return [
                'success' => $receipt['status'] === '0x1',
                'blockNumber' => hexdec($receipt['blockNumber']),
                'gasUsed' => hexdec($receipt['gasUsed'])
            ];
        }

        return null;
    }

    /**
     * Generate nonce for mint request
     */
    public function generateNonce() {
        return time() . rand(1000, 9999);
    }
}
