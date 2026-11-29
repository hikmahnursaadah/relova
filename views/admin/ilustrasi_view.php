<?php
/**
 * Ilustrasi hiasan halaman Admin (SVG datar, hanya dekorasi, disembunyikan dari pembaca layar).
 * Variabel: $nama ('tas' | 'pengguna' | 'kotak' | 'papan' | 'baju' | 'laporan')
 * Warna: navy #1E2B3B, biru laut #285570, pasir #E3DED7, batu #CBCAC7, putih.
 */
$bintang = static fn (float $x, float $y, float $r, string $warna = '#C9A882'): string =>
    '<path fill="' . $warna . '" d="M' . $x . ' ' . ($y - $r) . 'Q' . ($x + $r * .18) . ' ' . ($y - $r * .18) . ' ' . ($x + $r) . ' ' . $y
    . 'Q' . ($x + $r * .18) . ' ' . ($y + $r * .18) . ' ' . $x . ' ' . ($y + $r) . 'Q' . ($x - $r * .18) . ' ' . ($y + $r * .18) . ' ' . ($x - $r) . ' ' . $y
    . 'Q' . ($x - $r * .18) . ' ' . ($y - $r * .18) . ' ' . $x . ' ' . ($y - $r) . 'Z"/>';
?>
<svg class="ilustrasi ilustrasi--<?= e($nama) ?>" viewBox="0 0 240 200" aria-hidden="true" focusable="false">
  <ellipse cx="128" cy="186" rx="96" ry="10" fill="#1E2B3B" opacity=".08"/>
  <?php if ($nama === 'tas'): ?>
    <!-- Dua tas belanja, salah satunya berlogo R -->
    <path d="M52 70h78l8 112H44z" fill="#E3DED7"/>
    <path d="M70 72c0-30 42-30 42 0" fill="none" stroke="#9A9893" stroke-width="5" stroke-linecap="round"/>
    <path d="M104 86h96l10 100H94z" fill="#1E2B3B"/>
    <path d="M126 88c0-34 52-34 52 0" fill="none" stroke="#1E2B3B" stroke-width="6" stroke-linecap="round"/>
    <path d="M104 86h96l2 18H103z" fill="#285570" opacity=".55"/>
    <text x="152" y="160" text-anchor="middle" font-family="Georgia, serif" font-size="44" fill="#E3DED7">R</text>
    <?= $bintang(28, 40, 12) ?><?= $bintang(214, 34, 8, '#285570') ?><?= $bintang(222, 132, 6) ?>
  <?php elseif ($nama === 'pengguna'): ?>
    <!-- Dua orang -->
    <circle cx="96" cy="74" r="26" fill="#CBCAC7"/>
    <path d="M44 176c4-44 26-66 52-66s48 22 52 66z" fill="#CBCAC7"/>
    <circle cx="148" cy="62" r="30" fill="#9A9893"/>
    <path d="M90 176c4-52 30-76 58-76s54 24 58 76z" fill="#9A9893"/>
    <?= $bintang(34, 40, 10) ?><?= $bintang(214, 40, 7, '#285570') ?>
  <?php elseif ($nama === 'kotak'): ?>
    <!-- Kardus paket dengan penanda lokasi -->
    <path d="M40 92l78-28 78 28-78 30z" fill="#E7D3B5"/>
    <path d="M40 92v66l78 30v-66z" fill="#D9BE96"/>
    <path d="M196 92v66l-78 30v-66z" fill="#C9A882"/>
    <path d="M78 78l78 30v22l-14 5v-21L64 84z" fill="#F3E6D2"/>
    <rect x="140" y="146" width="34" height="20" rx="3" fill="#FFFFFF" opacity=".8" transform="rotate(-20 157 156)"/>
    <path d="M190 20c-14 0-24 10-24 23 0 17 24 39 24 39s24-22 24-39c0-13-10-23-24-23z" fill="#285570"/>
    <circle cx="190" cy="43" r="8" fill="#FFFFFF"/>
    <?= $bintang(30, 40, 9) ?>
  <?php elseif ($nama === 'papan'): ?>
    <!-- Papan klip dan jam -->
    <rect x="58" y="34" width="104" height="142" rx="12" fill="#FFFFFF" stroke="#1E2B3B" stroke-width="4"/>
    <rect x="86" y="24" width="48" height="20" rx="6" fill="#1E2B3B"/>
    <?php foreach ([66, 92, 118] as $y): ?>
      <rect x="74" y="<?= $y ?>" width="14" height="14" rx="3" fill="none" stroke="#285570" stroke-width="3"/>
      <path d="M77 <?= $y + 7 ?>l3 3 6-6" fill="none" stroke="#285570" stroke-width="3" stroke-linecap="round"/>
      <rect x="96" y="<?= $y + 4 ?>" width="52" height="6" rx="3" fill="#CBCAC7"/>
    <?php endforeach; ?>
    <circle cx="170" cy="144" r="34" fill="#FFFFFF" stroke="#1E2B3B" stroke-width="5"/>
    <path d="M170 124v22l14 8" fill="none" stroke="#1E2B3B" stroke-width="5" stroke-linecap="round"/>
    <?= $bintang(30, 50, 11) ?><?= $bintang(212, 60, 7, '#285570') ?>
  <?php elseif ($nama === 'baju'): ?>
    <!-- Kemeja di gantungan dan daun -->
    <path d="M150 22a8 8 0 1 1 8 8v8" fill="none" stroke="#1E2B3B" stroke-width="4" stroke-linecap="round"/>
    <path d="M158 38l-52 26h104z" fill="none" stroke="#1E2B3B" stroke-width="4" stroke-linejoin="round"/>
    <path d="M118 62l-34 20 12 30 14-8v76h96v-76l14 8 12-30-34-20c-6 12-18 18-40 18s-34-6-40-18z" fill="#3C5B7E"/>
    <path d="M158 80v100" stroke="#2D4766" stroke-width="3"/>
    <?php foreach ([100, 124, 148] as $y): ?><circle cx="158" cy="<?= $y ?>" r="3" fill="#E3DED7"/><?php endforeach; ?>
    <path d="M40 186c10-50 30-84 62-104-8 34-22 70-62 104z" fill="#1E2B3B"/>
    <path d="M40 186c22-34 42-62 58-98" fill="none" stroke="#3C5B7E" stroke-width="2"/>
    <?= $bintang(30, 40, 10) ?><?= $bintang(220, 40, 7, '#285570') ?>
  <?php else: ?>
    <!-- Laporan: map dokumen dan bendera -->
    <rect x="52" y="44" width="110" height="136" rx="10" fill="#FFFFFF" stroke="#1E2B3B" stroke-width="4"/>
    <?php foreach ([72, 92, 112, 132] as $y): ?><rect x="70" y="<?= $y ?>" width="<?= $y === 132 ? 44 : 74 ?>" height="7" rx="3.5" fill="#CBCAC7"/><?php endforeach; ?>
    <path d="M150 40v120" stroke="#1E2B3B" stroke-width="5" stroke-linecap="round"/>
    <path d="M152 44h56l-12 18 12 18h-56z" fill="#285570"/>
    <?= $bintang(30, 50, 11) ?><?= $bintang(214, 120, 7) ?>
  <?php endif; ?>
</svg>
