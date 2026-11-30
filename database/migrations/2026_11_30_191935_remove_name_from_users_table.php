<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')->orderBy('id')->chunkById(100, function (Collection $users): void {
            foreach ($users as $user) {
                if (blank($user->first_name) && blank($user->last_name)) {
                    DB::table('users')->where('id', $user->id)->update(['first_name' => $user->name]);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 511)->default('');
        });

        DB::table('users')->orderBy('id')->chunkById(100, function (Collection $users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'name' => trim($user->first_name.' '.$user->last_name),
                ]);
            }
        });
    }
};
