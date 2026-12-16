<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class UpdateWfsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->hasAnyRole(['super_admin', 'admin']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'layerId'   => 'required|string',
            'featureId' => 'required|string',
            'column'    => 'required|string',
            'value'     => 'required',
        ];
    }

    /**
     * Custom "after" validation hook.
     */
    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator) {
                $column = strtolower($this->input('column', ''));
                $value = $this->input('value');

                // Validasi whitelist kolom: pastikan kolom benar-benar ada di tabel
                $tableName = str_replace(config('geoserver.workspace') . ':', '', $this->input('layerId', ''));
                $validCols = Schema::getColumnListing($tableName);

                if (!empty($validCols) && !in_array($this->input('column'), $validCols)) {
                    $validator->errors()->add('column', 'Kolom tidak valid untuk tabel ini.');
                    return; // Tidak perlu validasi lanjutan jika kolom tidak valid
                }
                
                // Jika kolom yang diupdate adalah data spasial
                if (in_array($column, ['geom', 'geometry', 'shape', 'the_geom']) && !empty($value)) {
                    try {
                        // Kita asumsikan input berupa WKT (Well-Known Text) atau GeoJSON
                        // Fungsi ST_GeomFromText akan error jika format tidak valid.
                        $isValid = \Illuminate\Support\Facades\DB::selectOne("
                            SELECT ST_IsValid(ST_GeomFromText(?)) as is_valid
                        ", [$value]);
                        
                        if (!$isValid || !$isValid->is_valid) {
                            $validator->errors()->add('value', 'Format Geometri keruangan tidak valid.');
                        }
                    } catch (\Exception $e) {
                        // Jika ST_GeomFromText gagal, mari coba dengan ST_GeomFromGeoJSON
                        try {
                            $isValidGeoJson = \Illuminate\Support\Facades\DB::selectOne("
                                SELECT ST_IsValid(ST_GeomFromGeoJSON(?)) as is_valid
                            ", [$value]);
                            
                            if (!$isValidGeoJson || !$isValidGeoJson->is_valid) {
                                $validator->errors()->add('value', 'Format GeoJSON keruangan tidak valid.');
                            }
                        } catch (\Exception $e2) {
                            $validator->errors()->add('value', 'Bentuk/format Geometri rusak dan ditolak oleh PostGIS.');
                        }
                    }
                }
            }
        ];
    }
}
