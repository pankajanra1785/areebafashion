<section class="util-hero util-hero--soft">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Help &amp; info</p>
    <h1><?= e((string) ($page['title'] ?? 'Page')) ?></h1>
  </div>
</section>

<section class="util-page">
  <div class="container util-narrow">
    <article class="util-card page-content reveal">
      <?= $page['content'] ?? '' ?>
    </article>
  </div>
</section>
