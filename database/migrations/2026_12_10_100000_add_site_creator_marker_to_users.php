<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_site_creator')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('is_site_creator')->default(false);
            });
        }

        $creatorId = config('authorization.site_creator_user_id');
        if ($creatorId !== null) {
            DB::table('users')->where('id', $creatorId)->update(['is_site_creator' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_site_creator')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('is_site_creator');
            });
        }
    }
};
