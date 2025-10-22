OmniQuest referral system. Market ready. Uses Cryptomus for payments. Uses $OMNI-1 on chain for rewards. No Discord UI.

GOALS
• Track referrals end to end.
• Pay referrers in $OMNI-1 automatically after confirmed payments.
• Support setup fees and monthly subscriptions.
• Stop fraud.

PRICING INPUTS TO COMMISSIONS
• Standard: Setup 297. Monthly 49.
• Premium: Setup 697. Monthly 97.
• White Label: Setup 1997. Monthly 247.

REFERRAL COMMISSION MODEL
• Setup fee commission. Flat percent per tier.
Standard 25%. Premium 25%. White Label 20%.
• Recurring commission. Percent of each paid monthly fee for 6 months.
Standard 15%. Premium 15%. White Label 10%.
• Performance boosters. After 10 paid signups add +5% recurring on future months.
• Reward currency. $OMNI-1. Mint exact USD value at a fixed internal rate. Example 1 OMNI-1 = 0.10 USD. Adjustable in admin.

ATTRIBUTION RULES
• First touch within 60 days by default. Cookie and server side session.
• If no cookie. Use last referrer at checkout query param.
• One referrer per account. Lock after first successful paid invoice.
• Cross device. Email deep link in invoice preserves ref param.
• New server only. Do not pay for upgrades by same admin unless in plan.

PUBLIC PAGES
• /refer join. Signup as affiliate. Connect wallet. Get code.
• /r/{code}. Landing with product pitch. Sets cookie and redirects to pricing.
• /checkout. Reads ref from cookie or query. Passes it to order create.
• /invoice. Shows Cryptomus invoice status. Polls until paid.
• /affiliate. Dashboard for clicks, installs, paid counts, OMNI-1 earned, TX links.

DATA MODEL (MySQL)
users
id INT PK AI
email VARCHAR(160) UNIQUE
password_hash VARCHAR(255)
wallet VARCHAR(64)
created_at DATETIME

affiliates
id INT PK AI
user_id INT FK
code VARCHAR(12) UNIQUE
code_hash BINARY(32)
status ENUM('active','blocked') DEFAULT 'active'
clicks INT DEFAULT 0
created_at DATETIME

accounts  (customer org that pays)
id INT PK AI
owner_user_id INT FK
plan ENUM('standard','premium','whitelabel')
ref_affiliate_id INT FK NULL
ref_locked TINYINT DEFAULT 0
created_at DATETIME

orders
id INT PK AI
account_id INT FK
kind ENUM('setup','monthly')
plan ENUM('standard','premium','whitelabel')
amount_usd DECIMAL(10,2)
currency VARCHAR(10) DEFAULT 'USDT'  // for Cryptomus invoice currency
status ENUM('created','paid','failed','refunded')
cryptomus_invoice_id VARCHAR(64)
cryptomus_pay_hash VARCHAR(128)
paid_at DATETIME
created_at DATETIME

payout_rules
id INT PK AI
plan ENUM('standard','premium','whitelabel')
kind ENUM('setup','monthly')
percent DECIMAL(5,2)

payouts
id INT PK AI
affiliate_id INT FK
account_id INT FK
order_id INT FK
usd_value DECIMAL(10,2)
omni1_amount DECIMAL(36,18)
tx_hash VARCHAR(80)
status ENUM('pending','minted','failed')
created_at DATETIME

referral_clicks
id INT PK AI
affiliate_id INT FK
ip VARBINARY(16)
ua VARCHAR(255)
utm_source VARCHAR(64)
utm_campaign VARCHAR(64)
created_at DATETIME

KEY FLOWS

