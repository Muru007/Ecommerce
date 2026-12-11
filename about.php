<?php require 'lib.php';top('About Us | '.brandName());?>
<section class="wrap sec narrow"><span class="eb">About us</span><h1>Quality appliances, sourced for your home</h1><p><?=h(brandName())?> brings trusted home appliances and electronics to Nairobi at honest prices. Visit our showroom at <?=h(site('ct_addr')?:pickup())?>, or order online for delivery or in-store collection.</p><p>Our team is on hand<?=waOn()?' on WhatsApp and':''?> by phone to help you choose the right product.</p><a class="btn" href="/shop.php">Start shopping</a></section>
<?php bottom();
