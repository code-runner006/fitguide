<?php
// Closes whatever header.php opened.
if ($layout === "app"): ?>
        </main>
    </div>
</div>
<?php elseif ($layout === "public"): ?>
<footer class="pub-footer">
    <div class="inner">
        <a class="brand" href="index.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
        <p>Built by Umer Farooq Afridi (BCSF24M017) as a Web Technologies semester project.</p>
    </div>
</footer>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
<?php foreach (($pageScripts ?? []) as $script): ?>
<script src="assets/js/<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>