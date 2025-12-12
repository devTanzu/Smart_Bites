<?php

function calculateDiscountedPrice($originalPrice, $discountType, $discountAmount) {
    if (!$discountAmount || $discountAmount <= 0) {
        return $originalPrice;
    }

    if ($discountType === 'percentage') {
        return $originalPrice * (1 - ($discountAmount / 100));
    } else if ($discountType === 'fixed') {
        return max(0, $originalPrice - $discountAmount);
    }

    return $originalPrice;
}

function formatDiscountText($discountType, $discountAmount) {
    if ($discountType === 'percentage') {
        return $discountAmount . '% OFF';
    } else if ($discountType === 'fixed') {
        return 'TK ' . number_format($discountAmount, 2) . ' OFF';
    }
    return '';
}