1. Affiliate signup
   • User creates account on /refer join.
   • Connects wallet. We store EVM wallet.
   • System generates code like AB12CD34. Also store keccak256(code) as code_hash.
   • Show link [https://omniquest.gg/r/AB12CD34](https://omniquest.gg/r/AB12CD34).

2. Click tracking
   • GET /r/{code}

* Validate code. Increment affiliates.clicks.
* Store cookie ref_code with 60 day expiry. Store in session too.
* Record referral_clicks row with IP and UA.
* Redirect to /pricing or /checkout.

3. Checkout and Cryptomus invoice
   • POST /api/order/create
   Inputs: plan, account_id or email, ref_code optional.
   Steps:

* Resolve affiliate from cookie or query if not locked.
* Create orders row for setup. Create orders row for first month if you bill both now.
* Call Cryptomus Create Payment API. Pass amount and payment currency. Attach our order_id in payload field.
* Return pay_url to frontend.

4. Cryptomus webhook
   • Endpoint: POST /api/cryptomus/webhook
   Steps:

* Verify signature using merchant key. Use their HMAC verify rule.
* Read our metadata payload with order_id and account_id.
* If paid and first successful payment for that account and ref not locked. Set accounts.ref_affiliate_id and ref_locked=1.
* Update orders.status='paid', paid_at=now, cryptomus ids.
* Call makePayoutForOrder(order_id).

5. Payout creation
   makePayoutForOrder(order_id):

* Join order to account and affiliate.
* Pick rule percent from payout_rules by plan and kind.
* usd_value = order.amount_usd * percent.
* omni1_amount = usd_value / OMNI1_USD_RATE.
* Insert payouts row with status pending.

6. On chain mint
   • We reuse the ReferralManager and OMNI-1 token from earlier.
   • Backend composes an EIP-712 receipt with:
   code_hash of affiliate, server_id hash if you want, period index for monthly kind, amount = omni1_amount, payoutTo = affiliate.wallet, nonce = random 32 bytes, expiry = now + 1 hour.
   • Sign with SIGNER private key in Fireblocks.
   • Call payByReceipt on ReferralManager.
   • Store tx_hash. Set payouts.status = minted.

7. Renewals
   • For each month a customer pays on Cryptomus you create a monthly order and repeat webhook and payout flow.
   • If Cryptomus does not do recurring. Send invoice links monthly by email with one click Pay. Webhook still triggers.

CRON AND QUEUES
• cron every minute. Pick payouts with status pending for more than 30s. Attempt mint. Retry with backoff.
• cron daily. Email affiliates with yesterday stats.
• queue worker. Process webhooks and minting off the web thread for stability.

API ENDPOINTS (JSON)

POST /api/affiliate/create
body: { email, password, wallet }
returns: { code, referral_url }

GET /api/affiliate/stats?code=AB12CD34
returns: { clicks, signups, paid_orders, usd_total, omni1_total, tx_count }

POST /api/order/create
body: { plan, kind, email, ref_code }
returns: { order_id, pay_url }

POST /api/cryptomus/webhook
body: raw forward from Cryptomus with signature header
returns: 200 OK

POST /api/payouts/mint
admin only. force retry for payout_id

SECURITY
• Verify webhook signature from Cryptomus. Reject mismatched amounts and currencies.
• Lock attribution on first paid invoice only.
• Rate limit /r/{code} to stop click floods.
• Block self referral. Match affiliate email or wallet with account owner.
• IP and device fingerprint check. Many installs from same IP triggers review.
• Refund clawback. If Cryptomus refunds within 7 days. Burn same OMNI-1 amount using a burn function. Or deduct from next payout.

ANTI ABUSE RULES
• Zero-pay customers do not trigger rewards.
• Trials do not trigger rewards.
• Duplicate accounts with same wallet or domain do not trigger. Manual override allowed.

ADMIN PANEL REQUIREMENTS
• Filter by affiliate. Show clicks, paid orders, USD paid, OMNI-1 minted, last TX.
• Edit commission percents by plan and kind.
• Set OMNI-1 USD rate.
• Manual pay button. Manual lock or unlock an account’s affiliate.
• Export CSV.

EMAIL TEMPLATES

Payment success to customer
Subject: Your OmniQuest plan is live
Body: Plan, amount, invoice id, start date.

Reward to affiliate
Subject: You earned OMNI-1
Body: Customer plan. USD value. OMNI-1 minted. TX link.

Monthly digest to affiliate
Subject: Your OmniQuest referral results
Body: New clicks. New paid customers. Total OMNI-1.

NODE SAMPLE. VERIFY WEBHOOK AND CREATE PAYOUT (pseudo)

app.post('/api/cryptomus/webhook', express.raw({type:'application/json'}), async (req,res)=>{
const sig = req.header('sign');
const raw = req.body;                   // keep raw
const valid = verifyCryptomus(raw, sig, process.env.CRYPTOMUS_API_KEY);
if(!valid) return res.status(401).end();

const payload = JSON.parse(raw);
const orderId = payload.order_id;
const status = payload.status;          // “paid”
const amount = Number(payload.amount_usd);
if(status !== 'paid') return res.status(200).end();

const order = await db.orders.find(orderId);
if(!order || order.amount_usd !== amount) return res.status(400).end();

await db.orders.updatePaid(orderId, payload.transaction_hash);

const account = await db.accounts.find(order.account_id);
if(!account.ref_locked && payload.ref_code){
const aff = await db.affiliates.byCode(payload.ref_code);
await db.accounts.lockRef(order.account_id, aff.id);
}

await makePayoutForOrder(orderId);
return res.status(200).end();
});

ETHERS V6. SIGN RECEIPT AND MINT (pseudo)

const domain = { name:'OmniQuestReferral', version:'1', chainId:8453, verifyingContract:REF_MGR };
const types = { Receipt:[
{name:'code',type:'bytes32'},
{name:'serverId',type:'bytes32'},
{name:'period',type:'uint32'},
{name:'amount',type:'uint256'},
{name:'nonce',type:'bytes32'},
{name:'payoutTo',type:'address'},
{name:'expiry',type:'uint256'},
]};
async function mintPayout(payout, affiliate){
const r = {
code: affiliate.code_hash,
serverId: ethers.zeroPadValue('0x00',32),   // not using server id yet
period: payout.kind==='monthly' ? payout.period_index : 0,
amount: ethers.parseUnits(payout.omni1_amount.toString(),18),
nonce: ethers.randomBytes(32),
payoutTo: affiliate.wallet,
expiry: Math.floor(Date.now()/1000)+3600
};
const sig = await signer.signTypedData(domain, types, r);
const tx = await refMgr.payByReceipt(r, sig);
const rec = await tx.wait();
await db.payouts.markMinted(payout.id, rec.hash);
}

FRONTEND IMPLEMENTATION NOTES
• Show ref_code in URL when an affiliate shares. Example [https://omniquest.gg/pricing?ref=AB12CD34](https://omniquest.gg/pricing?ref=AB12CD34)
• On pricing page. Create account. Call /api/order/create. Receive Cryptomus pay_url. Redirect user.
• After payment. Redirect back using success_url. Show “Connected to affiliate X” message.

LAUNCH CHECKLIST
• Set payout percents in DB.
• Deploy OMNI-1 and ReferralManager. Grant roles.
• Put SIGNER private key in HSM or Fireblocks.
• Configure Cryptomus merchant. Add webhook URL. Add IP allowlist if offered.
• Test with three paths. Setup only. Setup plus monthly. Monthly renewal only.
• Test fraud cases. Same user self ref. Refund. Partial payment. Wrong currency.
• Ship affiliate dashboard and docs. Provide tax form link if required.

KPIs
• Click to checkout rate.
• Checkout to paid rate.
• Paid accounts per affiliate.
• Average payout per affiliate.
• Gross margin after commissions.

