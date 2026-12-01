<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('organisation_user', function (Blueprint $table) {
            $table->foreignId('manager_membership_id')
                ->nullable()
                ->after('role')
                ->constrained('organisation_user')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organisation_user', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_membership_id');
        });
    }
};
