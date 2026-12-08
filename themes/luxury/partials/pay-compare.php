<?php
/**
 * Prepaid vs COD comparison
 * Expects: $totals_online, $totals_cod
 */
$online = $totals_online ?? null;
$cod = $totals_cod ?? null;
if (!$online || !$cod) {
    return;
}
$save = max(0, (float) $cod['total'] - (float) $online['total']);
$prepaidPct = (float) ($online['prepaid_percent'] ?? setting('prepaid_discount_percent', 5));
$codFee = (float) ($cod['cod_fee_amount'] ?? setting('cod_fee', 49));
?>
<div class="pay-compare-box">
  <h3>Pay online vs Cash on Delivery</h3>
  <p class="pay-compare-lead">See exactly how much you save when you pay now.</p>

  <div class="pay-compare-grid">
    <div class="pay-compare-col is-best">
      <span class="pay-compare-tag">Recommended</span>
      <h4>Pay Online</h4>
      <div class="pay-compare-price"><?= money($online['total']) ?></div>
      <ul>
        <li><?= (int) $prepaidPct ?>% prepaid discount</li>
        <li>No COD handling fee</li>
        <li>Faster confirmation &amp; priority packing</li>
        <li>UPI · Cards · NetBanking · Wallets</li>
      </ul>
      <?php if ($save > 0): ?>
        <div class="pay-compare-save">You save <?= money($save) ?></div>
      <?php endif; ?>
    </div>
    <div class="pay-compare-col is-cod">
      <span class="pay-compare-tag muted">Higher cost</span>
      <h4>Cash on Delivery</h4>
      <div class="pay-compare-price"><?= money($cod['total']) ?></div>
      <ul>
        <li>No prepaid discount</li>
        <?php if ($codFee > 0): ?>
          <li>+<?= money($codFee) ?> COD handling fee</li>
        <?php endif; ?>
        <li>Pay only when delivered</li>
        <li class="warn">Extra <?= money($save) ?> vs online pay</li>
      </ul>
    </div>
  </div>
</div>
