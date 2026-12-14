<?php

namespace Beike\Models;

use Beike\Notifications\AdminForgottenNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class AdminUser extends AuthUser
{
    use HasFactory, HasRoles;
    use Notifiable;

    public const AUTH_GUARD = 'web_admin';

    protected $fillable = ['name', 'email', 'locale', 'password', 'active'];

    /**
     * 指定模型的工厂类
     */
    public static function newFactory()
    {
        return \Database\Factories\AdminUserFactory::new();
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(AdminUserToken::class);
    }

    public function notifyVerifyCodeForForgotten($code)
    {
        $useQueue = system_setting('base.use_queue', true);
        if ($useQueue) {
            $this->notify(new AdminForgottenNotification($this, $code));
        } else {
            $this->notifyNow(new AdminForgottenNotification($this, $code));
        }
    }

    public function getIsRootAttribute(): bool
    {
        $primaryRootId = (int) system_setting('base.root_admin_user_id', 1);
        if ((int) $this->id === $primaryRootId) {
            return true;
        }

        $extraRootIds = trim((string) system_setting('base.root_admin_user_ids', ''));
        if ($extraRootIds === '') {
            return false;
        }

        $ids = array_filter(array_map('intval', explode(',', $extraRootIds)));

        return in_array((int) $this->id, $ids, true);
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
}
