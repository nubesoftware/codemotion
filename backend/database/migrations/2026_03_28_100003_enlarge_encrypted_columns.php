<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // binary() in Laravel creates BLOB (64KB). We need LONGBLOB for large encrypted data.
        DB::statement('ALTER TABLE analyses MODIFY source_file_encrypted LONGBLOB NULL');
        DB::statement('ALTER TABLE analyses MODIFY source_text_encrypted LONGBLOB NULL');
        DB::statement('ALTER TABLE analyses MODIFY summary_encrypted LONGBLOB NULL');
        DB::statement('ALTER TABLE bot_messages MODIFY content_encrypted LONGBLOB NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE analyses MODIFY source_file_encrypted BLOB NULL');
        DB::statement('ALTER TABLE analyses MODIFY source_text_encrypted BLOB NULL');
        DB::statement('ALTER TABLE analyses MODIFY summary_encrypted BLOB NULL');
        DB::statement('ALTER TABLE bot_messages MODIFY content_encrypted BLOB NOT NULL');
    }
};
