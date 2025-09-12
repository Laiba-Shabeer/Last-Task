<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type',['deposit','withdraw','transfer'])->index();
            $table->decimal('amount', 15, 2);
            $table->enum('status',['pending','completed','failed'])->default('pending')->index();
            $table->string('reference')->nullable(); // internal or provider reference
            $table->string('payment_intent_id')->nullable()->index();
            $table->foreignId('related_user_id')->nullable()->constrained('users')->onDelete('set null'); // for transfers
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('transactions');
    }
};

