<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FOUNDERS = [
        [
            'name' => 'Renggita Diwi Rahmanda',
            'old_username' => 'renggita',
            'username' => 'renggita_admin',
            'nim' => '2524119',
        ],
        [
            'name' => 'Zahra Julianti',
            'old_username' => 'zahra',
            'username' => 'zahra_admin',
            'nim' => '2524139',
        ],
    ];

    public function up(): void
    {
        foreach (self::FOUNDERS as $founder) {
            $legacy = DB::table('users')->where('username', $founder['old_username'])->first();
            $target = DB::table('users')->where('username', $founder['username'])->first();

            if ($legacy && ($legacy->role !== 'admin' || $legacy->name !== $founder['name'])) {
                throw new \LogicException("Expected founder admin '{$founder['old_username']}' was not found in the expected state.");
            }

            if ($target && ($target->role !== 'admin' || $target->name !== $founder['name'] || ($legacy && $legacy->id !== $target->id))) {
                throw new \LogicException("Username '{$founder['username']}' is already used by another account; no account was changed.");
            }
        }

        if (! Schema::hasColumn('users', 'nim')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nim', 30)->nullable()->unique()->after('username');
            });
        }

        foreach (self::FOUNDERS as $founder) {
            $legacy = DB::table('users')->where('username', $founder['old_username'])->first();
            if ($legacy) {
                DB::table('users')->where('id', $legacy->id)->update([
                    'username' => $founder['username'],
                    'nim' => $founder['nim'],
                ]);
                continue;
            }

            DB::table('users')->where('username', $founder['username'])
                ->where('role', 'admin')->where('name', $founder['name'])
                ->update(['nim' => $founder['nim']]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'nim')) {
            return;
        }

        foreach (self::FOUNDERS as $founder) {
            $legacy = DB::table('users')->where('username', $founder['old_username'])->first();
            $current = DB::table('users')->where('username', $founder['username'])->first();

            if ($legacy && $current && $legacy->id !== $current->id) {
                throw new \LogicException("Cannot restore founder username '{$founder['old_username']}' because it is now occupied.");
            }
            if ($current && $current->role === 'admin' && $current->name === $founder['name']) {
                DB::table('users')->where('id', $current->id)->update([
                    'username' => $founder['old_username'],
                    'nim' => null,
                ]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nim']);
            $table->dropColumn('nim');
        });
    }
};
