<?php

return [
    'actions' => [
        'filter' => [
            'label' => 'Saring',
        ],
        'column_manager' => [
            'label' => 'Pilih kolom',
        ],
        'reorder_record' => [
            'label' => 'Ubah urutan data :key',
        ],
        'move_record_up' => [
            'label' => 'Pindahkan :label ke atas',
        ],
        'move_record_down' => [
            'label' => 'Pindahkan :label ke bawah',
        ],
        'toggle_record_content' => [
            'label' => 'Buka atau tutup data :key',
        ],
    ],
    'filters' => [
        'actions' => [
            'apply' => [
                'label' => 'Terapkan penyaringan',
            ],
            'remove' => [
                'label' => 'Hapus penyaringan',
            ],
            'remove_all' => [
                'label' => 'Hapus semua penyaringan',
            ],
            'reset' => [
                'label' => 'Atur ulang penyaringan',
            ],
        ],
    ],
    'column_manager' => [
        'position' => 'Urutan :position dari :count.',
        'position_in_group' => 'Urutan :position dari :count dalam :group.',
        'reordered' => ':column dipindah ke urutan :position dari :count.',
        'reordered_deferred' => ':column dipindah ke urutan :position dari :count. Terapkan pilihan kolom untuk menyimpan perubahan.',
        'reordered_in_group' => ':column dipindah ke urutan :position dari :count dalam :group.',
        'reordered_in_group_deferred' => ':column dipindah ke urutan :position dari :count dalam :group. Terapkan pilihan kolom untuk menyimpan perubahan.',
        'actions' => [
            'move_up' => [
                'label' => 'Pindahkan :column ke atas',
            ],
            'move_down' => [
                'label' => 'Pindahkan :column ke bawah',
            ],
            'reorder' => [
                'label' => 'Ubah urutan kolom',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Menyimpan perubahan…',
            'saved' => 'Perubahan tersimpan.',
            'failure' => 'Penyimpanan belum dapat dipastikan. Muat ulang halaman sebelum mencoba lagi.',
            'unavailable' => 'Data ini sudah tidak dapat diubah.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Ya',
                'false' => 'Tidak',
            ],
        ],
    ],
    'loading' => 'Memuat…',
    'reordering' => [
        'position' => ':label, urutan :position dari :count',
        'moved' => ':label dipindah ke urutan :position dari :count',
    ],
    'result_count' => '{0} Tidak ada hasil|[1,*] :count hasil',
];
