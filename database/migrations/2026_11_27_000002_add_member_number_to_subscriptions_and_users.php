<?php

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('subscriptions', 'member_number')) {
                $table->unsignedInteger('member_number')->nullable()->after('id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'member_number')) {
                $table->unsignedInteger('member_number')->nullable()->after('id');
            }
        });

        // Asignar consecutivamente desde #0006 a las suscripciones activas existentes (respetando #0008, #0088 y los ya asignados)
        $activeSubscriptions = Subscription::where('status', 'active')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($activeSubscriptions as $sub) {
            if (!$sub->member_number) {
                $userNumber = $sub->user_id ? User::where('id', $sub->user_id)->value('member_number') : null;
                $number = $userNumber ?: Subscription::nextAvailableMemberNumber();
                $sub->member_number = $number;
                $sub->saveQuietly();
            }

            if ($sub->user_id) {
                User::where('id', $sub->user_id)
                    ->whereNull('member_number')
                    ->update(['member_number' => $sub->member_number]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('subscriptions', 'member_number')) {
                $table->dropColumn('member_number');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'member_number')) {
                $table->dropColumn('member_number');
            }
        });
    }
};
