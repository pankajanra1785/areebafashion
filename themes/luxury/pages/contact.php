<?php
$storeName = setting('store_name', 'Areeba Fashion');
$phone = (string) setting('store_phone', '+91 7210566451');
$email = (string) setting('store_email', '');
$whatsapp = (string) setting('whatsapp', $phone);
$waDigits = preg_replace('/\D+/', '', $whatsapp) ?: '';
$address = (string) setting('store_address', '');
if ($address === '' || strcasecmp($address, 'New Delhi') === 0) {
    $address = 'i-6 Ground floor, Abul Fazal Enclave Part-1, near Thokar No. 4, Jamia Nagar, New Delhi – 110025';
}
$phoneHref = 'tel:' . preg_replace('/\s+/', '', $phone);
$mapQuery = rawurlencode($address);
?>
<section class="contact-hero">
  <div class="container contact-hero-inner reveal">
    <p class="contact-kicker">We’re here to help</p>
    <h1>Contact <?= e($storeName) ?></h1>
    <p class="contact-lead">Orders, sizing, shipping or returns — message us and we’ll get back quickly.</p>
  </div>
</section>

<section class="contact-page">
  <div class="container contact-layout">
    <div class="contact-info stagger">
      <a class="contact-card" href="<?= e($phoneHref) ?>">
        <span class="contact-card-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M6.5 4h3l1.5 4-2 1.5a12 12 0 006 6L16.5 14l4 1.5v3A2 2 0 0118.5 20 14.5 14.5 0 014 5.5 2 2 0 016.5 4z"/></svg>
        </span>
        <span class="contact-card-body">
          <strong>Call us</strong>
          <span><?= e($phone) ?></span>
        </span>
      </a>

      <?php if ($waDigits !== ''): ?>
        <a class="contact-card contact-card--wa" href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener">
          <span class="contact-card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 00-7.8 13.5L3 21l4.7-1.2A9 9 0 1012 3zm0 2a7 7 0 110 14 7 7 0 01-3.5-.9l-.3-.2-2.8.7.7-2.7-.2-.3A7 7 0 0112 5z"/></svg>
          </span>
          <span class="contact-card-body">
            <strong>WhatsApp</strong>
            <span>Chat for fastest support</span>
          </span>
        </a>
      <?php endif; ?>

      <?php if ($email !== ''): ?>
        <a class="contact-card" href="mailto:<?= e($email) ?>">
          <span class="contact-card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 6h16v12H4z"/><path d="M4 7l8 6 8-6"/></svg>
          </span>
          <span class="contact-card-body">
            <strong>Email</strong>
            <span><?= e($email) ?></span>
          </span>
        </a>
      <?php endif; ?>

      <div class="contact-card contact-card--static">
        <span class="contact-card-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 21s7-5.2 7-11a7 7 0 10-14 0c0 5.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
        </span>
        <span class="contact-card-body">
          <strong>Visit / ship from</strong>
          <span><?= e($address) ?></span>
        </span>
      </div>

      <div class="contact-card contact-card--static">
        <span class="contact-card-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </span>
        <span class="contact-card-body">
          <strong>Support hours</strong>
          <span>Mon–Sat · 10:00 AM – 7:00 PM IST</span>
        </span>
      </div>

      <div class="contact-tips reveal">
        <h3>Quick tip</h3>
        <p>For order help, include your <strong>order number</strong> and registered phone/email — we reply faster.</p>
        <div class="contact-tip-links">
          <a href="<?= e(base_url('track-order')) ?>">Track order</a>
          <a href="<?= e(base_url('page/faq')) ?>">FAQs</a>
          <a href="<?= e(base_url('page/returns')) ?>">Returns</a>
        </div>
      </div>
    </div>

    <div class="contact-form-panel reveal">
      <div class="contact-form-head">
        <h2>Send a message</h2>
        <p>We usually respond within one business day.</p>
      </div>
      <form class="contact-form" method="post" action="<?= e(base_url('contact-send')) ?>">
        <?= csrf_field() ?>
        <label class="field">
          Name
          <input type="text" name="name" required maxlength="120" autocomplete="name" placeholder="Your full name">
        </label>
        <div class="contact-form-row">
          <label class="field">
            Email
            <input type="email" name="email" required maxlength="190" autocomplete="email" placeholder="you@email.com">
          </label>
          <label class="field">
            Phone
            <input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="+91 …">
          </label>
        </div>
        <label class="field">
          Topic
          <select name="topic">
            <option value="Order help">Order help</option>
            <option value="Sizing">Sizing</option>
            <option value="Shipping">Shipping</option>
            <option value="Returns">Returns / refund</option>
            <option value="Product question">Product question</option>
            <option value="Other">Other</option>
          </select>
        </label>
        <label class="field">
          Message
          <textarea name="message" required rows="5" maxlength="2000" placeholder="How can we help?"></textarea>
        </label>
        <button class="btn btn-block" type="submit">Send message</button>
        <p class="contact-form-note">By sending, you agree we may contact you about this enquiry.</p>
      </form>
    </div>
  </div>
</section>

<section class="contact-map reveal">
  <div class="container">
    <div class="contact-map-frame">
      <iframe
        title="Store location map"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        src="https://www.google.com/maps?q=<?= e($mapQuery) ?>&output=embed"
      ></iframe>
    </div>
  </div>
</section>
