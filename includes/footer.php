<?php 
// Shop footer. Every shop page includes this last. 
// ?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="footer-brand">Librarium</p>
            <p>An online bookstore by BSIT 3-1 Group 2, PUP Biñan.</p>
        </div>
        <div>
            <p class="footer-title">Shop</p>
            <a href="<?php echo BASE_URL; ?>/shop.php">All books</a>
            <a href="<?php echo BASE_URL; ?>/shop.php">Categories</a>
            <a href="<?php echo BASE_URL; ?>/shop.php?sort=newest">New arrivals</a>
        </div>
        <div>
            <p class="footer-title">My account</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?php echo BASE_URL; ?>/my-account.php">My account</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php">Log in or register</a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/cart.php">Cart</a>
            <a href="<?php echo BASE_URL; ?>/my-orders.php">My Orders</a>
        </div>
        <div>
            <p class="footer-title">Payment</p>
            <p>Cash on delivery<br>Store pickup</p>
        </div>
    </div>
    <p class="footer-note">School project for Web Development and Database Administration. No real payments.</p>
</footer>

<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
