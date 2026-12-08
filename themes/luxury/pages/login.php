<section class="util-hero util-hero--soft">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Welcome back</p>
    <h1>Login</h1>
    <p class="util-lead">Access orders, wishlist and your saved address.</p>
  </div>
</section>

<section class="util-page">
  <div class="container util-narrow">
    <form method="post" class="util-card form-grid reveal">
      <?= csrf_field() ?>
      <label class="field">Email
        <input type="email" name="email" required autocomplete="email">
      </label>
      <label class="field">Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn btn-block" type="submit">Login</button>
    </form>
    <p class="util-auth-switch">New here? <a href="<?= e(base_url('register')) ?>">Create account</a></p>
  </div>
</section>
