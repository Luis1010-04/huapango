<?php

declare(strict_types=1);

namespace App\Http\Requests\Acceso;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Datos del login (docs/API.md §3, "Acceso"). Un error de formato responde 422 y no cuenta como
 * intento fallido: aún no se buscó al usuario.
 */
final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            // Texto, no número: un PIN puede empezar con cero.
            'pin' => ['required', 'string', 'regex:/\A\d{6}\z/'],
            // Solo letras sin acentos, números, espacios, punto, guion y guion bajo: va a la bitácora.
            'device_name' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9 ._-]{1,100}\z/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Escribe tu usuario.',
            'username.string' => 'El usuario debe ser texto.',
            'username.max' => 'El usuario no puede tener más de 50 caracteres.',
            'pin.required' => 'Escribe tu PIN.',
            'pin.string' => 'El PIN debe ser texto de 6 dígitos (por ejemplo "012345").',
            'pin.regex' => 'El PIN debe tener exactamente 6 dígitos.',
            'device_name.required' => 'Falta el nombre del dispositivo.',
            'device_name.string' => 'El nombre del dispositivo debe ser texto.',
            'device_name.max' => 'El nombre del dispositivo no puede tener más de 100 caracteres.',
            'device_name.regex' => 'El nombre del dispositivo solo puede tener letras sin acentos, números, espacios, punto, guion y guion bajo.',
        ];
    }

    /**
     * Usuario en minúsculas, como lo guarda la base (users_username_check).
     */
    public function username(): string
    {
        return Str::lower($this->string('username')->trim()->value());
    }

    public function pin(): string
    {
        return $this->string('pin')->value();
    }

    public function dispositivo(): string
    {
        return $this->string('device_name')->trim()->value();
    }
}
