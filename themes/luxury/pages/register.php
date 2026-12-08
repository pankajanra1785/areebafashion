<section class="util-hero util-hero--soft">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Join Areeba</p>
    <h1>Create account</h1>
    <p class="util-lead">Faster checkout, order tracking and wishlist sync.</p>
  </div>
</section>

<section class="util-page">
  <div class="container util-narrow">
    <form method="post" class="util-card form-grid reveal">
      <?= csrf_field() ?>
      <label class="field">Name
        <input name="name" required autocomplete="name">
      </label>
      <label class="field">Email
        <input type="email" name="email" required autocomplete="email">
      </label>
      <label class="field">Phone
        <input name="phone" autocomplete="tel" inputmode="tel">
      </label>
      <label class="field">Password
        <input type="password" name="password" required minlength="6" autocomplete="new-password">
        <span class="hint">Minimum 6 characters</span>
      </label>
      <button class="btn btn-block" type="submit">Create account</button>
    </form>
    <p class="util-auth-switch">Already have an account? <a href="<?= e(base_url('login')) ?>">Login</a></p>
  </div>
</section>
