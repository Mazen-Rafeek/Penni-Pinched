  </div>

  <!-- Footer -->
  <div id="site-footer">
    <div class="container">For a rainy day!</div>
  </div>

<?php // RUBRIC JAVASCRIPT: separate files for behaviors ?>
<?php if (isset($pageScripts)) { foreach ($pageScripts as $scriptPath) { ?>
  <script type="text/javascript" src="<?php echo escapeHtml($scriptPath); ?>"></script>
<?php } } ?>
</body>
</html>
