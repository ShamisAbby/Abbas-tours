<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryReply extends Model
{
    protected $table = 'inquiry_replies';

    protected $guarded = ['id'];

    public function getAdminNameAttribute(): ?string
    {
        return $this->admin?->name;
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function getEmailStatusAttribute(): ?string
    {
        return $this->emailLog?->status;
    }

    public function getEmailErrorAttribute(): ?string
    {
        return $this->emailLog?->error;
    }

    public function emailLog(): BelongsTo
    {
        return $this->belongsTo(EmailLog::class);
    }
}
