<?php

namespace App\Http\Requests;

use App\Models\Pekerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PekerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nik')) {
            $this->merge([
                'nik' => trim((string) $this->input('nik')),
            ]);
        }
    }

    public function rules(): array
    {
        $routePekerja = $this->route('pekerja');
        $ignoreId = $routePekerja instanceof Pekerja
            ? (int) $routePekerja->id
            : ($routePekerja ? (int) $routePekerja : $this->integer('id'));

        $uniqueNikRule = Rule::unique('pekerja', 'nik');
        if ($ignoreId > 0) {
            $uniqueNikRule->ignore($ignoreId);
        }

        return [
            'nik' => ['required', 'string', 'digits:16', $uniqueNikRule],
            'nama' => ['required', 'string', 'max:255'],
            'telpon' => ['nullable', 'string', 'max:255'],
            'tempat' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => [
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $val = trim((string) $value);
                    if ($val !== '' && Pekerja::parseManualDate($val) === null) {
                        $fail('Format Tanggal Lahir tidak valid. Gunakan format Tgl-Bln-Thn (cth: 31-01-2026).');
                    }
                },
            ],
            'jenis_kelamin' => ['required', Rule::in(Pekerja::JENIS_KELAMIN_OPTIONS)],
            'status_perkawinan' => ['nullable', Rule::in(Pekerja::STATUS_PERKAWINAN_OPTIONS)],
            'agama' => ['nullable', Rule::in(Pekerja::AGAMA_OPTIONS)],
            'kabupaten_id' => ['required', 'integer', 'exists:kabupaten,id'],
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatan,id'],
            'kelurahan_id' => ['nullable', 'integer', 'exists:kelurahan,id'],
            'desa_id' => ['nullable', 'integer', 'exists:desa,id'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'pendidikan' => ['nullable', Rule::in(Pekerja::PENDIDIKAN_OPTIONS)],
            'id_jurusan' => [
                'nullable',
                'integer',
                Rule::exists('jurusan', 'id')->where(function ($query): void {
                    $pend = trim((string) $this->input('pendidikan', ''));
                    if ($pend !== '') {
                        $query->where('pendidikan', $pend);
                    }
                }),
            ],
            'tahun_lulus' => ['nullable', 'string', 'max:20'],
            'keterampilan1' => ['nullable', 'string', 'max:255'],
            'keterampilan2' => ['nullable', 'string', 'max:255'],
            'keterampilan3' => ['nullable', 'string', 'max:255'],
            'penempatan' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada data pencari kerja lain.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'kabupaten_id.required' => 'Kabupaten wajib dipilih.',
            'kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'id_jurusan.exists' => 'Jurusan yang dipilih tidak sesuai dengan jenjang pendidikan.',
        ];
    }
}
