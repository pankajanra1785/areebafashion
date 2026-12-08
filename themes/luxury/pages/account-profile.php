<?php
$name = (string) ($user['name'] ?? '');
$email = (string) ($user['email'] ?? '');
?>
<section class="account-hero account-hero--compact">
  <div class="container account-hero-inner reveal">
    <div class="account-hero-text">
      <p class="account-kicker">Account settings</p>
      <h1>Edit profile</h1>
      <p class="account-hero-sub">Keep your details updated for smoother checkout & delivery.</p>
    </div>
    <div class="account-hero-actions">
      <a class="btn btn-sm btn-outline" href="<?= e(base_url('account')) ?>">Back to account</a>
    </div>
  </div>
</section>

<section class="account-page">
  <div class="container" style="max-width:640px">
    <form method="post" class="profile-form reveal">
      <?= csrf_field() ?>
      <div class="profile-form-section">
        <h2>Personal details</h2>
        <div class="form-grid">
          <label class="field">Name<input name="name" required value="<?= e($name) ?>" autocomplete="name"></label>
          <label class="field">Phone<input name="phone" value="<?= e($user['phone'] ?? '') ?>" autocomplete="tel" placeholder="+91 …"></label>
          <label class="field">Email<input value="<?= e($email) ?>" disabled><span class="field-hint">Email can’t be changed here</span></label>
        </div>
      </div>

      <div class="profile-form-section">
        <h2>Saved address</h2>
        <p class="profile-form-note">Used as a default for faster checkout.</p>
        <div class="form-grid">
          <label class="field">Address<textarea name="address" rows="3" placeholder="House / street / landmark"><?= e($addr['address'] ?? '') ?></textarea></label>
          <div class="form-grid two">
            <label class="field">City<input name="city" value="<?= e($addr['city'] ?? '') ?>" autocomplete="address-level2"></label>
            <label class="field">State<input name="state" value="<?= e($addr['state'] ?? '') ?>" autocomplete="address-level1"></label>
          </div>
          <label class="field">Pincode<input name="pincode" value="<?= e($addr['pincode'] ?? '') ?>" autocomplete="postal-code" inputmode="numeric"></label>
        </div>
      </div>

      <div class="profile-form-actions">
        <button class="btn" type="submit">Save changes</button>
        <a class="btn btn-outline" href="<?= e(base_url('account')) ?>">Cancel</a>
      </div>
    </form>
  </div>
</section>
