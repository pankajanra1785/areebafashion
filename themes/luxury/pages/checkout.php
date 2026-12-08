<?php
$addr = [];
if (!empty($user['id'])) {
    $addr = json_decode((string) setting('user_address_' . $user['id'], '{}'), true) ?: [];
}
$online = $totals_online ?? $totals;
$cod = $totals_cod ?? $totals;
$saveOnline = max(0, (float) $cod['total'] - (float) $online['total']);
$prefer = $prefer_payment ?? 'razorpay';
?>
<div class="container" style="padding-bottom:48px">
  <h1 class="page-title">Checkout</h1>
  <div class="checkout-steps">
    <span>1. Bag</span>
    <span class="on">2. Details</span>
    <span>3. Pay</span>
  </div>

  <?php if ($saveOnline > 0): ?>
  <div class="checkout-save-banner">
    <strong>Pay online &amp; save <?= money($saveOnline) ?></strong>
    <span>Prepaid discount + no COD fee — COD costs you more</span>
  </div>
  <?php endif; ?>

  <div class="checkout-layout">
    <div>
      <form method="post" action="<?= e(base_url('checkout-place')) ?>" id="checkoutForm">
        <?= csrf_field() ?>
        <div class="card-panel">
          <h3 style="margin-bottom:14px">Shipping details</h3>
          <div class="form-grid two">
            <label class="field">Full name<input name="name" required autocomplete="name" value="<?= e($user['name'] ?? '') ?>"></label>
            <label class="field">Phone<input name="phone" required autocomplete="tel" value="<?= e($user['phone'] ?? '') ?>"></label>
            <label class="field">Email<input type="email" name="email" required autocomplete="email" value="<?= e($user['email'] ?? '') ?>"></label>
            <label class="field">Pincode<input name="pincode" required autocomplete="postal-code" value="<?= e($addr['pincode'] ?? '') ?>"></label>
          </div>
          <div class="form-grid" style="margin-top:14px">
            <label class="field">Address<textarea name="address" rows="3" required autocomplete="street-address"><?= e($addr['address'] ?? '') ?></textarea></label>
          </div>
          <div class="form-grid two" style="margin-top:14px">
            <label class="field">City<input name="city" required autocomplete="address-level2" value="<?= e($addr['city'] ?? '') ?>"></label>
            <label class="field">State<input name="state" autocomplete="address-level1" value="<?= e($addr['state'] ?? '') ?>"></label>
          </div>
          <div class="form-grid" style="margin-top:14px">
            <label class="field">Notes (optional)<textarea name="notes" rows="2"></textarea></label>
          </div>

          <?php if (empty($user)): ?>
          <div class="checkout-account" id="checkoutAccount">
            <label class="checkout-account-check">
              <input type="checkbox" name="create_account" value="1" id="createAccountToggle">
              <span>
                <strong>Want to create an account?</strong>
                <small>Save your details &amp; track orders anytime</small>
              </span>
            </label>
            <div class="checkout-account-pass" id="checkoutAccountPass" hidden>
              <label class="field">Choose a password
                <input type="password" name="account_password" id="accountPassword" minlength="6" autocomplete="new-password" placeholder="Min. 6 characters">
              </label>
              <label class="field">Confirm password
                <input type="password" name="account_password_confirm" id="accountPasswordConfirm" minlength="6" autocomplete="new-password" placeholder="Re-enter password">
              </label>
              <p class="checkout-account-hint">You’ll be logged in automatically after placing the order.</p>
            </div>
          </div>
          <?php else: ?>
          <p class="checkout-account-logged">Signed in as <strong><?= e($user['email'] ?? $user['name'] ?? 'customer') ?></strong> — order will be saved to your account.</p>
          <?php endif; ?>

          <h3 style="margin:22px 0 12px">Payment method</h3>
          <div class="pay-options" id="checkoutPayOptions">
            <?php if (!empty($razorpay_enabled)): ?>
              <label class="pay-opt recommended">
                <input type="radio" name="payment_method" value="razorpay" <?= $prefer !== 'cod' ? 'checked' : '' ?>>
                <span>
                  <strong>Pay Online <em class="best">Save <?= money($saveOnline) ?></em></strong><br>
                  <small style="color:var(--muted)">UPI / Cards / Wallets · no COD fee</small><br>
                  <small style="color:#1B7A4A;font-weight:700">Pay <?= money($online['total']) ?></small>
                </span>
              </label>
            <?php endif; ?>
            <?php if (!empty($cod_enabled)): ?>
              <label class="pay-opt">
                <input type="radio" name="payment_method" value="cod" <?= (empty($razorpay_enabled) || $prefer === 'cod') ? 'checked' : '' ?>>
                <span>
                  <strong>Cash on Delivery</strong><br>
                  <small style="color:var(--muted)">Costs <?= money($saveOnline) ?> more than online</small><br>
                  <small style="color:#B33A3A;font-weight:600">Pay <?= money($cod['total']) ?></small>
                </span>
              </label>
            <?php endif; ?>
            <?php if (empty($razorpay_enabled) && empty($cod_enabled)): ?>
              <p style="color:var(--danger)">No payment methods enabled. Contact support.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="card-panel checkout-place-mobile">
          <button class="btn btn-block glow-btn" type="submit" id="placeOrderBtn">Pay <?= money($online['total']) ?> &amp; Place Order</button>
        </div>
      </form>
    </div>

    <div class="checkout-sidebar">
      <?php
        $return_to = 'checkout';
        require THEME_PATH . '/luxury/partials/coupons.php';
      ?>

      <div class="card-panel" style="position:sticky;top:90px">
        <h3 style="margin-bottom:12px">Order summary</h3>
        <?php foreach ($items as $item): ?>
          <div class="totals-row" style="font-size:.9rem;gap:12px;align-items:center">
            <span style="display:flex;gap:10px;align-items:center">
              <img src="<?= e(upload_url((string) $item['image'])) ?>" alt="" style="width:44px;height:56px;object-fit:cover;border-radius:6px">
              <?= e($item['name']) ?> × <?= (int) $item['qty'] ?>
            </span>
            <span><?= money($item['price'] * $item['qty']) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="totals-row"><span>Subtotal</span><span><?= money($online['subtotal']) ?></span></div>
        <div class="totals-row" id="checkoutDiscountRow"><span>Discounts</span><span id="checkoutDiscount">− <?= money($online['discount']) ?></span></div>
        <?php if (!empty($cod['cod_fee_amount'])): ?>
          <div class="totals-row" id="checkoutCodFeeRow" hidden><span>COD fee</span><span id="checkoutCodFee"><?= money($cod['cod_fee_amount']) ?></span></div>
        <?php endif; ?>
        <div class="totals-row"><span>Shipping</span><span><?= $online['shipping'] <= 0 ? 'FREE' : money($online['shipping']) ?></span></div>
        <div class="totals-row grand"><span>Total</span><span id="checkoutTotal"><?= money($online['total']) ?></span></div>
        <button class="btn btn-block glow-btn checkout-place-desktop" type="submit" form="checkoutForm" id="placeOrderBtnSide" style="margin-top:16px">Pay <?= money($online['total']) ?> &amp; Place Order</button>
        <p style="font-size:.75rem;color:var(--muted);text-align:center;margin-top:12px">Prepaid orders get priority packing</p>
      </div>
    </div>
  </div>
