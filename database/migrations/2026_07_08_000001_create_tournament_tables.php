<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type'); // single_elimination, double_elimination, round_robin, swiss, group_playoff
            $table->string('status')->default('draft'); // draft, registration, ongoing, completed, cancelled
            $table->string('format')->default('bo1'); // bo1, bo3, bo5
            $table->integer('score_target')->nullable();
            $table->integer('max_participants')->default(16);
            $table->integer('current_participants')->default(0);
            $table->integer('group_count')->nullable();
            $table->integer('advancing_per_group')->nullable();
            $table->integer('swiss_rounds')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('venue')->nullable();
            $table->text('rules')->nullable();
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->integer('seed')->default(1);
            $table->string('status')->default('approved'); // pending, approved, rejected, waitlisted
            $table->string('contact')->nullable();
            $table->integer('group_number')->nullable();
            $table->timestamps();
        });

        Schema::create('rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->integer('round_number');
            $table->string('bracket_type'); // winner, loser, grand_final, group, swiss, main
            $table->string('name');
            $table->timestamps();
            $table->unique(['tournament_id', 'round_number', 'bracket_type']);
        });

        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->integer('round');
            $table->integer('position')->default(0);
            $table->string('bracket_type')->default('main');
            $table->integer('group_number')->nullable();
            $table->unsignedBigInteger('player1_id')->nullable();
            $table->unsignedBigInteger('player2_id')->nullable();
            $table->string('player1_name')->nullable();
            $table->string('player2_name')->nullable();
            $table->integer('score1')->default(0);
            $table->integer('score2')->default(0);
            $table->unsignedBigInteger('winner_id')->nullable();
            $table->string('status')->default('pending'); // pending, scheduled, in_progress, completed, walkover, cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->string('venue')->nullable();
            $table->unsignedBigInteger('next_match_id')->nullable();
            $table->integer('next_match_slot')->nullable();
            $table->unsignedBigInteger('loser_next_match_id')->nullable();
            $table->integer('loser_next_match_slot')->nullable();
            $table->tinyInteger('bye_slot')->nullable(); // 0/1 = permanently empty slot (bye feeder)
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
        Schema::dropIfExists('rounds');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('tournaments');
    }
};
