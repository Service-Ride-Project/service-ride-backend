<?php

return [
    'failed' => 'The operation failed. Please try again.',
    'category' => [
        'retrieved' => 'Categories retrieved.',
        'created' => 'Category created.',
        'updated' => 'Category updated.',
        'deleted' => 'Category deleted.',
        'not_found' => 'Category not found.',
        'in_use' => 'This category still has products or sub-categories. Move or delete them first.',
        'unknown_parent' => 'The chosen parent category is not available to this business.',
        'name_taken' => 'This business already has a category with that name.',
    ],
    'product' => [
        'retrieved' => 'Products retrieved.',
        'created' => 'Product created.',
        'updated' => 'Product updated.',
        'deleted' => 'Product archived; it stays visible on past orders.',
        'not_found' => 'Product not found.',
        'unknown_category' => 'The chosen category does not exist for this business.',
        'unknown_option' => 'A variant references an option or value that this product does not have.',
        'sku_taken' => 'That product or variant SKU is already used.',
        'image_uploaded' => 'Picture uploaded.',
        'image_deleted' => 'Picture removed.',
        'image_not_found' => 'Picture not found on this product.',
    ],
    'variant' => [
        'retrieved' => 'Variants retrieved.',
        'created' => 'Variant added.',
        'updated' => 'Variant updated.',
        'deleted' => 'Variant removed.',
        'not_found' => 'Variant not found on this product.',
    ],
    'discount' => [
        'retrieved' => 'Discounts retrieved.',
        'created' => 'Discount created.',
        'updated' => 'Discount updated.',
        'deleted' => 'Discount deleted.',
        'not_found' => 'Discount not found.',
        'code_taken' => 'That discount code is already used.',
        'value_too_high' => 'A percentage discount cannot exceed 100.',
    ],
];
