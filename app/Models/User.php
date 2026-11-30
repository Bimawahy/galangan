<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'branch_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Role yang berlaku sekarang; master bisa "melihat sebagai" admin/owner lewat session. */
    public function activeRole(): ?string
    {
        return $this->role === 'master' ? session('view_as', 'master') : $this->role;
    }

    /** Row-level: admin hanya cabang sendiri; owner/master semua cabang. */
    public function canAccessBranch(?int $branchId): bool
    {
        if ($branchId === null) {
            return $this->activeRole() !== 'admin';
        }
        if (in_array($this->activeRole(), ['owner', 'master'], true)) {
            return true;
        }
        if ($this->activeRole() === 'admin') {
            return (int) $this->branch_id === (int) $branchId;
        }

        return false;
    }
}
