<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->restrictOnDelete();
            $table->unsignedBigInteger('parent_key')->storedAs('coalesce(parent_id, 0)');
            $table->string('name');
            $table->string('alias');
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('depth')->default(0);
            $table->string('path', 2000)->default('');
            $table->unsignedInteger('tree_position')->default(0)->index();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['parent_key', 'alias']);
        });

        DB::table('categories')->insert([
            'name' => 'Bez kategorii',
            'alias' => 'bez-kategorii',
            'is_default' => true,
            'depth' => 0,
            'path' => 'Bez kategorii',
            'tree_position' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
