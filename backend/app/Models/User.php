<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Traits\HasUuids;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Usuario del panel de administración.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $estado
 * @property bool $mfa_habilitado
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static UserFactory factory($count = null, $state = [])
 */
#[Fillable(['name', 'email', 'password', 'estado', 'mfa_habilitado', 'persona_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    // Sin `HasApiTokens`: el panel entra solo con la cookie de sesión. Con el rasgo, Sanctum aceptaba
    // también tokens de acceso personal (`Authorization: Bearer`) que no caducan.
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUuids, Notifiable;

    /**
     * Los mismos valores por omisión que la tabla (migración de campos de `users`).
     *
     * Sin esto, un modelo recién creado sin `estado` lo tiene en `null` en memoria aunque la base guardó
     * `activo`, y `SesionDelPanelVigente` lo vería como una cuenta no activa.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'activo',
        'mfa_habilitado' => false,
    ];

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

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
            'mfa_habilitado' => 'boolean',
        ];
    }
}
