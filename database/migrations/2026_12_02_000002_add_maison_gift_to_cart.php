<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keep wrapping preferences scoped to the current shopping cart. */
    public function up(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->boolean('maison_gift_wrap')->default(false);
            $table->string('maison_gift_message', 240)->nullable();
        });
    }

    /** Remove cart gift preferences. */
    public function down(): void
    {
        Schema::table('cart', fn (Blueprint $table) => $table->dropColumn(['maison_gift_wrap', 'maison_gift_message']));
    }
};
