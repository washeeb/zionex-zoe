<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp through the church's own WhatsApp Business account (owner 2026-12-13: free): its phone number ID, access
 * token, approved message template and the keys for delivery reports, kept encrypted like the SMS keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_settings', function (Blueprint $t) {
            $t->text('whatsapp')->nullable(); // encrypted JSON
        });
        // "whatsapp" is longer than the six letters "sms" and "email" needed.
        foreach (['message_templates', 'messages', 'message_opt_outs', 'message_reminders'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('channel', 10)->change());
        }
    }

    public function down(): void
    {
        Schema::table('message_settings', fn (Blueprint $t) => $t->dropColumn('whatsapp'));
        // The channel columns stay at 10: a WhatsApp message written meanwhile would not fit back in 6.
    }
};
