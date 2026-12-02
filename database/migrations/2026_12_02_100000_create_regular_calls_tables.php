<?php

use App\Enums\NeedType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Regular calls (المتابعة الدورية): a family whose eftekad is flagged "Emergency calls" goes on this
 * list once; a servants' leader or father assigns a servant and how often to call, and the servant
 * logs each call.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regular_calls', function (Blueprint $table) {
            $table->id();
            // One entry per family; a new flagged eftekad reuses (and reopens) it.
            $table->string('membership_code')->unique();
            // The latest eftekad that flagged the family (address etc. come from it).
            $table->foreignId('eftkad_id')->nullable()->constrained('eftkads')->nullOnDelete();
            $table->string('servant_membership_code')->nullable()->index();
            $table->unsignedTinyInteger('frequency_days')->nullable();
            $table->date('next_call_at')->nullable()->index();
            $table->dateTime('last_called_at')->nullable();
            // The last call said the family needs help; stays until a leader marks it handled.
            $table->boolean('needs_attention')->default(false);
            $table->string('status', 10)->default('active')->index();
            $table->string('assigned_by')->nullable();
            $table->timestamps();
        });

        Schema::create('regular_call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regular_call_id')->constrained('regular_calls')->cascadeOnDelete();
            $table->string('called_by');
            $table->string('outcome', 20);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // Families already flagged before this feature: add each once, from its latest flagged eftekad.
        $latest = [];
        DB::table('eftkads')->select('id', 'membership_code', 'needs')->orderBy('id')
            ->chunk(500, function ($rows) use (&$latest) {
                foreach ($rows as $row) {
                    $needs = json_decode((string) $row->needs, true);
                    if (is_array($needs) && in_array(NeedType::EMERGENCY_CALL, array_map('intval', $needs), true) && $row->membership_code) {
                        $latest[strtoupper($row->membership_code)] = $row->id;
                    }
                }
            });

        $now = now();
        foreach (array_chunk($latest, 500, true) as $chunk) {
            DB::table('regular_calls')->insert(array_map(fn ($code, $id) => [
                'membership_code' => $code,
                'eftkad_id' => $id,
                'status' => 'active',
                'needs_attention' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_keys($chunk), $chunk));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regular_call_logs');
        Schema::dropIfExists('regular_calls');
    }
};
