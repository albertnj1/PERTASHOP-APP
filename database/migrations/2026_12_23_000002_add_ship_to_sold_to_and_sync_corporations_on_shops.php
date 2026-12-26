<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table) {
                if (!Schema::hasColumn('shops', 'ship_to_number')) {
                    $table->string('ship_to_number', 50)->nullable()->after('kode');
                }
                if (!Schema::hasColumn('shops', 'sold_to_number')) {
                    $table->string('sold_to_number', 50)->nullable()->after('ship_to_number');
                }
            });
        }

        if (Schema::hasTable('corporations') && Schema::hasTable('shops')) {
            $now = now();
            $corpNames = [
                'PT Serayu Agung Mandiri',
                'KPRI Kokarnaba Baturraden',
                'CV Sinergy Petrajaya Abadi',
                'CV Kina Berkah Mandiri',
                'CV Risqya Jaya Sentosa',
            ];

            $corpIds = [];
            foreach ($corpNames as $name) {
                $existing = DB::table('corporations')->whereRaw('LOWER(nama) = ?', [strtolower($name)])->first();
                if ($existing) {
                    $corpIds[$name] = $existing->id;
                } else {
                    $corpIds[$name] = DB::table('corporations')->insertGetId([
                        'nama'       => $name,
                        'alamat'     => str_contains(strtolower($name), 'kina') ? 'Cilacap' : 'Banyumas',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $mappings = [
                ['codes' => ['4P.53119'], 'name' => 'kalitapen',    'corp' => 'PT Serayu Agung Mandiri',    'ship_to' => '968592'],
                ['codes' => ['4P.53134'], 'name' => 'kalibenda',    'corp' => 'PT Serayu Agung Mandiri',    'ship_to' => '974488'],
                ['codes' => ['4P.53163', '4P.53164'], 'name' => 'pageralang', 'corp' => 'PT Serayu Agung Mandiri', 'ship_to' => '1007402'],
                ['codes' => ['4P.53143'], 'name' => 'kemutug',      'corp' => 'KPRI Kokarnaba Baturraden',  'ship_to' => '978499'],
                ['codes' => ['4P.53158'], 'name' => 'gumelar',      'corp' => 'CV Sinergy Petrajaya Abadi', 'ship_to' => '990409'],
                ['codes' => ['4P.53240'], 'name' => 'sumingkir',    'corp' => 'CV Kina Berkah Mandiri',     'ship_to' => '973717'],
                ['codes' => ['4P.53130'], 'name' => 'wlahar',       'corp' => 'CV Risqya Jaya Sentosa',     'ship_to' => '973720'],
            ];

            $shops = DB::table('shops')->get();
            foreach ($shops as $shop) {
                $kode = strtoupper(trim((string) ($shop->kode ?? '')));
                $nama = strtolower(trim((string) ($shop->nama ?? '')));

                foreach ($mappings as $map) {
                    $matchCode = in_array($kode, $map['codes'], true);
                    $matchName = str_contains($nama, $map['name']);
                    if ($matchCode || $matchName) {
                        $updates = [
                            'corporation_id' => $corpIds[$map['corp']] ?? $shop->corporation_id,
                            'updated_at'     => $now,
                        ];
                        if (empty($shop->ship_to_number)) {
                            $updates['ship_to_number'] = $map['ship_to'];
                        }
                        DB::table('shops')->where('id', $shop->id)->update($updates);
                        break;
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table) {
                foreach (['ship_to_number', 'sold_to_number'] as $col) {
                    if (Schema::hasColumn('shops', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
