<?php

namespace App\Http\Controllers;

use App\Models\UnitKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

/**
 * Pemilihan & pergantian KONTEKS UNIT AKTIF untuk pengguna multi-unit.
 * Konteks aktif disimpan di session 'active_unit_id' dan menentukan lingkup data
 * (MONEV, dokumen, temuan/RTL) — lihat User::activeUnitId()/accessibleUnitIds().
 */
class ContextController extends Controller
{
    /** Tetapkan konteks UNIT aktif (mode unit/pimpinan). */
    public function set(Request $request, UnitKerja $unit)
    {
        $user = auth()->user();
        abort_unless(in_array((int) $unit->id, $user->allUnitIds(), true), 403);

        $sebelum = Session::get('active_unit_id');
        $modeSebelum = Session::get('active_mode');
        Session::put('active_mode', 'unit');
        Session::put('active_unit_id', (int) $unit->id);

        // Catat pergantian konteks unit (bila benar-benar berpindah).
        if ((int) $sebelum !== (int) $unit->id || $modeSebelum !== 'unit') {
            activity('konteks')->causedBy($user)->event('ganti_unit')
                ->withProperties(['unit_id' => $unit->id, 'unit' => $unit->nama_unit, 'dari_unit_id' => $sebelum])
                ->log('Ganti konteks ke ' . $unit->nama_unit);
        }

        // Lanjut ke tautan tujuan semula (mis. dari email undangan RTM) bila ada, sebelum
        // sempat dialihkan ke halaman pilih konteks ini.
        return redirect()->intended(route('dashboard'));
    }

    /** Tetapkan konteks AUDITOR (mode audit) → ke dashboard auditor. */
    public function setAuditor()
    {
        $user = auth()->user();
        abort_unless($user->isAuditor(), 403);

        $modeSebelum = Session::get('active_mode');
        Session::put('active_mode', 'auditor');

        if ($modeSebelum !== 'auditor') {
            activity('konteks')->causedBy($user)->event('mode_auditor')
                ->log('Beralih ke mode Auditor');
        }

        // Landing ke DASHBOARD auditor (bukan langsung jadwal audit) — kecuali ada tautan
        // tujuan semula yang tertunda (mis. dari email undangan RTM).
        return redirect()->intended(route('dashboard'));
    }
}
