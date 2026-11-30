<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->restrictOnDelete();
            $table->string('label', 9);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_confirmed')->default(true);
            $table->boolean('is_current')->default(false);
            $table->boolean('is_published')->default(false);
            // Garantit une seule année en cours par campus : NULL peut être répété.
            $table->unsignedBigInteger('current_campus_id')->nullable()->storedAs('if(is_current, campus_id, null)')->unique();
            $table->timestamps();

            $table->unique(['campus_id', 'label']);
        });

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->json('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_confirmed')->default(true);
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('category', 20)->nullable();
            $table->json('title');
            $table->json('description')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_tentative')->default(false);
            $table->boolean('is_confirmed')->default(true);
            $table->timestamps();

            $table->index(['academic_year_id', 'type', 'starts_on']);
        });

        Schema::create('grade_levels', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('subtitle')->nullable();
            $table->json('description');
            $table->string('icon', 50);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('campus_grade_level', function (Blueprint $table) {
            $table->foreignId('campus_id')->constrained('campuses')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained()->cascadeOnDelete();
            $table->primary(['campus_id', 'grade_level_id']);
        });

        Schema::create('admission_items', function (Blueprint $table) {
            $table->id();
            // Vide : commun à tous les campus.
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->restrictOnDelete();
            $table->string('type', 20);
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('items')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['admission_items', 'campus_grade_level', 'grade_levels', 'calendar_events', 'academic_terms', 'academic_years'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
