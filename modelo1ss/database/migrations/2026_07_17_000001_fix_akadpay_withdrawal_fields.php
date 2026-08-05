<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            if (!Schema::hasColumn('withdrawals', 'name')) {
                $table->string('name')->nullable()->after('user_id');
            }

            if (!Schema::hasColumn('withdrawals', 'cpf')) {
                $table->string('cpf', 20)->nullable()->after('status');
            }
        });

        Schema::table('affiliate_withdraws', function (Blueprint $table) {
            if (!Schema::hasColumn('affiliate_withdraws', 'name')) {
                $table->string('name')->nullable()->after('user_id');
            }

            if (!Schema::hasColumn('affiliate_withdraws', 'cpf')) {
                $table->string('cpf', 20)->nullable()->after('status');
            }
        });

        if (Schema::hasTable('account_withdraw') && !Schema::hasTable('account_withdraws')) {
            Schema::rename('account_withdraw', 'account_withdraws');
        }

        if (Schema::hasTable('account_withdraws')) {
            Schema::table('account_withdraws', function (Blueprint $table) {
                if (!Schema::hasColumn('account_withdraws', 'name')) {
                    $table->string('name')->nullable()->after('user_id');
                }

                if (!Schema::hasColumn('account_withdraws', 'pix_type')) {
                    $table->string('pix_type')->nullable()->after('name');
                }

                if (!Schema::hasColumn('account_withdraws', 'pix_key')) {
                    $table->string('pix_key')->nullable()->after('pix_type');
                }

                if (!Schema::hasColumn('account_withdraws', 'document')) {
                    $table->string('document')->nullable()->after('pix_key');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            if (Schema::hasColumn('withdrawals', 'name')) {
                $table->dropColumn('name');
            }
        });

        Schema::table('affiliate_withdraws', function (Blueprint $table) {
            if (Schema::hasColumn('affiliate_withdraws', 'name')) {
                $table->dropColumn('name');
            }
        });
    }
};
