{{-- Lembar rapor: dipakai bersama oleh pratinjau HTML dan PDF (layout tabel agar kompatibel DomPDF). --}}
<style>
    .rc { font-family: "DejaVu Sans", "Nunito", Arial, sans-serif; color: #111827; font-size: 12px; line-height: 1.45; }
    .rc table { width: 100%; border-collapse: collapse; }
    .rc .kop td { vertical-align: middle; }
    .rc .kop h2 { margin: 0; font-size: 18px; color: #3a1160; }
    .rc .kop p { margin: 2px 0 0; color: #4b5563; font-size: 11px; }
    .rc .rule { border-bottom: 3px double #3a1160; margin: 10px 0 14px; }
    .rc .title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 1px; margin-bottom: 12px; }
    .rc .id td { padding: 2px 4px; font-size: 12px; }
    .rc .grid th { background: #fce7f3; color: #3a1160; font-size: 11px; text-transform: uppercase; padding: 7px 6px; border: 1px solid #f5c2d9; }
    .rc .grid td { border: 1px solid #f1d5e3; padding: 6px; vertical-align: top; }
    .rc .grid .group td { background: #faf5ff; font-weight: bold; color: #6d28d9; }
    .rc .c { text-align: center; }
    .rc .fail { color: #be123c; font-weight: bold; }
    .rc .box { border: 1px solid #f1d5e3; padding: 8px 10px; border-radius: 6px; margin-top: 12px; }
    .rc .muted { color: #6b7280; }
    .rc .sign td { text-align: center; padding-top: 6px; font-size: 12px; }
    .rc .stamp { display: inline-block; padding: 3px 10px; border: 2px solid #16a34a; color: #16a34a; border-radius: 6px; font-weight: bold; font-size: 11px; }
</style>
<div class="rc">
    <table class="kop">
        <tr>
            <td style="width:70px">
                @if(!empty($school['logo']) && is_file($school['logo']))
                    <img src="{{ isset($forPdf) ? $school['logo'] : nq_upload_url(setting('school_logo')) }}" style="width:60px;height:60px;object-fit:contain" alt="Logo">
                @else
                    <div style="width:58px;height:58px;border-radius:12px;background:#f5508e;color:#fff;font-weight:bold;font-size:20px;text-align:center;line-height:58px">NQ</div>
                @endif
            </td>
            <td>
                <h2>{{ $school['name'] }}</h2>
                <p>{{ $school['address'] ?: 'Alamat sekolah belum diatur' }}{{ $school['npsn'] ? ' · NPSN '.$school['npsn'] : '' }}</p>
                <p>Laporan Hasil Belajar Peserta Didik · NILAIQ</p>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <div class="title">RAPOR HASIL BELAJAR</div>

    <table class="id">
        <tr><td style="width:18%">Nama</td><td style="width:32%">: <b>{{ $student->name }}</b></td><td style="width:18%">Kelas</td><td>: {{ $classroom->name ?? '-' }}</td></tr>
        <tr><td>NIS / NISN</td><td>: {{ $student->nis }} / {{ $student->nisn ?? '-' }}</td><td>Semester</td><td>: {{ $semester?->name ?? '-' }}</td></tr>
        <tr><td>Program Keahlian</td><td>: {{ $classroom->studyProgram->name ?? '-' }}</td><td>Tahun Ajaran</td><td>: {{ $semester?->academicYear?->name ?? '-' }}</td></tr>
    </table>

    <table class="grid" style="margin-top:12px">
        <thead><tr><th style="width:4%">No</th><th style="width:28%">Mata Pelajaran</th><th style="width:7%">KKM</th><th style="width:8%">Nilai</th><th style="width:7%">Pred.</th><th>Capaian Kompetensi</th></tr></thead>
        <tbody>
        @php($no = 1)
        @foreach(['umum' => 'A. Kelompok Umum', 'kejuruan' => 'B. Kelompok Kejuruan', 'muatan_lokal' => 'C. Muatan Lokal'] as $groupKey => $groupLabel)
            @if(isset($groups[$groupKey]) && $groups[$groupKey]->count())
                <tr class="group"><td colspan="6">{{ $groupLabel }}</td></tr>
                @foreach($groups[$groupKey] as $row)
                    <tr>
                        <td class="c">{{ $no++ }}</td>
                        <td>{{ $row['subject']->name }}</td>
                        <td class="c">{{ nq_num($row['kkm']) }}</td>
                        <td class="c {{ $row['passed'] === false ? 'fail' : '' }}"><b>{{ nq_num($row['effective'], 0) }}</b></td>
                        <td class="c">{{ $row['predicate'] ?? '-' }}</td>
                        <td>{{ $row['description'] }}</td>
                    </tr>
                @endforeach
            @endif
        @endforeach
        <tr><td colspan="3" class="c"><b>Rata-rata</b></td><td class="c"><b>{{ nq_num($summary['average'], 2) }}</b></td><td colspan="2">{{ $summary['passed'] }} mapel tuntas · {{ $summary['failed'] }} mapel di bawah KKM</td></tr>
        </tbody>
    </table>

    <table style="margin-top:12px">
        <tr>
            <td style="width:40%;vertical-align:top;padding-right:10px">
                <table class="grid">
                    <thead><tr><th colspan="2">Ketidakhadiran</th></tr></thead>
                    <tbody>
                        <tr><td>Sakit</td><td class="c">{{ $card->sick ?? 0 }} hari</td></tr>
                        <tr><td>Izin</td><td class="c">{{ $card->permit ?? 0 }} hari</td></tr>
                        <tr><td>Tanpa keterangan</td><td class="c">{{ $card->absent ?? 0 }} hari</td></tr>
                    </tbody>
                </table>
            </td>
            <td style="vertical-align:top">
                <div class="box" style="margin-top:0">
                    <b>Catatan Wali Kelas</b><br>
                    {{ $card->homeroom_note ?: 'Terus semangat belajar dan pertahankan prestasimu.' }}
                    @foreach($notes as $note)
                        <br><span class="muted">• {{ $note->note }}</span>
                    @endforeach
                </div>
            </td>
        </tr>
    </table>

    <table class="sign" style="margin-top:22px">
        <tr>
            <td style="width:33%">Orang Tua/Wali</td>
            <td style="width:34%">
                @if(($card->status ?? null) === 'divalidasi')<span class="stamp">TERVALIDASI {{ nq_date($card->validated_at, 'd/m/Y') }}</span>@endif
            </td>
            <td>{{ $school['city'] ?: '..................' }}, {{ nq_date(now(), 'd F Y') }}<br>Wali Kelas</td>
        </tr>
        <tr><td style="height:56px"></td><td></td><td></td></tr>
        <tr>
            <td>( {{ $student->parent_name ?: '..............................' }} )</td>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><b>{{ $school['principal'] ?: '..............................' }}</b><br>{{ $school['principal_nip'] ? 'NIP '.$school['principal_nip'] : '' }}</td>
            <td><b>{{ $homeroom->name ?? '..............................' }}</b><br>{{ $homeroom?->nip ? 'NIP '.$homeroom->nip : '' }}</td>
        </tr>
    </table>

    @if(($card->status ?? null) === 'divalidasi' && ($code = $card->ensureVerificationCode()))
        <table style="margin-top:14px;border-top:1px dashed #c9c9d6">
            <tr>
                <td style="width:92px;padding-top:8px"><img src="{{ \App\Support\QrCode::dataUri(route('report-card.verify', $code), 4) }}" style="width:84px;height:84px" alt="QR verifikasi rapor"></td>
                <td style="padding-top:8px;font-size:10px;vertical-align:middle">
                    <b>Verifikasi keaslian rapor</b><br>
                    Pindai QR Code ini atau buka {{ route('report-card.verify', $code) }}<br>
                    <span class="muted">Kode: {{ $code }}</span>
                </td>
            </tr>
        </table>
    @endif
</div>
