<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Overtime extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    // Relasi ke Karyawan yang lembur
    /** @return BelongsToMany<Employee, $this> */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'overtime_employees')
            ->withPivot('type', 'duration', 'mutation_reason')
            ->withTimestamps();
    }

    // TAMBAHKAN RELASI INI UNTUK PEMBUAT FORM
    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        // Menghubungkan 'created_by' di tabel overtimes dengan 'id' di tabel users
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope filter bersama untuk Data Lembur (index) dan Jadwal Lembur Harian (daily).
     *
     * Satu sumber query supaya kedua halaman tidak pernah berbeda perilaku. Semua nilai
     * sudah dinormalisasi pemanggil (controller); scope hanya menerapkan kondisi yang
     * benar-benar terisi sehingga default = tanpa filter.
     *
     * Kunci yang didukung:
     * - date          : exact match satu tanggal (dipakai Jadwal Lembur Harian)
     * - from          : date >= from
     * - to            : date <= to
     * - department    : exact match kolom overtimes.department
     * - invalid_range : true -> paksa hasil kosong (from > to) tanpa exception
     *
     * @param  Builder<Overtime>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Overtime>
     */
    public function scopeFiltered(Builder $query, array $filters = []): Builder
    {
        $date = $filters['date'] ?? null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $department = $filters['department'] ?? null;

        return $query
            ->when(filled($date), fn (Builder $q) => $q->whereDate('date', $date))
            ->when(filled($from), fn (Builder $q) => $q->whereDate('date', '>=', $from))
            ->when(filled($to), fn (Builder $q) => $q->whereDate('date', '<=', $to))
            ->when(filled($department), fn (Builder $q) => $q->where('department', $department))
            ->when(($filters['invalid_range'] ?? false) === true, fn (Builder $q) => $q->whereRaw('1 = 0'));
    }

    /**
     * Scope daftar (dipakai Data Lembur): filter bersama + urutan deterministik.
     *
     * Kolom `date` banyak kembar, jadi `orderBy('date','desc')` saja membuat urutan antar
     * baris seri tidak stabil di antara query OFFSET -> pagination mendobelkan baris sekaligus
     * menghilangkan baris lain. Tie-breaker `id` menjamin total order yang unik.
     *
     * @param  Builder<Overtime>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Overtime>
     */
    public function scopeForList(Builder $query, array $filters = []): Builder
    {
        return $query
            ->filtered($filters)
            ->orderByDesc('date')
            ->orderByDesc('id');
    }
}
