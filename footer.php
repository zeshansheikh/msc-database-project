<!-- Shared scripts at the bottom of every page -->

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
<script src="js/bootstrap.bundle.min.js"></script>

<?php
  // If login failed, open the popup once jQuery/Bootstrap are ready.
  if (!empty($login_error)):
?>
<script>
  jQuery(function ($) {
    $('#loginModal').modal('show');
  });
</script>
<?php endif; ?>

</body>
</html>
