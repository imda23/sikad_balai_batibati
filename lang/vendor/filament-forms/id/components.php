<?php

return [
    'select' => [
        'placeholder' => 'Pilih opsi',
        'required_description' => 'Pilih satu opsi.',
        'search_label' => 'Cari',
        'actions' => [
            'clear' => [
                'label' => 'Kosongkan pilihan',
            ],
            'remove_option' => [
                'label' => 'Hapus :label',
            ],
        ],
        'error_message' => 'Pilihan gagal dimuat. Silakan coba lagi.',
    ],
    'text_input' => [
        'actions' => [
            'hide_password' => [
                'label' => 'Sembunyikan password',
            ],
            'show_password' => [
                'label' => 'Tampilkan password',
            ],
        ],
    ],
    'date_time_picker' => [
        'month_select' => [
            'label' => 'Bulan',
        ],
        'year_input' => [
            'label' => 'Tahun',
        ],
        'hour_input' => [
            'label' => 'Jam',
        ],
        'minute_input' => [
            'label' => 'Menit',
        ],
        'second_input' => [
            'label' => 'Detik',
        ],
    ],
    'file_upload' => [
        'placeholder' => 'Belum ada berkas yang diunggah',
        'actions' => [
            'download' => [
                'label' => 'Unduh',
            ],
            'open' => [
                'label' => 'Buka di tab baru',
            ],
        ],
        'editor' => [
            'label' => 'Penyunting gambar',
        ],
    ],
    'js_field' => [
        'failed_to_load' => 'Kolom ini gagal dimuat. Muat ulang halaman untuk mencoba lagi.',
    ],
    'checkbox_list' => [
        'required_description' => 'Pilih minimal satu opsi.',
    ],
    'toggle_buttons' => [
        'required_description' => 'Pilih minimal satu opsi.',
    ],
    'repeater' => [
        'reordering' => [
            'item' => 'Butir',
            'position' => ':label, urutan :position dari :count',
            'moved' => ':label dipindah ke urutan :position dari :count',
        ],
        'columns' => [
            'actions' => [
                'label' => 'Tindakan',
            ],
            'reorder' => [
                'label' => 'Ubah urutan',
            ],
        ],
    ],
];
