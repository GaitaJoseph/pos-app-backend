<?php

namespace App\Models;
use App\Models\Role;
use App\Models\Product;


// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\PasswordResetOtp;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id'
    ];

    //relationship with owned users
    public function ownedUsers()
    {
        return $this->hasMany(MyUser::class, 'owner_id');
    }

    //users can be owned once
    public function ownership()
    {
        return $this->hasOne(MyUser::class, 'user_id');
    }

    // relationnship with Role model
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }


    //relationship with product
     public function passwordResetToken (){
        return $this->hasOne(PasswordResetOtp::class);
    }

     public function products()
     {
        return $this->hasMany(Product::class);
     }

     public function categories()
     {
        return $this->hasMany(Category ::class);
     }

      public function expenses()
     {
        return $this->hasMany(Expense ::class);
     }


    //functions to get identifier for jwt

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function  getJWTCustomClaims()
    {
        return [];
    }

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
}
