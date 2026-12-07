<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jurusan')) {
            Schema::create('jurusan', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('pendidikan', 20)->index();
                $table->string('nama', 170);
                $table->string('ket', 255)->nullable();
                $table->unique(['pendidikan', 'nama'], 'jurusan_pendidikan_nama_unique');
            });
        }

        if (! $this->hasColumnPortable('pekerja', 'id_jurusan')) {
            Schema::table('pekerja', function (Blueprint $table) {
                $table->integer('id_jurusan')->nullable()->index();
            });
        }

        if ($this->hasColumnPortable('pekerja', 'jurusan')) {
            $pairs = DB::table('pekerja')
                ->whereNotNull('jurusan')
                ->whereRaw("TRIM(jurusan) != '' AND TRIM(jurusan) != '-'")
                ->selectRaw("DISTINCT TRIM(COALESCE(pendidikan, '')) as pend, TRIM(jurusan) as jur")
                ->get();

            $seen = [];
            foreach ($pairs as $pair) {
                $pend = trim((string) $pair->pend);
                $jur = trim((string) $pair->jur);
                if ($jur === '' || $jur === '-') {
                    continue;
                }

                $key = mb_strtoupper($pend) . '||' . mb_strtoupper($jur);
                if (isset($seen[$key])) {
                    $jurusanId = $seen[$key];
                } else {
                    $existing = DB::table('jurusan')
                        ->whereRaw('UPPER(pendidikan) = ? AND UPPER(nama) = ?', [mb_strtoupper($pend), mb_strtoupper($jur)])
                        ->value('id');

                    if ($existing) {
                        $jurusanId = (int) $existing;
                    } else {
                        $jurusanId = (int) DB::table('jurusan')->insertGetId([
                            'pendidikan' => $pend,
                            'nama' => $jur,
                            'ket' => null,
                        ]);
                    }
                    $seen[$key] = $jurusanId;
                }

                DB::table('pekerja')
                    ->whereRaw("UPPER(TRIM(COALESCE(pendidikan, ''))) = ? AND UPPER(TRIM(jurusan)) = ?", [
                        mb_strtoupper($pend),
                        mb_strtoupper($jur),
                    ])
                    ->update(['id_jurusan' => $jurusanId]);
            }

            $unmapped = DB::table('pekerja')
                ->whereNotNull('jurusan')
                ->whereRaw("TRIM(jurusan) != '' AND TRIM(jurusan) != '-'")
                ->whereNull('id_jurusan')
                ->count();

            if ($unmapped > 0) {
                throw new RuntimeException("Migrasi dibatalkan: Masih ada {$unmapped} baris pekerja ber-jurusan yang belum terpetakan ke id_jurusan.");
            }

            Schema::table('pekerja', function (Blueprint $table) {
                $table->dropColumn('jurusan');
            });
        }
    }

    public function down(): void
    {
        if (! $this->hasColumnPortable('pekerja', 'jurusan')) {
            Schema::table('pekerja', function (Blueprint $table) {
                $table->text('jurusan')->nullable();
            });
        }

        if (Schema::hasTable('jurusan') && $this->hasColumnPortable('pekerja', 'id_jurusan')) {
            foreach (DB::table('jurusan')->cursor() as $j) {
                DB::table('pekerja')
                    ->where('id_jurusan', $j->id)
                    ->update(['jurusan' => $j->nama]);
            }
        }

        if ($this->hasColumnPortable('pekerja', 'id_jurusan')) {
            Schema::table('pekerja', function (Blueprint $table) {
                $table->dropIndex(['id_jurusan']);
                $table->dropColumn('id_jurusan');
            });
        }

        Schema::dropIfExists('jurusan');
    }

    private function hasColumnPortable(string $table, string $column): bool
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return Schema::hasColumn($table, $column);
        }

        return DB::selectOne(
            'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $column]
        ) !== null;
    }
};
