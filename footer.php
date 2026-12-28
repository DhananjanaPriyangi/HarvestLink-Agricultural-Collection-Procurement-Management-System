</main>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
<?php
// Pages can add their own script: $pageScripts = ['/assets/js/intake.js'];
foreach (($pageScripts ?? []) as $src): ?>
<script src="<?= e(url($src)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
