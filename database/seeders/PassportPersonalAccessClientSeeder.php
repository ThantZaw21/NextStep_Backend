<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PassportPersonalAccessClientSeeder extends Seeder
{
    public function run(): void
    {
        $clientId = config('passport.personal_access_client.id');
        $secret = config('passport.personal_access_client.secret');

        if (! $clientId || ! $secret) {
            return;
        }

        $clientId = (int) $clientId;
        $client = DB::table('oauth_clients')->where('id', $clientId)->first();
        $now = now();
        $clientData = [
            'user_id' => null,
            'name' => 'NextStep Personal Access Client',
            'secret' => $secret,
            'provider' => null,
            'redirect' => 'http://localhost',
            'personal_access_client' => true,
            'password_client' => false,
            'revoked' => false,
            'updated_at' => $now,
        ];

        if ($client) {
            DB::table('oauth_clients')->where('id', $clientId)->update($clientData);
        } else {
            DB::table('oauth_clients')->insert([
                'id' => $clientId,
                ...$clientData,
                'created_at' => $now,
            ]);
        }

        $personalClient = DB::table('oauth_personal_access_clients')
            ->where('client_id', $clientId)
            ->first();

        if (! $personalClient) {
            DB::table('oauth_personal_access_clients')->insert([
                'client_id' => $clientId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
