<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('posts', 'image')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->string('image')->nullable()->after('body');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'image')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->dropColumn('image');
            });
        }
    }
};
