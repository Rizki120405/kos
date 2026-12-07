<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tamus', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('product_kamar_kosan_id')->constrained()->nullOnDelete();
            $table->text('notes')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('tamus', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('notes');
        });
    }
};
