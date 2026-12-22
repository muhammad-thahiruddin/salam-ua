<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $survei->judul }} — SIMUTU-UA</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; color: #111827; margin: 0; padding: 16px; }
        .wrap { max-width: 720px; margin: 0 auto; }
        .card { background: #fff; border-radius: 12px; padding: 22px; border: 1px solid #e5e7eb; margin-bottom: 16px; }
        .notice { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 16px; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 10px; margin-bottom: 14px; font-size: 13px; }
        label.lbl { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; }
        input[type=text], input[type=number], select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; }
        .q-box { padding: 14px 0; border-top: 1px solid #f3f4f6; }
        .likert { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
        .likert label { flex: 1; min-width: 110px; border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 10px; font-size: 13px; cursor: pointer; text-align: center; }
        .btn { background: #059669; color: #fff; border: 0; padding: 12px 22px; border-radius: 10px; font-weight: 700; font-size: 15px; cursor: pointer; width: 100%; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div style="font-size:12px; font-weight:700; color:#059669;">SIMUTU-UA · {{ $survei->jenis->getLabel() }}</div>
        <h1 style="margin:6px 0 8px; font-size:21px;">{{ $survei->judul }}</h1>
        <p style="margin:0; font-size:14px; color:#4b5563;">{{ $survei->deskripsi }}</p>
    </div>

    <div class="notice">
        <strong>Jaminan Anonimitas:</strong> NIM/NIDN/Email Anda hanya dicatat di tabel partisipasi untuk mencegah pengisian ganda dan menghasilkan bukti QR syarat SIAKAD. Isi jawaban disimpan terpisah tanpa tautan identitas.
    </div>

    @if ($errors->any())
        <div class="err">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $survei->sedangDibuka())
        <div class="card">Survei ini sedang ditutup.</div>
    @else
        <form method="POST" action="{{ route('survei.kirim', $survei->slug) }}">
            @csrf
            <div class="card">
                <div style="margin-bottom: 14px;">
                    <label class="lbl" for="kode_responden">NIM / NIDN / Email Responden *</label>
                    <input type="text" id="kode_responden" name="kode_responden" value="{{ old('kode_responden') }}" required placeholder="Contoh: 202301001 atau nama@instansi.id">
                </div>
                <div style="margin-bottom: 14px;">
                    <label class="lbl" for="prodi_id">Program Studi Terkait</label>
                    <select id="prodi_id" name="prodi_id">
                        <option value="">— Pilih Program Studi —</option>
                        @foreach ($prodis as $pr)
                            <option value="{{ $pr->id }}" @selected(old('prodi_id', $survei->prodi_id) == $pr->id)>{{ $pr->kode }} — {{ $pr->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="lbl" for="konteks_kelompok">Konteks (Opsional: Nama Mata Kuliah/Dosen untuk EDOM, atau Tahun Lulus)</label>
                    <input type="text" id="konteks_kelompok" name="konteks_kelompok" value="{{ old('konteks_kelompok') }}" placeholder="Contoh: Pemrograman Web - Ahmad Fauzi">
                </div>
            </div>

            <div class="card">
                @foreach ($survei->pertanyaan as $idx => $p)
                    <div class="q-box">
                        <div style="font-size:11px; color:#059669; font-weight:700;">{{ $p->kode }} · {{ $p->dimensi }}</div>
                        <label class="lbl">{{ $idx + 1 }}. {{ $p->teks }} @if($p->wajib)*@endif</label>

                        @if ($p->tipe === 'likert_4' || $p->tipe === 'likert_5')
                            @php
                                $skala = $p->tipe === 'likert_5'
                                    ? [1 => '1 - Sangat Kurang', 2 => '2 - Kurang', 3 => '3 - Cukup', 4 => '4 - Baik', 5 => '5 - Sangat Baik']
                                    : [1 => '1 - Kurang', 2 => '2 - Cukup', 3 => '3 - Baik', 4 => '4 - Sangat Baik'];
                            @endphp
                            <div class="likert">
                                @foreach ($skala as $val => $lbl)
                                    <label>
                                        <input type="radio" name="jawaban[{{ $p->kode }}]" value="{{ $val }}" @checked(old("jawaban.{$p->kode}") == $val) @required($p->wajib)>
                                        <div>{{ $lbl }}</div>
                                    </label>
                                @endforeach
                            </div>
                        @elseif ($p->tipe === 'angka')
                            <input type="number" step="0.1" name="jawaban[{{ $p->kode }}]" value="{{ old("jawaban.{$p->kode}") }}" @required($p->wajib)>
                        @else
                            <textarea rows="3" name="jawaban[{{ $p->kode }}]" @required($p->wajib)>{{ old("jawaban.{$p->kode}") }}</textarea>
                        @endif
                    </div>
                @endforeach

                <div style="margin-top: 18px;">
                    <button type="submit" class="btn">Kirim Jawaban Anonim &amp; Dapatkan Bukti QR</button>
                </div>
            </div>
        </form>
    @endif
</div>
</body>
</html>
