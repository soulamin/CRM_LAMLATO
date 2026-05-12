<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->after('company')->constrained('accounts')->nullOnDelete();
            $table->index(['account_id']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['account_id']);
            $table->dropConstrainedForeignId('account_id');
        });
    }
};
