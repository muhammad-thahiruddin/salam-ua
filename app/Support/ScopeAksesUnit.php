<?php

namespace App\Support;

use App\Enums\CakupanBukti;
use App\Models\Prodi;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;

class ScopeAksesUnit
{
    public static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function apakahAksesPenuh(?User $user = null): bool
    {
        $user ??= static::user();
        if (! $user) {
            return false;
        }

        if (Filament::getCurrentPanel()?->getId() === 'admin') {
            return true;
        }

        return $user->hasAnyRole(['super_admin', 'lpm', 'unit_data']);
    }

    /**
     * Membatasi query tabel Data Induk yang memiliki kolom prodi_id.
     */
    public static function terapkanPadaProdi(Builder $query, string $kolomProdi = 'prodi_id'): Builder
    {
        $user = static::user();
        if (! $user || static::apakahAksesPenuh($user)) {
            return $query;
        }

        if ($user->hasAnyRole(['dekan', 'upm']) && $user->unit_id) {
            $prodiIds = Prodi::where('unit_id', $user->unit_id)->pluck('id');

            return $query->whereIn($kolomProdi, $prodiIds);
        }

        if ($user->prodi_id) {
            return $query->where($kolomProdi, $user->prodi_id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Membatasi pilihan dropdown Prodi sesuai kewenangan user.
     */
    public static function opsiProdiQuery(Builder $query): Builder
    {
        $user = static::user();
        if (! $user || static::apakahAksesPenuh($user)) {
            return $query;
        }

        if ($user->hasAnyRole(['dekan', 'upm']) && $user->unit_id) {
            return $query->where('unit_id', $user->unit_id);
        }

        if ($user->prodi_id) {
            return $query->where('id', $user->prodi_id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Membatasi query DokumenBukti dengan tetap memperlihatkan bukti warisan universitas/fakultas.
     */
    public static function terapkanPadaBukti(Builder $query): Builder
    {
        $user = static::user();
        if (! $user || static::apakahAksesPenuh($user)) {
            return $query;
        }

        if ($user->hasAnyRole(['dekan', 'upm']) && $user->unit_id) {
            $prodiIds = Prodi::where('unit_id', $user->unit_id)->pluck('id');

            return $query->where(function (Builder $q) use ($user, $prodiIds): void {
                $q->where('cakupan', CakupanBukti::Universitas->value)
                    ->orWhere(function (Builder $q2) use ($user): void {
                        $q2->where('cakupan', CakupanBukti::Fakultas->value)
                            ->where('unit_id', $user->unit_id);
                    })
                    ->orWhereIn('prodi_id', $prodiIds);
            });
        }

        if ($user->prodi_id && $user->prodi) {
            return $query->berlakuUntukProdi($user->prodi);
        }

        return $query->whereRaw('1 = 0');
    }
}
