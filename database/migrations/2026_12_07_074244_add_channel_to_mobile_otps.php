<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('mobile_otps') && !Schema::hasColumn('mobile_otps', 'channel')) {
            Schema::table('mobile_otps', function (Blueprint $t) {
                $t->string('channel', 16)->default('sms')->after('mobile');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mobile_otps', 'channel')) {
            Schema::table('mobile_otps', fn (Blueprint $t) => $t->dropColumn('channel'));
        }
    }
};
