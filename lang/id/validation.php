<?php

return [
    'required' => ':attribute wajib diisi.',
    'regex' => 'Format :attribute tidak valid.',
    'string' => ':attribute harus berupa teks.',
    'integer' => ':attribute harus berupa angka bulat.',
    'in' => ':attribute yang dipilih tidak valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'unique' => ':attribute sudah dipakai.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berformat: :values.',
    'uploaded' => ':attribute gagal diunggah.',
    'max' => [
        'numeric' => ':attribute maksimal :max.',
        'file' => ':attribute maksimal :max KB.',
        'string' => ':attribute maksimal :max karakter.',
        'array' => ':attribute maksimal :max item.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'file' => ':attribute minimal :min KB.',
        'string' => ':attribute minimal :min karakter.',
        'array' => ':attribute minimal :min item.',
    ],
    'password' => [
        'letters' => ':attribute harus memuat minimal satu huruf.',
        'numbers' => ':attribute harus memuat minimal satu angka.',
        'mixed' => ':attribute harus memuat huruf besar dan kecil.',
        'symbols' => ':attribute harus memuat minimal satu simbol.',
    ],
    'attributes' => [
        'name' => 'Nama', 'username' => 'Username', 'password' => 'Kata sandi', 'role' => 'Peran',
        'qty' => 'Jumlah', 'quantity' => 'Jumlah', 'min_stock' => 'Stok minimum', 'unit' => 'Satuan',
        'condition' => 'Kondisi', 'category_id' => 'Kategori', 'location_id' => 'Lokasi', 'photo' => 'Foto', 'notes' => 'Catatan',
    ],
];
