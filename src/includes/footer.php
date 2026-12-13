<?php
// =====================================================
// footer.php — Shared HTML Footer
// =====================================================
// Include this at the bottom of every page.
// =====================================================
?>

<!-- ==================== FOOTER ==================== -->
<footer class="max-w-7xl mx-auto px-4 py-6 text-center text-gray-400 text-sm">
    Aquaculture Water Monitoring System &copy; <?php echo date('Y'); ?>
</footer>

<!-- Custom JavaScript -->
<script src="assets/js/script.js"></script>

<?php if (!empty($extra_js)): ?>
    <!-- Page-specific JavaScript -->
    <?php echo $extra_js; ?>
<?php endif; ?>

</body>

</html>