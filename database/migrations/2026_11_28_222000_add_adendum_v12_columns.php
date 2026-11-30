<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->boolean('is_clustered')->default(false)->after('device_hash')->index();
            $table->uuid('cluster_group_id')->nullable()->after('is_clustered')->index();
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('published_by_role', 20)->default('desa')->after('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropIndex(['is_clustered']);
            $table->dropIndex(['cluster_group_id']);
            $table->dropColumn(['is_clustered', 'cluster_group_id']);
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('published_by_role');
        });
    }
};
