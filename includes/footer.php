<?php
/**
 * Public footer include.
 */

require_once __DIR__ . '/functions.php';

$siteName = getSetting('site_name', APP_NAME);
$siteEmail = getSetting('site_email', '');
$sitePhone = getSetting('site_phone', '');
?>
<footer class="site-footer">
  <!-- Newsletter -->
  <section class="newsletter" aria-label="Newsletter">
    <div class="container newsletter-inner">
      <div>
        <h3>Join <?php echo e($siteName); ?> Newsletter</h3>
        <p>Get exclusive deals, early access to sales and new arrivals.</p>
      </div>
      <form class="newsletter-form" action="<?php echo e(url('index.php')); ?>" method="post">
        <?php echo csrfField(); ?>
        <input type="email" name="newsletter_email" placeholder="Enter your email address" aria-label="Email address" required>
        <button type="submit" class="btn btn-primary" name="newsletter_submit" value="1">Subscribe</button>
      </form>
    </div>
  </section>

  <!-- Main footer -->
  <div class="footer-main">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col footer-about">
          <div class="logo">
            <a href="<?php echo e(url('index.php')); ?>" aria-label="<?php echo e($siteName); ?> home">
              <span class="logo-mark">B</span>
              <span style="color:#fff;font-weight:800;font-size:22px;"><?php echo e($siteName); ?></span>
            </a>
          </div>
          <p><?php echo e(getSetting('site_tagline', '')); ?></p>
          <?php if ($sitePhone): ?><p class="mb-1"><a href="tel:<?php echo e($sitePhone); ?>" style="color:#cfcfcf;"><?php echo bzIcon('phone'); ?> <?php echo e($sitePhone); ?></a></p><?php endif; ?>
          <?php if ($siteEmail): ?><p class="mb-1"><a href="mailto:<?php echo e($siteEmail); ?>" style="color:#cfcfcf;"><?php echo bzIcon('mail'); ?> <?php echo e($siteEmail); ?></a></p><?php endif; ?>
          <div class="footer-social">
            <a href="#" aria-label="Facebook"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
            <a href="#" aria-label="Instagram"><svg viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="2" width="20" height="20" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1"/></svg></a>
            <a href="#" aria-label="Twitter"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M23 3a10.9 10.9 0 0 1-3.14 1.53 4.48 4.48 0 0 0-7.86 3v1A10.66 10.66 0 0 1 3 4s-4 9 5 13a11.64 11.64 0 0 1-7 2c9 5 20 0 20-11.5a4.5 4.5 0 0 0-.08-.83A7.72 7.72 0 0 0 23 3z"/></svg></a>
            <a href="#" aria-label="YouTube"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/></svg></a>
          </div>
        </div>

        <div class="footer-col">
          <h4>Customer Care</h4>
          <ul>
            <li><a href="<?php echo e(url('help.php')); ?>" class="no-route-check">Help Center</a></li>
            <li><a href="<?php echo e(url('help.php')); ?>" class="no-route-check">Contact Us</a></li>
            <li><a href="<?php echo e(url('help.php')); ?>" class="no-route-check">Returns</a></li>
            <li><a href="<?php echo e(url('help.php')); ?>" class="no-route-check">Shipping Info</a></li>
            <li><a href="<?php echo e(url('help.php')); ?>" class="no-route-check">Payment Options</a></li>
            <li><a href="<?php echo e(url('login.php')); ?>">Track Order</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>About Us</h4>
          <ul>
            <li><a href="<?php echo e(url('help.php')); ?>" class="no-route-check">About <?php echo e($siteName); ?></a></li>
            <li><a href="#" class="no-route-check">Careers</a></li>
            <li><a href="#" class="no-route-check">Terms &amp; Conditions</a></li>
            <li><a href="#" class="no-route-check">Privacy Policy</a></li>
            <li><a href="#" class="no-route-check">Seller Policy</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Shopping</h4>
          <ul>
            <li><a href="<?php echo e(url('categories.php')); ?>">Categories</a></li>
            <li><a href="<?php echo e(url('deals.php')); ?>">Deals</a></li>
            <li><a href="<?php echo e(url('best-selling.php')); ?>">Best Sellers</a></li>
            <li><a href="<?php echo e(url('new-arrivals.php')); ?>">New Arrivals</a></li>
            <li><a href="<?php echo e(url('flash-sale.php')); ?>">Flash Sale</a></li>
            <li><a href="<?php echo e(url('recommended.php')); ?>">Recommended</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Payment &amp; Apps</h4>
          <ul>
            <li>Safe online payments</li>
            <li>Cash on delivery available</li>
            <li>Bank transfer supported</li>
          </ul>
          <div class="pay-icons" style="margin-top:10px;">
            <span class="pay-icon">VISA</span>
            <span class="pay-icon">MasterCard</span>
            <span class="pay-icon">bKash</span>
            <span class="pay-icon">Nagad</span>
            <span class="pay-icon">COD</span>
            <span class="pay-icon">Bank</span>
          </div>
          <div class="footer-social" style="margin-top:12px;">
            <a href="#" aria-label="Download on Google Play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 20.5V3.5c0-.3.2-.7.5-.8l9.2 9.3-9.2 9.3c-.3-.1-.5-.5-.5-.8zm11.2-6.8l2.7 2.7-10.2 5.9c-.3.2-.6.1-.8-.1l8.3-8.5zm3.2-3.2l3.3 1.9c1 .6 1 1.7 0 2.3l-3.3 1.9-3.1-3.1 3.1-3zm-3.2-3.2l-8.3-8.5c.2-.2.5-.3.8-.1l10.2 5.9-2.7 2.7z"/></svg></a>
            <a href="#" aria-label="Download on the App Store"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.05 20.28c-.98.95-2.05.8-3.08.35-1.09-.46-2.09-.48-3.24 0-1.44.62-2.2.44-3.06-.35C2.79 15.25 3.51 7.59 9.05 7.31c1.35.07 2.29.74 3.08.8 1.18-.24 2.31-.93 3.57-.84 1.51.12 2.65.72 3.4 1.8-3.12 1.87-2.38 5.98.48 7.13-.57 1.5-1.31 2.99-2.53 4.08zM12.03 7.25c-.15-2.23 1.66-4.07 3.74-4.25.29 2.58-2.34 4.5-3.74 4.25z"/></svg></a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- SEO content footer -->
  <div class="footer-seo">
    <div class="container">
      <h4>Explore <?php echo e($siteName); ?></h4>
      <div class="seo-link-columns">
        <ul>
          <li><a href="<?php echo e(url('category.php?id=1')); ?>">Smartphones &amp; Mobiles</a></li>
          <li><a href="<?php echo e(url('category.php?id=11')); ?>">Feature Phones</a></li>
          <li><a href="<?php echo e(url('category.php?id=12')); ?>">Laptops</a></li>
          <li><a href="<?php echo e(url('category.php?id=12')); ?>">Computer Accessories</a></li>
          <li><a href="<?php echo e(url('category.php?id=13')); ?>">Headphones &amp; Earbuds</a></li>
          <li><a href="<?php echo e(url('category.php?id=13')); ?>">Smart Watches</a></li>
        </ul>
        <ul>
          <li><a href="<?php echo e(url('category.php?id=14')); ?>">Men&apos;s Fashion</a></li>
          <li><a href="<?php echo e(url('category.php?id=15')); ?>">Women&apos;s Fashion</a></li>
          <li><a href="<?php echo e(url('category.php?id=17')); ?>">Furniture</a></li>
          <li><a href="<?php echo e(url('category.php?id=18')); ?>">Home Appliances</a></li>
          <li><a href="<?php echo e(url('category.php?id=19')); ?>">Beauty &amp; Care</a></li>
          <li><a href="<?php echo e(url('category.php?id=20')); ?>">Fitness &amp; Sports</a></li>
        </ul>
        <ul>
          <li><a href="<?php echo e(url('category.php?id=21')); ?>">Toys &amp; Games</a></li>
          <li><a href="<?php echo e(url('category.php?id=22')); ?>">Grocery &amp; Snacks</a></li>
          <li><a href="<?php echo e(url('category.php?id=23')); ?>">Automotive</a></li>
          <li><a href="<?php echo e(url('category.php?id=24')); ?>">Books &amp; Stationery</a></li>
          <li><a href="<?php echo e(url('category.php?id=10')); ?>">Baby Products</a></li>
          <li><a href="<?php echo e(url('categories.php')); ?>">All Categories</a></li>
        </ul>
        <ul>
          <li><a href="<?php echo e(url('flash-sale.php')); ?>">Today&apos;s Flash Sale</a></li>
          <li><a href="<?php echo e(url('deals.php')); ?>">Top Deals</a></li>
          <li><a href="<?php echo e(url('new-arrivals.php')); ?>">New Arrivals</a></li>
          <li><a href="<?php echo e(url('best-selling.php')); ?>">Best Sellers</a></li>
          <li><a href="<?php echo e(url('recommended.php')); ?>">Recommended for You</a></li>
          <li><a href="<?php echo e(url('search.php')); ?>">Search Products</a></li>
        </ul>
      </div>
      <p style="color:#9e9e9e;font-size:12px;margin-top:18px;"><?php echo e($siteName); ?> is a fictional online marketplace created for demonstration. All product names and descriptions are original placeholders.</p>
    </div>
  </div>

  <!-- Bottom bar -->
  <div class="footer-bottom">
    <div class="container footer-bottom-inner">
      <span>&copy; <?php echo date('Y'); ?> <?php echo e($siteName); ?>. All rights reserved.</span>
      <div class="pay-icons">
        <span class="pay-icon">VISA</span>
        <span class="pay-icon">MasterCard</span>
        <span class="pay-icon">UPI</span>
        <span class="pay-icon">Bank</span>
        <span class="pay-icon">COD</span>
      </div>
    </div>
  </div>
</footer>

<!-- Mobile search -->
<script>window.bzBaseUrl = <?php echo json_encode(BASE_URL); ?>;</script>
<script src="<?php echo e(BASE_URL . '/assets/js/main.js'); ?>" defer></script>
<script src="<?php echo e(BASE_URL . '/assets/js/cart.js'); ?>" defer></script>
</body>
</html>