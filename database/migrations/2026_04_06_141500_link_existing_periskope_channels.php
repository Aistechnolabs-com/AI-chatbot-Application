<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Channel;
use App\Models\PeriskopeAccount;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $channels = Channel::where('type', 'WhatsApp - Peri')->get();

        foreach ($channels as $channel) {
            if ($channel->periskope_account_id) {
                continue;
            }

            $config = $channel->configuration ?? [];
            $phone = $config['periskope_account_id'] 
                ?? $config['periskope_identifier'] 
                ?? $config['periskope_phone_number'] 
                ?? null;

            if ($phone) {
                // Clean phone number (remove @c.us, @s.whatsapp.net, spaces, +, etc.)
                $cleanPhone = preg_replace('/[^0-9]/', '', str_replace(['@c.us', '@s.whatsapp.net'], '', $phone));

                $account = PeriskopeAccount::where('phone_number', 'like', '%' . $cleanPhone . '%')->first();

                if (!$account) {
                    // Create new PeriskopeAccount if it doesn't exist
                    $account = PeriskopeAccount::create([
                        'name' => $channel->name ?? ('Periskope - ' . $cleanPhone),
                        'phone_number' => $cleanPhone,
                        'api_key' => env('PERISKOPE_API_KEY', ''),
                        'send_url' => env('PERISKOPE_SEND_URL', 'https://api.periskope.app/v1/messages'),
                        'is_active' => true,
                    ]);
                    Log::info("Created PeriskopeAccount ID {$account->id} for phone {$cleanPhone}");
                }

                if ($account) {
                    $channel->periskope_account_id = $account->id;
                    $channel->save();
                    Log::info("Linked Channel ID {$channel->id} to PeriskopeAccount ID {$account->id}");
                } else {
                    Log::warning("No PeriskopeAccount found or created for phone {$cleanPhone} (Channel ID {$channel->id})");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No easy way to reverse this without potentially breaking manual links
    }
};
