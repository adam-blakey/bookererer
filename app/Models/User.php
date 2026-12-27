<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ENSEMBLE = 1;

    public const KEIRON = 2;

    public const ADMINISTRATOR = 3;

    protected $table = 'logins';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $hidden = ['password'];

    // The logins table has no remember_token column.
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed', 'user_level' => 'integer', 'is_ensemble' => 'boolean'];
    }

    public function role(): string
    {
        return match ($this->user_level) {
            self::ENSEMBLE => 'Ensemble',
            self::KEIRON => 'Keiron',
            self::ADMINISTRATOR => 'Administrator',
            default => 'Unknown',
        };
    }

    /**
     * The logins this user may make bookings for.
     *
     * @return Builder<User>
     */
    public function bookableEnsembles(): Builder
    {
        return self::query()
            ->where(fn ($query) => $query->where('is_ensemble', 1)->orWhere('user_level', self::KEIRON))
            ->when($this->user_level < self::KEIRON, fn ($query) => $query->where('ID', $this->ID))
            ->orderBy('name');
    }

    /**
     * The email column holds one or more comma-separated addresses.
     *
     * @return list<string>
     */
    public function emails(): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', (string) $this->email))));
    }

    /** @return list<string> */
    public function routeNotificationForMail(): array
    {
        return $this->emails();
    }

    // Usernames are unique and email addresses are not, so reset tokens are stored against the username.
    public function getEmailForPasswordReset(): string
    {
        return $this->username;
    }
}
