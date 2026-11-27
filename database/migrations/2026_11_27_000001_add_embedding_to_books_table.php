<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // Embedding of title, author, genre, description and AI summary (see AiService::embeddingText).
            $table->json('embedding')->nullable()->after('ai_tags');
            // sha1 of model + embedded text, so unchanged books are not re-embedded.
            $table->string('embedding_hash', 40)->nullable()->after('embedding');
            $table->timestamp('embedded_at')->nullable()->after('embedding_hash');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['embedding', 'embedding_hash', 'embedded_at']);
        });
    }
};
