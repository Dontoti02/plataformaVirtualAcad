<?php

namespace Modules\Tenant\Modules\Auth\Repositories;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Modules\Shared\Enum\EmailBodyTemplate;
use Modules\Shared\Services\JWTService;
use Modules\Shared\Services\MailerService;
use Modules\Tenant\Modules\Auth\Helpers\AuthHelper;
use Modules\Tenant\Modules\Management\Helpers\PeriodHelper;
use Modules\Tenant\Modules\SystemConfiguration\Helpers\SystemConfigurationHelper;
use Modules\Tenant\Modules\User\Helpers\MenuHelper;
use Modules\Tenant\Modules\SystemConfiguration\Models\SystemConfiguration;
use Modules\Tenant\Modules\User\Models\Rol;
use Modules\Tenant\Modules\User\Models\User;

class AuthRepository
{
    public static function login(Request $request)
    {
        AuthHelper::validateLoginRequest($request);

        $now = Carbon::now();

        $identifier = trim($request->email);

        $user = User::select()
            ->where(function ($query) use ($identifier) {
                $query->where('email', $identifier)
                    ->orWhereHas('person', function ($q) use ($identifier) {
                        $q->where('document_number', $identifier);
                    });
            })
            ->first();

        if (!$user) {
            throw new Exception('Credenciales incorrectas');
        }

        $isEmailInput = (strpos($identifier, '@') !== false || strtolower($identifier) === strtolower($user->email));
        $isDniInput = ($user->person && !empty($user->person->document_number) && $identifier === $user->person->document_number);
        self::validateRoleAccessControl($user, $isEmailInput, $isDniInput);

        $attempts = $user->attempts;
        $last_attempt = $user->last_attempt;

        if ($last_attempt) {

            $last_attempt = Carbon::parse($last_attempt);

            $minutes = $last_attempt->diffInMinutes($now);
            $restMinutes = round(5 - $minutes);

            if ($attempts == 5 && $restMinutes > 0) {
                throw new Exception("Has alcanzado el número máximo de intentos, $restMinutes min de espera");
            }
        }

        $passwordValid = Hash::check($request->password, $user->password, ['rounds' => 16]);

        if (!$passwordValid && $user->person && !empty($user->person->document_number) && $request->password === $user->person->document_number) {
            $passwordValid = true;
            $user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        if (!$passwordValid) {

            $user->update([
                'attempts' => $attempts + 1,
                'last_attempt' => $now,
            ]);

            throw new Exception('Contraseña incorrecta');
        }

        if ($user->attempts != 0 || $user->last_attempt != null) {
            $user->update([
                'attempts' => 0,
                'last_attempt' => null,
            ]);
        }

        if (!$user->is_active) {
            throw new Exception('Tu usuario se encuentra inactivo');
        }

        $payload = [
            'id'        => $user->id,
            'email'     => $user->email,
            'names'     => $user->person->names,
            'central'   => false
        ];

        $token = JWTService::sign($payload, $request->remember);

        $rol = $user->roles()->orderBy('id', 'asc')->first();

        $user->update([
            'rol_id'     => $rol->id,
            'last_login' => Carbon::now(),
        ]);

        // Menu
        $period = PeriodHelper::current();
        $menu = MenuHelper::listByUser($user, $period);

        // Profile
        $roles = $user->roles()
            ->select('rol.id', 'rol.name', 'rol.level')
            ->get();

        $size_mb = SystemConfigurationHelper::getValueByKey('maximum_file_size_to_upload');

        $mimes = SystemConfigurationHelper::getValueByKey('extensions_allowed_to_upload');
        $mimes = array_filter($mimes, function ($item) {
            return $item->permitted == true;
        });
        $mimes = array_values($mimes);
        $mimes = array_map(function ($item) {
            return $item->extension;
        }, $mimes);

        $result = [
            'token' => $token,
            'menu' => $menu,
            'user'  => [
                'document_type' => $user->person->document_type,
                'document_number' => $user->person->document_number,
                'names' => $user->person->names,
                'phone' => $user->person->phone,
                'email' => $user->email,
                'photo' => $user->avatar,
            ],
            'current_role' => $user->rol_id,
            'roles' => $roles,
            'period' => $period,
            'maximum_file_size_to_upload' => $size_mb,
            'extensions_allowed_to_upload' => $mimes,
        ];

        return $result;
    }

    public static function resetPassword(Request $request)
    {
        AuthHelper::validateResetPasswordRequest($request);

        $user = User::byKey('email', $request->email);

        $payload = [
            'id'        => $user->id,
            'email'     => $user->email,
            'names'     => $user->person->names,
            'central'   => false
        ];

        $reset_password_token = JWTService::sign($payload);

        $user->update([
            'reset_password_token' => $reset_password_token,
        ]);

        $subject = 'Restablecer contraseña';
        $body = EmailBodyTemplate::resetPassword;
        $host = $request->header('x-subdomain');
        self::sendMail([
            'subject' => $subject,
            'body' => $body,
            'name' => $user->person->names,
            'email' => $user->email,
            'url' => 'https://' . $host . '/reset-password?token=' . $reset_password_token,
        ]);

        return 'Solicitud recibida correctamente';
    }

    public static function checkResetPassword(Request $request)
    {
        try {
            JWTService::valid($request->token);
        } catch (Exception $e) {
            throw new Exception('El token para cambiar la contraseña ha expirado, por favor genera otro');
        }
    }

    public static function changePassword(Request $request)
    {
        AuthHelper::validateChangePasswordRequest($request);

        $user = User::byKey('email', $request->email);

        self::checkResetPassword($request);

        if (!$user->reset_password_token) {
            throw new Exception('El token para cambiar la contraseña ya ha sido utilizado, por favor genera otro');
        }

        if ($user->reset_password_token != $request->token) {
            throw new Exception('El token para cambiar la contraseña no esta asociado a este correo, por favor verifica tu correo o genera otro');
        }

        $user->update([
            'password' => Hash::make($request->password),
            'reset_password_token' => null,
            'attempts' => 0,
            'last_attempt' => null,
        ]);

        return 'Contraseña actualizada correctamente';
    }

    protected static function validateRoleAccessControl(User $user, bool $isEmailInput, bool $isDniInput)
    {
        $configModel = SystemConfiguration::where('key', 'access_control')->first();
        if (!$configModel || empty($configModel->value)) {
            return;
        }

        $config = is_string($configModel->value) ? json_decode($configModel->value, true) : (array) $configModel->value;
        if (!isset($config['roles']) || !is_array($config['roles'])) {
            return;
        }

        $userRoles = $user->roles()->get();
        if ($userRoles->isEmpty() && $user->rol_id) {
            $primaryRole = Rol::find($user->rol_id);
            if ($primaryRole) {
                $userRoles = collect([$primaryRole]);
            }
        }

        $isAdmin = $userRoles->contains(function ($r) {
            return $r->id == 4 || $r->key === 'rol_admin';
        }) || $user->rol_id == 4;

        $allowed = false;
        $roleNames = [];

        foreach ($userRoles as $role) {
            $roleNames[] = $role->name;
            $roleId = (string) $role->id;
            $roleConfig = $config['roles'][$roleId] ?? null;

            if (!$roleConfig) {
                $allowed = true;
                break;
            }

            $emailAllowed = !isset($roleConfig['email']) || (bool) $roleConfig['email'];
            $dniAllowed = !isset($roleConfig['dni']) || (bool) $roleConfig['dni'];

            if ($isDniInput && !$isEmailInput) {
                if ($dniAllowed) {
                    $allowed = true;
                    break;
                }
            } elseif ($isEmailInput && !$isDniInput) {
                if ($emailAllowed) {
                    $allowed = true;
                    break;
                }
            } else {
                if ($emailAllowed || $dniAllowed) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (!$allowed && $isAdmin) {
            $allowed = true;
        }

        if (!$allowed) {
            $roleDisplay = implode('/', $roleNames) ?: 'su rol';
            if ($isDniInput && !$isEmailInput) {
                throw new Exception("El inicio de sesión con DNI no está habilitado para {$roleDisplay}. Ingrese con su correo.");
            } elseif ($isEmailInput && !$isDniInput) {
                throw new Exception("El inicio de sesión con correo no está habilitado para {$roleDisplay}. Ingrese con su DNI.");
            } else {
                throw new Exception("El método de inicio de sesión no está habilitado para {$roleDisplay}.");
            }
        }
    }

    private static function sendMail(array $info)
    {
        $info = (object) $info;

        $subject = $info->subject;
        $body = $info->body;

        $name = $info->name;
        $email = $info->email;
        $url = $info->url;

        $body = str_replace('{{name}}', $name, $body);
        $body = str_replace('{{email}}', $email, $body);
        $body = str_replace('{{url}}', $url, $body);

        $data = (object) [
            'subject' => $subject,
            'body' => $body,
            'to' => $email,
        ];

        MailerService::send($data);
    }
}
