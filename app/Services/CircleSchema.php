<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CircleSchema
{
    public static function ensure(): void
    {
        try {
            (new self)->repair();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function repair(): void
    {
        $this->ensureUserColumns();
        $this->ensureCirclesTable();
        $this->ensureMembersTable();
        $this->ensureLimitsTable();
    }

    private function ensureUserColumns(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'account_kind')) {
                $table->string('account_kind', 20)->default('standard');
            }
            if (!Schema::hasColumn('users', 'managed_by_user_id')) {
                $table->unsignedBigInteger('managed_by_user_id')->nullable();
            }
            if (!Schema::hasColumn('users', 'child_age')) {
                $table->unsignedTinyInteger('child_age')->nullable();
            }
        });

        $this->ensureVarchar('users', 'account_kind', 20);
    }

    private function ensureCirclesTable(): void
    {
        if (!Schema::hasTable('circles')) {
            Schema::create('circles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('owner_user_id');
                $table->string('name', 80);
                $table->string('kind', 20);
                $table->string('invite_code', 16)->unique();
                $table->timestamps();
                $table->index(['owner_user_id', 'kind']);
            });

            return;
        }

        Schema::table('circles', function (Blueprint $table) {
            if (!Schema::hasColumn('circles', 'owner_user_id')) {
                $table->unsignedBigInteger('owner_user_id')->nullable();
            }
            if (!Schema::hasColumn('circles', 'name')) {
                $table->string('name', 80)->nullable();
            }
            if (!Schema::hasColumn('circles', 'kind')) {
                $table->string('kind', 20)->nullable();
            }
            if (!Schema::hasColumn('circles', 'invite_code')) {
                $table->string('invite_code', 16)->nullable();
            }
            if (!Schema::hasColumn('circles', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (!Schema::hasColumn('circles', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        $this->ensureVarchar('circles', 'name', 80);
        $this->ensureVarchar('circles', 'kind', 20);
        $this->ensureVarchar('circles', 'invite_code', 16);
        $this->ensureAutoIncrement('circles');

        if (Schema::hasColumn('circles', 'invite_code') && !$this->hasUniqueIndex('circles', ['invite_code'])) {
            Schema::table('circles', function (Blueprint $table) {
                $table->unique('invite_code');
            });
        }
    }

    private function ensureMembersTable(): void
    {
        if (!Schema::hasTable('circle_members')) {
            Schema::create('circle_members', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('circle_id');
                $table->unsignedBigInteger('user_id');
                $table->string('role', 20);
                $table->timestamps();
                $table->unique(['circle_id', 'user_id']);
            });

            return;
        }

        Schema::table('circle_members', function (Blueprint $table) {
            if (!Schema::hasColumn('circle_members', 'circle_id')) {
                $table->unsignedBigInteger('circle_id')->nullable();
            }
            if (!Schema::hasColumn('circle_members', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable();
            }
            if (!Schema::hasColumn('circle_members', 'role')) {
                $table->string('role', 20)->nullable();
            }
            if (!Schema::hasColumn('circle_members', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (!Schema::hasColumn('circle_members', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        $this->ensureVarchar('circle_members', 'role', 20);
        $this->ensureAutoIncrement('circle_members');

        if (Schema::hasColumn('circle_members', 'circle_id')
            && Schema::hasColumn('circle_members', 'user_id')
            && !$this->hasUniqueIndex('circle_members', ['circle_id', 'user_id'])) {
            Schema::table('circle_members', function (Blueprint $table) {
                $table->unique(['circle_id', 'user_id']);
            });
        }
    }

    private function ensureLimitsTable(): void
    {
        if (!Schema::hasTable('circle_limits')) {
            Schema::create('circle_limits', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('max_owned')->default(5);
                $table->unsignedSmallInteger('friends_cap')->default(20);
                $table->unsignedSmallInteger('class_cap')->default(40);
                $table->unsignedSmallInteger('family_child_cap')->default(8);
                $table->unsignedSmallInteger('family_guardian_cap')->default(4);
                $table->timestamps();
            });
        } else {
            Schema::table('circle_limits', function (Blueprint $table) {
                foreach ([
                    'max_owned' => 5,
                    'friends_cap' => 20,
                    'class_cap' => 40,
                    'family_child_cap' => 8,
                    'family_guardian_cap' => 4,
                ] as $column => $default) {
                    if (!Schema::hasColumn('circle_limits', $column)) {
                        $table->unsignedSmallInteger($column)->default($default);
                    }
                }
                if (!Schema::hasColumn('circle_limits', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!Schema::hasColumn('circle_limits', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (!DB::table('circle_limits')->exists()) {
            DB::table('circle_limits')->insert([
                'max_owned' => 5,
                'friends_cap' => 20,
                'class_cap' => 40,
                'family_child_cap' => 8,
                'family_guardian_cap' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function ensureVarchar(string $table, string $column, int $length): void
    {
        if (!$this->usesMysql() || !Schema::hasColumn($table, $column)) {
            return;
        }

        $info = collect(Schema::getColumns($table))->firstWhere('name', $column);
        $type = strtolower((string) ($info['type'] ?? $info['type_name'] ?? ''));
        $needsWiden = $type !== '' && !str_contains($type, 'char') && !str_contains($type, 'text');

        if (!$needsWiden && preg_match('/(?:var)?char\((\d+)\)/', $type, $matches) === 1) {
            $needsWiden = (int) $matches[1] < $length;
        }

        if (!$needsWiden) {
            return;
        }

        $nullable = !empty($info['nullable']) ? 'NULL' : 'NOT NULL';
        DB::statement(sprintf(
            'ALTER TABLE `%s` MODIFY `%s` VARCHAR(%d) %s',
            str_replace('`', '', $table),
            str_replace('`', '', $column),
            $length,
            $nullable
        ));
    }

    private function ensureAutoIncrement(string $table): void
    {
        if (!$this->usesMysql() || !Schema::hasColumn($table, 'id')) {
            return;
        }

        $info = collect(Schema::getColumns($table))->firstWhere('name', 'id');
        if (!$info || !empty($info['auto_increment'])) {
            return;
        }

        DB::statement(sprintf(
            'ALTER TABLE `%s` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
            str_replace('`', '', $table)
        ));
    }

    /**
     * @param  list<string>  $columns
     */
    private function hasUniqueIndex(string $table, array $columns): bool
    {
        try {
            if (Schema::hasIndex($table, $columns, 'unique')) {
                return true;
            }
        } catch (\Throwable) {
            // Fall through to a manual scan when the driver cannot answer hasIndex.
        }

        foreach (Schema::getIndexes($table) as $index) {
            if (!empty($index['unique']) && ($index['columns'] ?? []) === $columns) {
                return true;
            }
        }

        return false;
    }

    private function usesMysql(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
}
