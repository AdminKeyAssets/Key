<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SECRETS = ['password', 'remember_token'];

    public function up(): void
    {
        DB::table('audits')
            ->where(function ($query) {
                foreach (['old_values', 'new_values'] as $column) {
                    foreach (self::SECRETS as $secret) {
                        $query->orWhere($column, 'like', '%"' . $secret . '"%');
                    }
                }
            })
            ->orderBy('id')
            ->chunkById(200, function ($audits) {
                foreach ($audits as $audit) {
                    $changes = [];

                    foreach (['old_values', 'new_values'] as $column) {
                        $values = json_decode($audit->{$column} ?? '', true);

                        if (is_array($values) && array_intersect_key($values, array_flip(self::SECRETS))) {
                            $changes[$column] = json_encode(array_diff_key($values, array_flip(self::SECRETS)));
                        }
                    }

                    if ($changes) {
                        DB::table('audits')->where('id', $audit->id)->update($changes);
                    }
                }
            });
    }

    public function down(): void
    {
    }
};
