<?php

namespace App\Models;

use App\Policies\CaseItemPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Pihak terkait (data simulasi). Sengaja TIDAK ada kolom alamat, nomor identitas, atau data pribadi lain.
#[UsePolicy(CaseItemPolicy::class)]
class Suspect extends Model
{
    // Perubahan di sini ikut memperbarui updated_at kasus (daftar "Perlu diperbarui")
    protected $touches = ['case'];

    // Status hukum, terpisah dari status penanganan kasus. Bukan kesimpulan bersalah dari sistem.
    public const LEGAL_STATUSES = [
        'dugaan' => 'Dugaan keterlibatan',
        'tersangka' => 'Tersangka',
        'putusan' => 'Ada putusan pengadilan',
    ];

    protected $fillable = [
        'case_id', 'name', 'legal_status', 'relation_description', 'is_minor', 'is_active',
    ];

    protected $casts = [
        'is_minor' => 'boolean',
        'is_active' => 'boolean',
    ];

    // Nama untuk halaman publik: pelaku anak tidak pernah disebut namanya
    public function publicName(): string
    {
        return $this->is_minor ? 'Nama tidak dicantumkan (di bawah umur)' : $this->name;
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'case_id');
    }
}
