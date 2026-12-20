        </main>
    </div>
</div>
<script src="assets/vendor/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/lucide.min.js"></script>
<script src="assets/vendor/dataTables.min.js"></script>
<script src="assets/vendor/dataTables.bootstrap5.min.js"></script>
<script src="assets/js/app.js"></script>
<?php foreach ($pageScripts ?? [] as $script): ?>
<script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
