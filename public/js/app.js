// OmniQuest Referral System - Main JavaScript

// Global configuration
const APP_CONFIG = {
    chainId: 8453, // Base mainnet
    chainName: 'Base',
    rpcUrl: 'https://mainnet.base.org',
    blockExplorer: 'https://basescan.org'
};

// Initialize on page load
$(document).ready(function() {
    console.log('OmniQuest Referral System initialized');

    // Check if Web3 wallet is available
    if (typeof window.ethereum !== 'undefined') {
        console.log('Web3 wallet detected');
    }

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert:not(.alert-permanent)').fadeOut();
    }, 5000);
});

// API Helper Functions
const API = {
    async call(endpoint, method = 'GET', data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            }
        };

        if (data && method !== 'GET') {
            options.body = JSON.stringify(data);
        }

        try {
            const response = await fetch(endpoint, options);
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.error || 'Request failed');
            }

            return result;
        } catch (error) {
            console.error('API call failed:', error);
            throw error;
        }
    },

    async get(endpoint) {
        return this.call(endpoint, 'GET');
    },

    async post(endpoint, data) {
        return this.call(endpoint, 'POST', data);
    }
};

// Web3 Helper Functions
const Web3Helper = {
    provider: null,
    signer: null,

    async connect() {
        if (typeof window.ethereum === 'undefined') {
            throw new Error('Please install MetaMask or another Web3 wallet');
        }

        try {
            this.provider = new ethers.BrowserProvider(window.ethereum);
            await this.provider.send("eth_requestAccounts", []);
            this.signer = await this.provider.getSigner();

            const address = await this.signer.getAddress();
            const network = await this.provider.getNetwork();

            console.log('Wallet connected:', address);
            console.log('Network:', network.chainId);

            // Check if on correct network
            if (network.chainId !== BigInt(APP_CONFIG.chainId)) {
                await this.switchNetwork();
            }

            return address;
        } catch (error) {
            console.error('Failed to connect wallet:', error);
            throw error;
        }
    },

    async switchNetwork() {
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: '0x' + APP_CONFIG.chainId.toString(16) }],
            });
        } catch (switchError) {
            // Network not added, try to add it
            if (switchError.code === 4902) {
                try {
                    await window.ethereum.request({
                        method: 'wallet_addEthereumChain',
                        params: [{
                            chainId: '0x' + APP_CONFIG.chainId.toString(16),
                            chainName: APP_CONFIG.chainName,
                            rpcUrls: [APP_CONFIG.rpcUrl],
                            blockExplorerUrls: [APP_CONFIG.blockExplorer]
                        }]
                    });
                } catch (addError) {
                    throw new Error('Failed to add network');
                }
            } else {
                throw switchError;
            }
        }
    },

    async getAddress() {
        if (!this.signer) {
            await this.connect();
        }
        return await this.signer.getAddress();
    },

    async signTypedData(domain, types, message) {
        if (!this.signer) {
            await this.connect();
        }

        return await this.signer.signTypedData(domain, types, message);
    },

    formatAddress(address) {
        if (!address) return '';
        return `${address.substring(0, 6)}...${address.substring(address.length - 4)}`;
    }
};

// Utility Functions
function showLoading(element, text = 'Loading...') {
    const spinner = '<span class="spinner-border spinner-border-sm me-2"></span>';
    $(element).html(spinner + text).prop('disabled', true);
}

function hideLoading(element, originalText) {
    $(element).html(originalText).prop('disabled', false);
}

function showAlert(type, message, container = '.container:first') {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $(container).prepend(alertHtml);

    // Auto dismiss after 5 seconds
    setTimeout(function() {
        $('.alert:not(.alert-permanent)').fadeOut();
    }, 5000);
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatNumber(number, decimals = 2) {
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(number);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(date);
}

function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showAlert('success', 'Copied to clipboard!');
        }).catch(err => {
            console.error('Failed to copy:', err);
        });
    } else {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            showAlert('success', 'Copied to clipboard!');
        } catch (err) {
            console.error('Failed to copy:', err);
        }
        document.body.removeChild(textArea);
    }
}

// Export for global use
window.API = API;
window.Web3Helper = Web3Helper;
window.showLoading = showLoading;
window.hideLoading = hideLoading;
window.showAlert = showAlert;
window.formatCurrency = formatCurrency;
window.formatNumber = formatNumber;
window.formatDate = formatDate;
window.copyToClipboard = copyToClipboard;
