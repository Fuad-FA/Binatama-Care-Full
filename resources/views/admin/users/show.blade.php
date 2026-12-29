@extends('layouts.app')

@section('title', 'Detail Staf')
@section('page-title', 'Detail Akun Staf')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-10">

<div class="card border-0 shadow-sm" style="border-radius:12px;">
    <div class="card-header fw-bold text-white py-3 d-flex justify-content-between align-items-center"
         style="background:var(--biru-tua);border-radius:12px 12px 0 0;">
        <span><i class="bi bi-person-badge-fill me-2"></i> Detail Akun</span>
        <a href="{{ route('admin.users.edit', $user) }}"
           class="btn btn-sm btn-warning fw-semibold">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
    </div>

    <div class="card-body p-4">
        {{-- Avatar besar --}}
        <div class="text-center mb-4">
            <div style="width:80px;height:80px;border-radius:50%;
                        background:{{ $user->role === 'guru' ? '#e8f5e9' : '#e3f2fd' }};
                        display:flex;align-items:center;justify-content:center;
                        font-size:32px;font-weight:700;margin:0 auto 12px;
                        color:{{ $user->role === 'guru' ? '#2E7D32' : '#1565C0' }};">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
            <span class="badge px-3 py-2
                {{ $user->role === 'guru' ? 'bg-success' : 'bg-primary' }} fs-6">
                {{ ucfirst($user->role) }}
            </span>
        </div>

        {{-- Info detail --}}
        <table class="table table-borderless" style="font-size:14px;">
            <tr>
                <td class="text-muted fw-semibold" style="width:40%;">Username</td>
                <td>
                    <code style="background:#f0f4f8;padding:3px 10px;border-radius:4px;">
                        {{ $user->username }}
                    </code>
                </td>
            </tr>
            <tr>
                <td class="text-muted fw-semibold">Email</td>
                <td>{{ $user->email ?? '-' }}</td>
            </tr>
            <tr>
                <td class="text-muted fw-semibold">Jabatan / Kelas</td>
                <td>{{ $user->jabatan ?? '-' }}</td>
            </tr>
            @if($user->role === 'siswa')
            <tr>
                <td class="text-muted fw-semibold">Barcode QR</td>
                <td>
                    <code style="background:#fff3e0;padding:3px 10px;border-radius:4px;color:#E65100;">
                        {{ $user->barcode ?? '-' }}
                    </code>
                </td>
            </tr>
            @endif
            <tr>
                <td class="text-muted fw-semibold">Status Akun</td>
                <td>
                    @if($user->is_active)
                        <span class="badge bg-success">Aktif</span>
                    @else
                        <span class="badge bg-danger">Nonaktif</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="text-muted fw-semibold">Status Password</td>
                <td>
                    @if($user->must_change_password)
                        <span class="badge bg-warning text-dark">Harus Ganti Password</span>
                    @else
                        <span class="badge bg-success">Normal</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="text-muted fw-semibold">Login Terakhir</td>
                <td>{{ $user->last_login ? $user->last_login->format('d M Y, H:i') : 'Belum pernah login' }}</td>
            </tr>
            <tr>
                <td class="text-muted fw-semibold">Dibuat</td>
                <td>{{ $user->created_at->format('d M Y, H:i') }}</td>
            </tr>
        </table>

        {{-- Aksi --}}
        <div class="d-flex gap-2 mt-3">
            <form action="{{ route('admin.users.toggle-active', $user) }}" method="POST">
                @csrf
                <button type="submit"
                        class="btn {{ $user->is_active ? 'btn-warning' : 'btn-success' }}"
                        onclick="return confirm('{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                    <i class="bi bi-{{ $user->is_active ? 'pause-circle' : 'play-circle' }} me-1"></i>
                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>
            <form action="{{ route('admin.users.reset-password', $user) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-secondary"
                        onclick="return confirm('Reset password ke default?')">
                    <i class="bi bi-key me-1"></i> Reset Password
                </button>
            </form>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary ms-auto">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
</div>

{{-- Riwayat Transaksi --}}
<div class="card border-0 shadow-sm mt-4" style="border-radius:12px;">
    <div class="card-header fw-bold py-3" style="background:#f8f9fa;border-radius:12px 12px 0 0;">
        <i class="bi bi-receipt me-2"></i> Riwayat Transaksi
        <span class="text-muted fw-normal" style="font-size:13px;">
            (Total {{ $transactions->total() }} transaksi)
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:#f8f9fa;">
                <tr>
                    <th class="ps-4" style="font-size:12px;color:#888;font-weight:600;">NO. TRANSAKSI</th>
                    <th style="font-size:12px;color:#888;font-weight:600;">PASIEN</th>
                    <th style="font-size:12px;color:#888;font-weight:600;">ITEM</th>
                    <th style="font-size:12px;color:#888;font-weight:600;">TOTAL</th>
                    <th style="font-size:12px;color:#888;font-weight:600;">TANGGAL</th>
                    <th style="font-size:12px;color:#888;font-weight:600;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $trx)
                <tr>
                    <td class="ps-4">
                        <code style="background:#f0f4f8;padding:3px 8px;border-radius:4px;font-size:12px;">
                            {{ $trx->no_transaksi }}
                        </code>
                    </td>
                    <td>
                        <div class="fw-semibold" style="font-size:14px;">
                            {{ $trx->patient->nama }}
                        </div>
                        <div style="font-size:11px;color:#888;">
                            {{ $trx->patient->no_rm }}
                        </div>
                    </td>
                    <td>
                        <span class="badge"
                              style="background:#e3f2fd;color:var(--biru-tua);">
                            {{ $trx->items->count() }} item
                        </span>
                    </td>
                    <td class="fw-bold" style="color:var(--hijau);">
                        {{ $trx->totalFormatted() }}
                        @if($trx->diskon > 0)
                            <div style="font-size:11px;color:var(--orange);">
                                Diskon: Rp {{ number_format($trx->diskon, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td style="font-size:13px;color:#888;">
                        {{ $trx->created_at->format('d M Y, H:i') }}
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('staff.transactions.show', $trx) }}"
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('staff.transactions.nota', $trx) }}"
                               target="_blank"
                               class="btn btn-sm btn-outline-success" title="Cetak Nota">
                                <i class="bi bi-printer"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-receipt fs-1 d-block mb-2 opacity-25"></i>
                        Belum ada transaksi.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $transactions->links() }}
        </div>
    @endif
</div>

</div>
</div>
@endsection