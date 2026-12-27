<?php

return [
    'failed' => 'Aksi gagal. Silakan coba lagi.',
    'category' => [
        'retrieved' => 'Kategori berhasil diambil.',
        'created' => 'Kategori berhasil dibuat.',
        'updated' => 'Kategori berhasil diperbarui.',
        'deleted' => 'Kategori berhasil dihapus.',
        'not_found' => 'Kategori tidak ditemukan.',
        'in_use' => 'Kategori ini masih dipakai produk atau memiliki sub-kategori. Pindahkan atau hapus terlebih dahulu.',
        'unknown_parent' => 'Kategori induk yang dipilih tidak tersedia untuk bisnis ini.',
        'name_taken' => 'Bisnis ini sudah memiliki kategori dengan nama tersebut.',
    ],
    'product' => [
        'retrieved' => 'Produk berhasil diambil.',
        'created' => 'Produk berhasil dibuat.',
        'updated' => 'Produk berhasil diperbarui.',
        'deleted' => 'Produk diarsipkan; tetap terlihat pada riwayat pesanan.',
        'not_found' => 'Produk tidak ditemukan.',
        'unknown_category' => 'Kategori yang dipilih tidak tersedia untuk bisnis ini.',
        'unknown_option' => 'Ada varian yang merujuk opsi atau nilai yang tidak dimiliki produk ini.',
        'sku_taken' => 'SKU produk atau varian tersebut sudah dipakai.',
        'image_uploaded' => 'Foto berhasil diunggah.',
        'image_deleted' => 'Foto berhasil dihapus.',
        'image_not_found' => 'Foto tidak ditemukan pada produk ini.',
    ],
    'variant' => [
        'retrieved' => 'Varian berhasil diambil.',
        'created' => 'Varian berhasil ditambahkan.',
        'updated' => 'Varian berhasil diperbarui.',
        'deleted' => 'Varian berhasil dihapus.',
        'not_found' => 'Varian tidak ditemukan pada produk ini.',
    ],
    'discount' => [
        'retrieved' => 'Diskon berhasil diambil.',
        'created' => 'Diskon berhasil dibuat.',
        'updated' => 'Diskon berhasil diperbarui.',
        'deleted' => 'Diskon berhasil dihapus.',
        'not_found' => 'Diskon tidak ditemukan.',
        'code_taken' => 'Kode diskon tersebut sudah dipakai.',
        'value_too_high' => 'Nilai diskon persen tidak boleh lebih dari 100.',
    ],
];
