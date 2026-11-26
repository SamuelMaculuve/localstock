<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Corrige o menu lateral incompleto do admin em ambientes onde o UserSeeder não corre
 * (produção: o DatabaseSeeder reimporta o SQL de demonstração e não deve ser usado).
 *
 * - Cria o role "Super Admin" (guard admin_web) com todas as permissões existentes.
 * - Atribui-o aos utilizadores admin que não têm nenhum role (não altera quem já tem).
 * - Preenche o slug dos admins sem slug (necessário para o link do autor na página de produto).
 *
 * Idempotente: pode correr várias vezes sem efeitos secundários.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('users')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'admin_web']);
        $role->syncPermissions(Permission::where('guard_name', 'admin_web')->get());

        $userModel = \App\Models\User::class;
        $usersWithRole = DB::table('model_has_roles')
            ->where('model_type', $userModel)
            ->pluck('model_id')
            ->all();

        $userModel::query()
            ->whereNotIn('id', $usersWithRole)
            ->get()
            ->each(fn ($user) => $user->assignRole($role));

        DB::table('users')
            ->where(fn ($q) => $q->whereNull('slug')->orWhere('slug', ''))
            ->get(['id', 'name'])
            ->each(function ($user) {
                $base = Str::slug($user->name ?: 'admin') ?: 'admin';
                $slug = $base;
                $i = 1;
                while (DB::table('users')->where('slug', $slug)->where('id', '!=', $user->id)->exists()) {
                    $slug = $base . '-' . (++$i);
                }
                DB::table('users')->where('id', $user->id)->update(['slug' => $slug]);
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Não remove o role nem as atribuições: retirá-las voltaria a esconder o menu do admin.
    }
};
