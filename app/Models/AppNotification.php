<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'type', 'title', 'message', 'ref_type', 'ref_id', 'read_at'])]
class AppNotification extends Model
{
    protected $table = 'notifications';

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function url(): ?string
    {
        return match ($this->ref_type) {
            'learning_material' => route('lms.materials.show', $this->ref_id),
            'lms_task' => route('lms.tasks.show', $this->ref_id),
            'exam' => route('cbt.exams.show', $this->ref_id),
            'spp_bill' => route('spp.show', $this->ref_id),
            'report_card' => route('reports.show', $this->ref_id),
            default => null,
        };
    }

    public function icon(): string
    {
        return match ($this->type) {
            'materi_baru' => 'book-open',
            'tugas_baru' => 'clipboard-list',
            'hasil_ujian' => 'clipboard-check',
            'tagihan_spp' => 'receipt',
            'kelas_baru' => 'school',
            'rapor_terbit' => 'file-check',
            default => 'bell',
        };
    }
}
