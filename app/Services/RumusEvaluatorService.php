<?php

namespace App\Services;

use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

class RumusEvaluatorService
{
    private ExpressionLanguage $engine;

    public function __construct()
    {
        $this->engine = new ExpressionLanguage();
    }

    /**
     * Mengevaluasi ekspresi matematika/kondisional aman terhadap variabel metrik Snapshot TS.
     *
     * @param  array<string, mixed>  $variabel
     */
    public function evaluasiSkor(string $rumus, array $variabel): ?float
    {
        $rumus = trim($rumus);
        if ($rumus === '') {
            return null;
        }

        // Ambil hanya variabel skalar numerik/boolean agar ekspresi aman dan bersih
        $konteks = [];
        foreach ($variabel as $k => $v) {
            if (is_int($v) || is_float($v) || is_bool($v) || is_string($v)) {
                $konteks[$k] = $v;
            }
        }

        try {
            $hasil = $this->engine->evaluate($rumus, $konteks);
            if (! is_numeric($hasil)) {
                return null;
            }

            $nilai = round((float) $hasil, 2);

            return max(0.0, min(4.0, $nilai));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Mengevaluasi ekspresi boolean untuk aturan penentuan peringkat akreditasi.
     *
     * @param  array<string, mixed>  $variabel
     */
    public function evaluasiKondisi(string $ekspresi, array $variabel): bool
    {
        $ekspresi = trim($ekspresi);
        if ($ekspresi === '' || strtolower($ekspresi) === 'lainnya' || strtolower($ekspresi) === 'true') {
            return true;
        }

        try {
            return (bool) $this->engine->evaluate($ekspresi, $variabel);
        } catch (\Throwable) {
            return false;
        }
    }
}
