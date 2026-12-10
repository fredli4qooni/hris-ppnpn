<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OvertimeSetting extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_code',
        'satker_name',
        'proposer_name',
        'signer_name',
        'signer_title',
        'signer_nip',
        'ppk_name',
        'ppk_title',
        'ppk_nip',
        'spk_number',
        'spkl_sequence_start',
        'sptpl_sequence_start',
        'spkl_template_body',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'spkl_sequence_start' => 'integer',
            'sptpl_sequence_start' => 'integer',
        ];
    }

    /**
     * Retrieve or initialize the active overtime configuration record.
     */
    public static function current(): self
    {
        $existing = self::query()->first();

        if ($existing) {
            return $existing;
        }

        return self::create([
            'unit_code' => 'WPB.0801',
            'satker_name' => 'Kantor Wilayah Direktorat Jenderal Perbendaharaan Provinsi Lampung',
            'proposer_name' => 'Mas Yudha',
            'signer_name' => 'Dedi Supriadi',
            'signer_title' => 'Kepala Subbag TU dan RT',
            'signer_nip' => '198310262006021004',
            'ppk_name' => 'Dedi Supriadi',
            'ppk_title' => 'Kepala Subbag TU dan RT',
            'ppk_nip' => '198310262006021004',
            'spk_number' => 'SPK-20/WPB.08/PPK/2025',
            'spkl_sequence_start' => 1,
            'sptpl_sequence_start' => 1,
            'spkl_template_body' => self::defaultSpklTemplate(),
        ]);
    }

    public function getPpkName(): string
    {
        return filled($this->ppk_name) ? (string) $this->ppk_name : (string) $this->signer_name;
    }

    public function getPpkTitle(): string
    {
        return filled($this->ppk_title) ? (string) $this->ppk_title : 'Kepala Subbag TU dan RT';
    }

    public function getPpkNip(): ?string
    {
        return filled($this->ppk_nip) ? (string) $this->ppk_nip : null;
    }

    public function getSpkNumber(): string
    {
        return filled($this->spk_number) ? (string) $this->spk_number : 'SPK-20/WPB.08/PPK/2025';
    }

    /**
     * Default editable SPKL template body matching SE-89/PB/2018.
     */
    public static function defaultSpklTemplate(): string
    {
        return "Menunjuk Surat Edaran Direktur Jenderal Perbendaharaan Nomor SE-89/PB/2018 tentang Pedoman Administrasi Kehadiran dan Pelaporan Pelaksanaan Kerja Lembur di Lingkungan Direktorat Jenderal Perbendaharaan, kami memerintahkan pegawai yang namanya tercantum dalam Surat Pernyataan Perintah Lembur (SPTPL) sebagaimana tercantum dalam lampiran Surat Perintah ini untuk melaksanakan kerja lembur pada periode {period_label}.\n\nSegala biaya yang timbul berkenaan dengan pelaksanaan kerja lembur tersebut dibebankan pada DIPA {satker_name} Tahun {year}.\n\nDemikian untuk dilaksanakan dengan penuh tanggung jawab dengan tetap menjaga integritas dan Kode Etik Pegawai.";
    }
}
