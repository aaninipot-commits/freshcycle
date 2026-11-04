<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'stall_name', 'contact_number', 'status', 'status_reason',
        'last_login_at', 'warn_days', 'critical_days', 'notify_spoilage', 'notify_sales', 'notify_waste',
        'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'notify_spoilage' => 'boolean',
            'notify_sales' => 'boolean',
            'notify_waste' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('uploads/avatars/'.$this->avatar) : null;
    }

    public function storeAvatar(UploadedFile $file): void
    {
        $this->deleteAvatarFile();
        $dir = public_path('uploads/avatars');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $this->id.'-'.time().'.'.($file->guessExtension() ?: 'jpg');
        $file->move($dir, $name);
        $this->avatar = $name;
        $this->save();
    }

    public function removeAvatar(): void
    {
        $this->deleteAvatarFile();
        $this->avatar = null;
        $this->save();
    }

    private function deleteAvatarFile(): void
    {
        if ($this->avatar && is_file($path = public_path('uploads/avatars/'.$this->avatar))) {
            @unlink($path);
        }
    }

    public function homeRoute(): string
    {
        return $this->isAdmin() ? 'admin.dashboard' : 'vendor.dashboard';
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $first = strtoupper(substr($parts[0], 0, 1));
        $second = count($parts) > 1 ? strtoupper(substr(end($parts), 0, 1)) : strtoupper(substr($parts[0], 1, 1));

        return $first.$second;
    }

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function wasteRecords()
    {
        return $this->hasMany(WasteRecord::class);
    }

    public function supportRequests()
    {
        return $this->hasMany(SupportRequest::class);
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class);
    }

    public function scopeVendors($q)
    {
        return $q->where('role', 'vendor');
    }
}
