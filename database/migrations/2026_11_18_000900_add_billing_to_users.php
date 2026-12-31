<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Gespeicherte Rechnungsadresse des Kunden (Kundenkonto, Vorbelegung der Kasse).
| Tabelle aus dem Benutzermodell der Anwendung (auth.providers.users.model).
*/
return new class extends Migration
{
    public function up(): void
    {
        $table = $this->usersTable();

        if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'billing')) {
            Schema::table($table, static function (Blueprint $blueprint): void {
                $blueprint->json('billing')->nullable();
            });
        }
    }

    public function down(): void
    {
        $table = $this->usersTable();

        if (Schema::hasColumn($table, 'billing')) {
            Schema::table($table, static function (Blueprint $blueprint): void {
                $blueprint->dropColumn('billing');
            });
        }
    }

    private function usersTable(): string
    {
        $model = (string) config('auth.providers.users.model', 'App\\Models\\User');

        return class_exists($model) ? (new $model)->getTable() : 'users';
    }
};
