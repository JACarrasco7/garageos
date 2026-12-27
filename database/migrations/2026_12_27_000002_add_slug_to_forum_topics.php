<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const RESERVED = ['new', 'reports'];

    public function up(): void
    {
        Schema::table('forum_topics', function (Blueprint $table) {
            $table->string('slug', 170)->nullable()->after('title');
        });

        DB::table('forum_topics')->whereNull('slug')->chunkById(500, function ($topics) {
            foreach ($topics as $topic) {
                $base = trim(Str::slug($topic->title), '-');

                if ($base === '' || is_numeric($base)) {
                    $base = $base === '' ? 'tema' : 'tema-'.$base;
                }

                $base = mb_substr($base, 0, 150);
                $slug = $base;
                $suffix = 1;

                while (in_array($slug, self::RESERVED, true) || DB::table('forum_topics')->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.(++$suffix);
                }

                DB::table('forum_topics')->where('id', $topic->id)->update(['slug' => $slug]);
            }
        });

        Schema::table('forum_topics', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('forum_topics', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

        Schema::table('forum_topics', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
