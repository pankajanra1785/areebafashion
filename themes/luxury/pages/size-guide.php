<?php
$storeName = setting('store_name', 'Areeba Fashion');
$phone = (string) setting('store_phone', '+91 7210566451');
$whatsapp = (string) setting('whatsapp', $phone);
$waDigits = preg_replace('/\D+/', '', $whatsapp) ?: '';

$womenChart = [
    ['XS', 32, 24, 34],
    ['S', 34, 26, 36],
    ['M', 36, 28, 38],
    ['L', 38, 30, 40],
    ['XL', 40, 32, 42],
    ['XXL', 42, 34, 44],
];

$tips = [
    ['Bust', 'Measure around the fullest part of your bust, keeping the tape parallel to the floor.'],
    ['Waist', 'Measure at the narrowest point of your natural waistline.'],
    ['Hip', 'Measure around the fullest part of your hips, about 8 inches below the waist.'],
];
?>
<section class="sg-hero">
  <div class="container sg-hero-inner reveal">
    <p class="sg-kicker">Fit made simple</p>
    <h1>Size Guide</h1>
    <p class="sg-lead">Find your perfect fit. All body measurements below are in <strong>inches</strong>.</p>
  </div>
</section>

<section class="sg-page">
  <div class="container sg-layout">
    <div class="sg-main">
      <article class="sg-card reveal">
        <div class="sg-card-head">
          <h2>Women’s body chart</h2>
          <p>Compare your measurements with the chart to pick the closest size. If you’re between sizes, we usually recommend sizing up for comfort.</p>
        </div>
        <div class="sg-table-wrap">
          <table class="sg-table">
            <thead>
              <tr>
                <th scope="col">Size</th>
                <th scope="col">Bust</th>
                <th scope="col">Waist</th>
                <th scope="col">Hip</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($womenChart as $row): ?>
                <tr>
                  <th scope="row"><?= e($row[0]) ?></th>
                  <td><?= (int) $row[1] ?></td>
                  <td><?= (int) $row[2] ?></td>
                  <td><?= (int) $row[3] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="sg-note">Numbers are garment body measurements in inches. Slight variation may occur by style and fabric.</p>
      </article>

      <article class="sg-card reveal">
        <div class="sg-card-head">
          <h2>How to measure</h2>
          <p>Use a soft measuring tape. Stand straight, breathe normally, and don’t pull the tape too tight.</p>
        </div>
        <div class="sg-tips">
          <?php foreach ($tips as $i => $tip): ?>
            <div class="sg-tip">
              <span class="sg-tip-num" aria-hidden="true"><?= $i + 1 ?></span>
              <div>
                <strong><?= e($tip[0]) ?></strong>
                <p><?= e($tip[1]) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </article>
    </div>

    <aside class="sg-side">
      <div class="sg-side-card reveal">
        <h3>Need help choosing?</h3>
        <p>Share your measurements on WhatsApp and we’ll suggest the best size for you.</p>
        <?php if ($waDigits !== ''): ?>
          <a class="btn btn-block" href="https://wa.me/<?= e($waDigits) ?>?text=<?= e(rawurlencode('Hi, I need help with sizing on ' . $storeName)) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
        <?php endif; ?>
        <a class="btn btn-outline btn-block" href="<?= e(base_url('page/contact')) ?>">Contact support</a>
      </div>

      <div class="sg-side-card sg-side-card--soft reveal">
        <h3>Quick tips</h3>
        <ul>
          <li>Kurtis &amp; dresses — check bust first</li>
          <li>Pants &amp; palazzos — check waist &amp; hip</li>
          <li>Jackets — prefer a slightly relaxed fit</li>
          <li>Between sizes? Size up for layered looks</li>
        </ul>
        <a class="sg-shop-link" href="<?= e(base_url('shop')) ?>">Browse the shop →</a>
      </div>
    </aside>
  </div>
</section>
