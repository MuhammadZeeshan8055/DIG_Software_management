<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_visit_sale_entries', function (Blueprint $table) {
            $table->id();
            $table->date('sale_date');
            $table->string('file_number', 80)->unique();
            $table->string('applicant_name', 191);
            $table->string('contact', 80)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('country', 120)->nullable();
            $table->decimal('dig_rate', 14, 2)->default(0);
            $table->decimal('final_rate', 14, 2)->default(0);
            $table->decimal('advance', 14, 2)->default(0);
            $table->decimal('remaining', 14, 2)->default(0);
            $table->decimal('profit', 14, 2)->default(0);
            $table->string('status', 40)->default('Pending');
            $table->text('remarks')->nullable();
            $table->string('report_month', 7)->index(); // Y-m e.g. 2026-12
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_visit_sale_entries');
    }
};
