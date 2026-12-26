<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CaseRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cases';

    // Nilai kolom status => label tampilan
    public const STATUSES = [
        'dalam_penanganan' => 'Dalam penanganan',
        'selesai' => 'Selesai',
        'ditutup' => 'Ditutup',
        'ditangguhkan' => 'Ditangguhkan',
    ];

    // Belum selesai: masih butuh petugas dan pembaruan. 'ditutup' tidak dihitung.
    public const OPEN_STATUSES = ['dalam_penanganan', 'ditangguhkan'];

    public const CATEGORIES = ['Pencurian', 'Penipuan', 'Kejahatan Siber', 'Perusakan', 'Lainnya'];

    public const ARCHIVE_STATUSES = ['aktif' => 'Aktif', 'diarsipkan' => 'Diarsipkan'];

    public const ARCHIVE_REASONS = [
        'selesai_sebelum_6_bulan' => 'Selesai sebelum enam bulan',
        'mencapai_6_bulan' => 'Mencapai enam bulan',
    ];

    // Kasus yang boleh dilihat user: admin semua, petugas hanya yang ditugaskan.
    // Dipakai juga nanti untuk dashboard, pencarian, dan statistik.
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->role === 'admin' ? $query : $query->where('assigned_to', $user->id);
    }

    // Boleh dilihat publik tanpa login: lebih dari 6 bulan sejak mulai investigasi.
    // Kasus nonaktif sudah tersaring oleh SoftDeletes.
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereDate('investigation_start_date', '<', today()->subMonthsNoOverflow(6));
    }

    // Lebih dari 6 bulan, belum selesai, dan tidak punya petugas aktif
    public function scopeNeedsOfficer(Builder $query): Builder
    {
        return $query->publiclyVisible()
            ->whereIn('status', self::OPEN_STATUSES)
            ->whereDoesntHave('officer', fn ($q) => $q->where('role', 'petugas')->where('is_active', true));
    }

    // Versi per kasus dari aturan "wajib punya petugas", dipakai validasi form
    public function requiresOfficer(): bool
    {
        return $this->assigned_to === null
            && in_array($this->status, self::OPEN_STATUSES, true)
            && $this->investigation_start_date?->lt(today()->subMonthsNoOverflow(6));
    }

    // Pencarian + filter daftar kasus. Selalu dipakai SETELAH visibleTo(); semua nilai lewat binding (aman SQL injection).
    // Tanpa filter arsip, hanya kasus aktif yang tampil; 'semua' = aktif + diarsipkan.
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $archive = $filters['archive_status'] ?? 'aktif';

        return $query
            // Dibungkus where(...) agar OR tidak lolos dari batas visibleTo
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('case_number', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhereHas('evidence', fn ($e) => $e->where('name', 'like', "%{$term}%")->orWhere('original_name', 'like', "%{$term}%"))))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereYear('incident_date', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($archive !== 'semua', fn ($q) => $q->where('archive_status', $archive))
            ->when($filters['evidence_type'] ?? null, fn ($q, $v) => $q->whereHas('evidence', fn ($e) => $e->where('type', $v)));
    }

    protected $fillable = [
        'case_number', 'title', 'category', 'incident_date', 'recorded_date',
        'investigation_start_date', 'completed_date', 'location', 'description',
        'summary', 'suspected_motive', 'evidence_notes', 'investigators', 'sources', 'status', 'archive_deadline',
        'assigned_to', 'created_by', 'archive_status', 'archived_at', 'archive_reason',
    ];

    protected $casts = [
    'incident_date' => 'date',
    'recorded_date' => 'date',
    'investigation_start_date' => 'date',
    'completed_date' => 'date',
    'archive_deadline' => 'date',
    'archived_at' => 'date',
    'assigned_to' => 'integer', // dibandingkan dengan === di CaseRecordPolicy
    ];

    public function evidence(): HasMany
    {
        return $this->hasMany(Evidence::class, 'case_id');
    }

    public function suspects(): HasMany
    {
        return $this->hasMany(Suspect::class, 'case_id');
    }

    public function timelineEvents(): HasMany
    {
        return $this->hasMany(TimelineEvent::class, 'case_id')->orderBy('event_time');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Negara tidak punya kolom sendiri; tertulis di uraian kasus nyata sebagai baris "Negara: ..."
    public function country(): string
    {
        return preg_match('/^Negara: (.+)$/m', (string) $this->description, $match) ? trim($match[1]) : 'Belum diverifikasi';
    }
}
