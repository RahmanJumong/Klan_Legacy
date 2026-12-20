<?php require 'includes/site.php'; $title='Terms'; $b=explode(',',S('delivery_bands')); $lim=explode(':',end($b))[0]; require 'includes/header.php'; ?>
<section class="text"><h1>Terms of ordering</h1>
<h2>Orders</h2><p>Prices are in Ugandan shillings. An order is accepted only when our staff confirm it. We may cancel an order if a dish is unavailable or we cannot find your payment, and we will tell you.</p>
<h2>Delivery</h2><p>The delivery fee is shown at checkout and is based on the estimated distance. We deliver up to <?= e($lim) ?> km from the restaurant. Beyond that, please choose pickup.</p>
<h2>Payment</h2><p>Pay cash on delivery or pickup, or pay to our MoMo merchant code and enter your transaction ID.</p>
<h2>Cancellations and refunds</h2><p>You can cancel online until we confirm your order. After that, please phone us. If you paid by MoMo and your order is cancelled, we will refund you. [Add how long refunds take.]</p>
<h2>Table bookings</h2><p>A booking request is confirmed when we phone or message you. [Add how long a table is held after the booking time.]</p></section>
<?php require 'includes/footer.php';
