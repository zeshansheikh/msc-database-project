<?php
// Registration page (Patina-style auth layout).
$is_auth_page = true;
include_once("header.php");
?>

<div class="auth-page">
  <div class="auth-layout">
    <aside class="auth-aside" aria-hidden="true">
      <div class="auth-aside-inner">
        <p class="auth-aside-kicker">Group 22 Auctions</p>
        <h2 class="auth-aside-title">Start buying or selling in minutes</h2>
        <p class="auth-aside-copy">
          Create an account to join live auctions. Choose buyer, seller, or both —
          you can always use the features that match your role.
        </p>
        <ul class="auth-aside-points">
          <li>List items with photos and reserves</li>
          <li>Bid anonymously on open auctions</li>
          <li>Get notified when you are outbid</li>
        </ul>
      </div>
    </aside>

    <div class="auth-main">
      <div class="auth-panel auth-panel-elevated">
        <p class="auth-eyebrow">New here</p>
        <h1 class="auth-title">Create an account</h1>
        <p class="auth-lead">Join Group 22 Auctions to bid on items or list your own for sale.</p>

        <form method="POST" action="process_registration.php" class="auth-form">
          <div class="form-group">
            <label for="accountType">Registering as</label>
            <select class="form-control form-control-lg" id="accountType" name="accountType" required>
              <option value="buyer" selected>Buyer</option>
              <option value="seller">Seller</option>
              <option value="both">Buyer and seller</option>
            </select>
            <small class="form-text text-muted"><span class="text-danger">* Required.</span> Buyer, seller, or both.</small>
          </div>

          <div class="form-group">
            <label for="regEmail">Email</label>
            <input type="email" class="form-control form-control-lg" id="regEmail" name="email" placeholder="you@example.com" required autocomplete="email">
            <small class="form-text text-muted"><span class="text-danger">* Required.</span></small>
          </div>

          <div class="form-group">
            <label for="regPassword">Password</label>
            <input type="password" class="form-control form-control-lg" id="regPassword" name="password" placeholder="At least 8 characters" minlength="8" required autocomplete="new-password">
            <small class="form-text text-muted"><span class="text-danger">* Required.</span> At least 8 characters.</small>
          </div>

          <div class="form-group">
            <label for="passwordConfirmation">Repeat password</label>
            <input type="password" class="form-control form-control-lg" id="passwordConfirmation" name="passwordConfirmation" placeholder="Enter password again" required autocomplete="new-password">
            <small class="form-text text-muted"><span class="text-danger">* Required.</span></small>
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block">Create account</button>
        </form>

        <div class="auth-switch">
          Already have an account? <a href="login.php">Log in</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include_once("footer.php"); ?>
