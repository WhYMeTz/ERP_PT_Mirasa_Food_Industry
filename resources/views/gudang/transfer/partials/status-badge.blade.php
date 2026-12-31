@php
    $statusTone = 'green';
    $statusLabel = 'Diterima';
    $subTone = 'green';
    $subLabel = 'Selesai';

    if ($row->isVoid() || $row->status_st === 'VOID') {
        $statusTone = 'red';
        $statusLabel = 'Dibatalkan';
        $subTone = 'red';
        $subLabel = 'Transaksi Batal';
    } elseif ($row->isInTransit() || $row->status_st === 'IN_TRANSIT') {
        $statusTone = 'amber';
        $statusLabel = 'Dalam Perjalanan';
        $subTone = 'amber';
        $subLabel = match ($row->tipe_transfer) {
            'PINJAMAN' => 'Menunggu Terima',
            'PENGEMBALIAN' => 'Pengembalian',
            default => 'Menunggu Konfirmasi',
        };
    } else {
        if ($row->tipe_transfer === 'PINJAMAN') {
            switch ($row->loan_status_st) {
                case 'DIPINJAMKAN':
                    $statusTone = 'amber';
                    $statusLabel = 'Dipinjamkan';
                    $subTone = 'green';
                    $subLabel = 'Diterima';
                    break;
                case 'DIKEMBALIKAN_SEBAGIAN':
                    $statusTone = 'blue';
                    $statusLabel = 'Kembali Sebagian';
                    $subTone = 'amber';
                    $subLabel = 'Sisa Pinjaman';
                    break;
                case 'DIKEMBALIKAN_LUNAS':
                    $statusTone = 'green';
                    $statusLabel = 'Kembali Lunas';
                    $subTone = 'green';
                    $subLabel = 'Selesai';
                    break;
                default:
                    $statusTone = 'green';
                    $statusLabel = 'Diterima';
                    $subTone = 'green';
                    $subLabel = 'Selesai';
                    break;
            }
        } elseif ($row->tipe_transfer === 'PENGEMBALIAN') {
            $statusTone = 'green';
            $statusLabel = 'Diterima';
            $subTone = 'green';
            $subLabel = 'Pengembalian Selesai';
        } else {
            $statusTone = 'green';
            $statusLabel = 'Diterima';
            $subTone = 'green';
            $subLabel = 'Selesai';
        }
    }
@endphp

<div class="trf-status-stack {{ !empty($alignLeft) ? 'trf-status-stack--left' : '' }}">
    <span class="trf-status-pill is-{{ $statusTone }}">
        <span class="trf-dot" aria-hidden="true"></span>
        <span>{{ $statusLabel }}</span>
    </span>
    <span class="trf-status-sub is-{{ $subTone }}">
        <span class="trf-dot" aria-hidden="true"></span>
        <span>{{ $subLabel }}</span>
    </span>
</div>
