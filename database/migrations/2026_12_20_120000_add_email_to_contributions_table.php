<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->string('email')->nullable()->after('name');
        });

        DB::statement('UPDATE contributions SET email = (SELECT users.email FROM users WHERE users.id = contributions.user_id)');

        Schema::table('contributions', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};
