<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
class ExpandLoginPhotoSortOrder extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') DB::statement('ALTER TABLE login_appearance_photos MODIFY sort_order INT UNSIGNED NOT NULL DEFAULT 0');
    }
    // Keep the expanded type on rollback so large galleries never lose ordering data.
    public function down(): void {}
}
