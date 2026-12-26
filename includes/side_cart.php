<link rel="stylesheet" href="<?php echo e(getBasePath()); ?>assets/css/side-cart.css">
<div class="side-cart-backdrop" id="side-cart-backdrop" hidden></div>
<aside class="side-cart" id="side-cart" role="dialog" aria-modal="true" aria-label="Your cart" hidden>
    <div class="side-cart__header">
        <h3><i class="fa-solid fa-circle-check"></i> Added to cart</h3>
        <button type="button" class="navbar__icon-btn" id="side-cart-close" aria-label="Close cart">&times;</button>
    </div>
    <div class="side-cart__items" id="side-cart-items"></div>
    <div class="side-cart__footer">
        <div class="side-cart__total"><span>Total</span><strong id="side-cart-total"></strong></div>
        <a href="<?php echo e(getBasePath()); ?>customer/checkout.php" class="btn btn--primary btn--block">Checkout</a>
        <a href="<?php echo e(getBasePath()); ?>customer/cart.php" class="btn btn--outline btn--block">View cart</a>
    </div>
</aside>
<script src="<?php echo e(getBasePath()); ?>assets/js/side-cart.js"></script>
