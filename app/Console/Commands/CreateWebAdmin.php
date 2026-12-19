<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CreateWebAdmin extends Command
{
    protected $signature = 'rec:admin {email=admin@rec.test} {--generate : Create a local demo administrator with a random password}';
    protected $description = 'Create a website administrator; never overwrites an existing account';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Correo inválido.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->info('La cuenta ya existe. Se conserva su contraseña y sus permisos.');
            return self::SUCCESS;
        }
        if ($this->option('generate') && ! app()->environment('local', 'testing')) {
            $this->error('La generación automática se limita al entorno local.');
            return self::FAILURE;
        }
        $password = $this->option('generate') ? Str::password(22) : $this->secret('Contraseña (mínimo 12 caracteres)');
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Usa al menos 12 caracteres.');
            return self::FAILURE;
        }
        $user = new User(['name' => 'Administrador web', 'email' => $email, 'password' => $password]);
        $user->is_admin = true;
        $user->save();
        if ($this->option('generate')) {
            $path = storage_path('app/private/ACCESO_ADMIN.txt');
            File::ensureDirectoryExists(dirname($path));
            File::put($path, "Acceso local de demostración\nURL: http://127.0.0.1:8000/admin/ingresar\nCorreo: {$email}\nContraseña: {$password}\n\nNo compartir ni incorporar este archivo al repositorio.\n");
            $this->info('Acceso creado. Consulta storage/app/private/ACCESO_ADMIN.txt.');
        } else {
            $this->info('Administrador creado.');
        }
        return self::SUCCESS;
    }
}
