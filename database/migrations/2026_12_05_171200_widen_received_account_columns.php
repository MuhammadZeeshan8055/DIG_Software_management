<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Receiving account names (e.g. bank title + account number) are copied onto
        // payment rows. The old 50-char limit rejected valid Bank Accounts names.
        Schema::table('payment_entries', function (Blueprint $table) {
            $table->string('received_account', 255)->nullable()->change();
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->string('received_account', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payment_entries', function (Blueprint $table) {
            $table->string('received_account', 50)->nullable()->change();
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->string('received_account', 100)->nullable()->change();
        });
    }
};
