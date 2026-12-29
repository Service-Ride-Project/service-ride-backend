<?php

return [
    'confirmed' => ':attribute tidak sama dengan konfirmasinya.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'before' => ':attribute harus tanggal sebelum hari ini.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'enum' => ':attribute yang dipilih tidak valid.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',
    'min' => [
        'string' => ':attribute minimal :min karakter.',
    ],
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
    ],

    'attributes' => [
        'name' => 'Nama',
        'email' => 'Email',
        'password' => 'Kata sandi',
        'password_confirmation' => 'Konfirmasi kata sandi',
        'token' => 'Token',
        'gender' => 'Jenis kelamin',
        'date_of_birth' => 'Tanggal lahir',
    ],
];
