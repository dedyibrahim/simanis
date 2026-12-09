<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsToMany; // <-- PASTIKAN USE STATEMENT INI ADA


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $appends = ['roles'];

    protected $fillable = [
        'username',
        'id_user',
        'nama_lengkap',
        'level_user',
        'phone',
        'login_otp_enabled',
        'birth_date',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'birth_date',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'login_otp_enabled' => 'boolean',
    ];

    public function getRolesAttribute(): array
    {
        $legacy=ucwords(strtolower(trim((string)($this->attributes['level_user']??''))));
        if(strtoupper(str_replace(' ','',$legacy))==='SUPERADMIN')$legacy='Super Admin';
        $roles=$legacy!==''?[$legacy]:[];
        if($this->exists && \Illuminate\Support\Facades\Schema::hasTable('user_roles')){
            $assigned=\Illuminate\Support\Facades\DB::table('user_roles')->join('roles','roles.id','=','user_roles.role_id')->where('user_id',$this->id)->pluck('roles.name')->all();
            $roles=array_merge($roles,$assigned);
        }
        return array_values(array_unique($roles));
    }
    public function hasRole(string ...$wanted): bool
    {
        $normalize=fn($r)=>strtoupper(str_replace(' ','',trim((string)$r)));
        return count(array_intersect(array_map($normalize,$this->roles),array_map($normalize,$wanted)))>0;
    }

      public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class);
    }
}
