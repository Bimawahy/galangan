<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SQLite tidak membuat indeks otomatis untuk foreign key, jadi withCount('items') dan
    // filter/urutan berdasarkan tanggal memindai seluruh tabel. Di PostgreSQL pun FK tidak otomatis terindeks.
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->index('sale_id');
            $table->index('created_at');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex(['sale_id']);
            $table->dropIndex(['created_at']);
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
