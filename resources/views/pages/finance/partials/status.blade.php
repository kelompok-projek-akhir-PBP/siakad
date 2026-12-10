@php
    $labels = ['draft' => 'Draf', 'processing' => 'Diproses', 'published' => 'Terbit', 'unpaid' => 'Belum Lunas', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan', 'creating' => 'Membuat Checkout', 'pending' => 'Menunggu Pembayaran', 'succeeded' => 'Berhasil', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa', 'review' => 'Perlu Pemeriksaan'];
@endphp
<x-ui.badge :variant="in_array($status, ['paid', 'succeeded', 'published']) ? 'success' : (in_array($status, ['review', 'failed', 'cancelled']) ? 'danger' : 'neutral')">{{ $labels[$status] ?? $status }}</x-ui.badge>