</div>

<style>
.checkout-save-banner {
  display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: baseline;
  margin: 0 0 18px; padding: 14px 16px; border-radius: 14px;
  background: linear-gradient(90deg, #111, #2a2418); color: #fff;
}
.checkout-save-banner strong { color: var(--champagne); }
.checkout-save-banner span { font-size: .85rem; color: rgba(255,255,255,.7); }
.pay-opt.recommended { border-color: var(--champagne) !important; background: #fffdf8 !important; box-shadow: 0 0 0 3px rgba(212,175,55,.18); }
.pay-opt .best {
  display: inline-block; margin-left: 6px; font-style: normal;
  font-size: .65rem; background: var(--ink); color: var(--champagne);
  padding: 2px 7px; border-radius: 99px; vertical-align: middle;
}
.checkout-account {
  margin-top: 18px; padding: 14px 16px; border-radius: 12px;
  border: 1px solid var(--border, #e8e2d6); background: #faf8f4;
}
.checkout-account-check {
  display: flex; gap: 12px; align-items: flex-start; cursor: pointer; margin: 0;
}
.checkout-account-check input { margin-top: 3px; width: 18px; height: 18px; accent-color: var(--ink, #111); flex-shrink: 0; }
.checkout-account-check strong { display: block; font-size: .95rem; }
.checkout-account-check small { display: block; color: var(--muted); font-size: .8rem; margin-top: 2px; }
.checkout-account-pass {
  display: grid; gap: 12px; margin-top: 14px; padding-top: 14px;
  border-top: 1px solid rgba(0,0,0,.06);
}
@media (min-width: 560px) {
  .checkout-account-pass { grid-template-columns: 1fr 1fr; }
  .checkout-account-hint { grid-column: 1 / -1; }
}
.checkout-account-hint { margin: 0; font-size: .78rem; color: var(--muted); }
.checkout-account-logged {
  margin: 18px 0 0; padding: 12px 14px; border-radius: 10px;
  background: #f3faf5; color: #1b5e3b; font-size: .88rem;
}
@media (min-width: 860px) {
  .checkout-place-mobile { display: none; }
}
@media (max-width: 859px) {
  .checkout-place-desktop { display: none !important; }
}
</style>
<script>
(() => {
  const online = <?= json_encode(['total' => money($online['total']), 'discount' => money($online['discount']), 'raw' => (float) $online['total']]) ?>;
  const cod = <?= json_encode(['total' => money($cod['total']), 'discount' => money($cod['discount']), 'fee' => money($cod['cod_fee_amount'] ?? 0), 'raw' => (float) $cod['total']]) ?>;
  const totalEl = document.getElementById('checkoutTotal');
  const discEl = document.getElementById('checkoutDiscount');
  const feeRow = document.getElementById('checkoutCodFeeRow');
  const btns = [document.getElementById('placeOrderBtn'), document.getElementById('placeOrderBtnSide')].filter(Boolean);
  const sync = () => {
    const m = document.querySelector('input[name="payment_method"]:checked')?.value;
    const isOnline = m === 'razorpay';
    if (totalEl) totalEl.textContent = isOnline ? online.total : cod.total;
    if (discEl) discEl.textContent = '− ' + (isOnline ? online.discount : cod.discount);
    if (feeRow) feeRow.hidden = !!isOnline;
    btns.forEach((btn) => {
      btn.textContent = isOnline ? ('Pay ' + online.total + ' & Place Order') : ('Place COD Order · ' + cod.total);
    });
    document.querySelectorAll('.pay-opt').forEach((l) => {
      l.classList.toggle('recommended', !!l.querySelector('input')?.checked);
    });
  };
  document.querySelectorAll('input[name="payment_method"]').forEach((i) => i.addEventListener('change', sync));
  sync();

  const toggle = document.getElementById('createAccountToggle');
  const passBox = document.getElementById('checkoutAccountPass');
  const passInput = document.getElementById('accountPassword');
  const passConfirm = document.getElementById('accountPasswordConfirm');
  const syncAccount = () => {
    if (!toggle || !passBox) return;
    const on = !!toggle.checked;
    passBox.hidden = !on;
    if (passInput) passInput.required = on;
    if (passConfirm) passConfirm.required = on;
    if (!on) {
      if (passInput) passInput.value = '';
      if (passConfirm) passConfirm.value = '';
    }
  };
  if (toggle) {
    toggle.addEventListener('change', syncAccount);
    syncAccount();
  }

  const form = document.getElementById('checkoutForm');
  if (form && toggle) {
    form.addEventListener('submit', (e) => {
      if (!toggle.checked) return;
      const p1 = passInput?.value || '';
      const p2 = passConfirm?.value || '';
      if (p1.length < 6) {
        e.preventDefault();
        e.stopImmediatePropagation();
        alert('Password must be at least 6 characters.');
        passInput?.focus();
        return;
      }
      if (p1 !== p2) {
        e.preventDefault();
        e.stopImmediatePropagation();
        alert('Passwords do not match.');
        passConfirm?.focus();
      }
    }, true);
  }
})();
</script>

<?php if (!empty($razorpay_enabled)): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('checkoutForm').addEventListener('submit', async function (e) {
  const method = document.querySelector('input[name="payment_method"]:checked')?.value;
  if (method !== 'razorpay') return;
  e.preventDefault();
  const btns = [document.getElementById('placeOrderBtn'), document.getElementById('placeOrderBtnSide')].filter(Boolean);
  btns.forEach((b) => { b.disabled = true; b.textContent = 'Processing...'; });
  const fd = new FormData(this);
  const res = await fetch(this.action, { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok || !data.razorpay) {
    alert('Could not start payment');
    btns.forEach((b) => { b.disabled = false; b.textContent = 'Place Order'; });
    return;
  }
  const options = {
    key: data.key, amount: data.amount, currency: data.currency, name: data.name,
    description: 'Order ' + data.order_number, prefill: data.prefill,
    handler: function (response) {
      const form = document.createElement('form');
      form.method = 'POST'; form.action = '<?= e(base_url('payment-razorpay')) ?>';
      const fields = { order_id: data.order_id, razorpay_payment_id: response.razorpay_payment_id, razorpay_order_id: response.razorpay_order_id || '', razorpay_signature: response.razorpay_signature || '' };
      Object.entries(fields).forEach(([k, v]) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; form.appendChild(i); });
      document.body.appendChild(form); form.submit();
    },
    modal: { ondismiss: function () { btns.forEach((b) => { b.disabled = false; b.textContent = 'Pay & Place Order'; }); } }
  };
  new Razorpay(options).open();
});
</script>
<?php endif; ?>
