<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedInteger('score')->default(0)->after('status');
            $table->foreignId('converted_account_id')->nullable()->after('score')->constrained('accounts')->nullOnDelete();
            $table->foreignId('converted_contact_id')->nullable()->after('converted_account_id')->constrained('contacts')->nullOnDelete();
            $table->dateTime('converted_at')->nullable()->after('converted_contact_id');

            $table->index(['score']);
            $table->index(['converted_at']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['score']);
            $table->dropIndex(['converted_at']);
            $table->dropConstrainedForeignId('converted_account_id');
            $table->dropConstrainedForeignId('converted_contact_id');
            $table->dropColumn(['score', 'converted_at']);
        });
    }
};
