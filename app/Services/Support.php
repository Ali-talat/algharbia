<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** أدوات مشتركة: ترقيم المستندات وسجل العمليات */
class Support
{
    public static function nextNo(string $key): int
    {
        DB::table('document_sequences')->insertOrIgnore(['key' => $key, 'last_no' => 0]);
        DB::table('document_sequences')->where('key', $key)->lockForUpdate()->first();
        DB::table('document_sequences')->where('key', $key)->increment('last_no');

        return (int) DB::table('document_sequences')->where('key', $key)->value('last_no');
    }

    public static function log(Model $m, string $action, ?string $note = null): void
    {
        ActivityLog::create([
            'loggable_type' => $m->getMorphClass(), 'loggable_id' => $m->getKey(),
            'action' => $action, 'note' => $note, 'user_id' => auth()->id(),
        ]);
    }

    public static function nextCode(string $table): string
    {
        return (string) (DB::table($table)->pluck('code')->map(fn ($c) => (int) $c)->max() + 1);
    }
}
