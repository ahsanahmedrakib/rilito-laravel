<?php

namespace App\Models;

use App\Mail\PasswordResetMail;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class Customer extends Model implements Authenticatable, CanResetPasswordContract
{
    use AuthenticatableTrait;
    use CanResetPassword;
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password_hash',
        'address',
        'city',
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public static function hashPassword(string $password): string
    {
        return Hash::make($password);
    }

    public function verifyPassword(string $password): bool
    {
        return Hash::check($password, $this->password_hash);
    }

    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->queue(new PasswordResetMail($this, $token));
    }

    public function publicUser(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
        ];
    }

    public function addresses()
    {
        return $this->hasMany(Address::class)->orderBy('is_default', 'desc')->orderBy('id', 'desc');
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest('id');
    }

    public function wishlistItems()
    {
        return $this->hasMany(Wishlist::class)->latest('id');
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }
}
