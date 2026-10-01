<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'accounts';

    protected $primaryKey = 'account_id';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password_hash',
        'auth_provider',
        'google_sub',
        'google_linked_at',
        'role',
        'status',
        'college_id',
        'student_number',
        'birthday',
        'college',
        'course',
        'section',
        'profile_pic',
        'password_reset_request_count',
        'password_reset_token_hash',
        'password_reset_expires_at',
        'password_reset_requested_at',
    ];

    protected $hidden = [
        'password_hash',
        'password_reset_token_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'google_linked_at' => 'datetime',
            'password_reset_expires_at' => 'datetime',
            'password_reset_requested_at' => 'datetime',
            'password_reset_request_count' => 'integer',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public static function findByEmail(string $email): ?static
    {
        return static::query()->where('email', $email)->first();
    }

    public static function findByEmailInexact(string $email): ?static
    {
        return static::query()
            ->whereRaw('LOWER(TRIM(email)) = LOWER(TRIM(?))', [$email])
            ->first();
    }

    public static function findActiveByStudentNumber(string $studentNo): ?static
    {
        $studentNo = trim($studentNo);

        if ($studentNo === '') {
            return null;
        }

        return static::query()
            ->where('status', 'active')
            ->whereRaw('LOWER(TRIM(student_number)) = LOWER(?)', [$studentNo])
            ->first();
    }

    public static function findByGoogleSub(string $sub): ?static
    {
        return static::query()->where('google_sub', $sub)->first();
    }

    public static function hasGoogleSub($accountId): bool
    {
        return static::query()->whereKey($accountId)->whereNotNull('google_sub')->exists();
    }

    public static function countAllUsers(): int
    {
        return static::query()->count();
    }

    public static function countNewUsers($startDate, $endDate): int
    {
        return static::countNew($startDate, $endDate);
    }

    public static function countUsersByStatus(string $status): int
    {
        return static::countByStatus($status);
    }

    public static function listAccounts(array $filters = []): array
    {
        $roleKey = "LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-'))";
        $query = static::query()->when(($filters['group'] ?? 'staff') === 'complainants',
            fn ($q) => $q->whereRaw("$roleKey = 'student'"),
            fn ($q) => $q->whereRaw("$roleKey NOT IN ('student', 'respondent')"));

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(fn ($q) => $q->where('first_name', 'like', $search)
                ->orWhere('last_name', 'like', $search)->orWhere('email', 'like', $search));
        }
        if (!empty($filters['role'])) $query->where('role', $filters['role']);
        if (!empty($filters['status'])) $query->where('status', $filters['status']);

        return $query->orderByDesc('created_at')->orderByDesc('account_id')
            ->get(['account_id', 'first_name', 'last_name', 'email', 'role', 'status', 'phone_number', 'address', 'created_at', 'updated_at'])
            ->map(fn (self $user) => $user->toArray())->all();
    }
}
