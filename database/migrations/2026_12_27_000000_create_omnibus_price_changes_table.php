<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('omnibus_price_changes', function (Blueprint $table) {
            $table->id();
            $table->morphs('priced');
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->boolean('reduced')->default(false);
            $table->dateTime('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('omnibus_price_changes');
    }
};
