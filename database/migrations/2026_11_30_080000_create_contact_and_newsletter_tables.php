<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('name', 100);
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('category', 20);
            $table->string('subject', 150);
            $table->text('message');
            $table->string('channel', 20);
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            // E-mail envoyé à l'école, ou dernier échec après toutes les tentatives.
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('notification_failed_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5);
            $table->string('token_hash', 64)->nullable();
            $table->timestamp('token_created_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('contact_messages');
    }
};
