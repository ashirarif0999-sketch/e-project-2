    </main>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo SITE_NAME; ?></h5>
                    <p>Beauty & Elegance at Your Doorstep</p>
                    <p><i class="fas fa-envelope"></i> info@jennystore.com</p>
                    <p><i class="fas fa-phone"></i> +1-234-567-8900</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/index.php" class="text-light">Home</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/customer/products.php" class="text-light">Products</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/admin/login.php" class="text-light">Admin Login</a></li>
                    </ul>
                </div>
            </div>
            <hr class="my-3">
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
