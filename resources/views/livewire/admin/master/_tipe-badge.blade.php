@php
$styles = [
    'universitas'   => 'background-color:#dbeafe;color:#1d4ed8;',
    'wakil_rektor'  => 'background-color:#ecfeff;color:#0e7490;',
    'fakultas'      => 'background-color:#ede9fe;color:#6d28d9;',
    'program_studi' => 'background-color:#dcfce7;color:#15803d;',
    'upt'           => 'background-color:#ffedd5;color:#c2410c;',
    'lembaga'       => 'background-color:#fef9c3;color:#a16207;',
    'unit_pendukung'=> 'background-color:#fae8ff;color:#a21caf;',
];
$labels = [
    'universitas'   => 'Universitas',
    'wakil_rektor'  => 'Wakil Rektor',
    'fakultas'      => 'Fakultas',
    'program_studi' => 'Program Studi',
    'upt'           => 'UPT',
    'lembaga'       => 'Lembaga',
    'unit_pendukung'=> 'Unit Pendukung',
];
@endphp
<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
      style="{{ $styles[$tipe] ?? 'background-color:#f1f5f9;color:#64748b;' }}">
    {{ $labels[$tipe] ?? $tipe }}
</span>
