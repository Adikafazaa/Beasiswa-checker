<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class RunScraperRequest extends FormRequest
{
    private array $items = [];

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:url,text,json'],
            'url' => ['exclude_unless:mode,url', 'bail', 'required', 'string', 'max:2048', 'url:http,https',
                $this->validatePublicUrl(...)],
            'text' => ['exclude_unless:mode,text', 'required', 'string', 'max:20000'],
            'source_name' => ['exclude_unless:mode,text', 'nullable', 'string', 'max:200'],
            'json_file' => ['exclude_unless:mode,json', 'bail', 'required', 'file', 'max:2048', 'mimes:json,txt', 'extensions:json,txt',
                $this->validateUpload(...)],
        ];
    }

    private function validatePublicUrl(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->publicUrl($value)) {
            $fail('Gunakan alamat situs publik tanpa kredensial dengan port HTTP atau HTTPS standar.');
        }
    }

    private function validateUpload(string $attribute, UploadedFile $file, Closure $fail): void
    {
        $data = json_decode($file->get(), false, 32);
        $items = is_array($data) ? $data : ($data->items ?? null);
        if (! is_array($items) || $items === []) {
            $fail('Unggah daftar beasiswa JSON atau objek dengan daftar items yang terisi.');

            return;
        }

        foreach ($items as $index => $item) {
            $error = $this->itemError($item);
            if ($error !== null) {
                $fail('Item #'.($index + 1).': '.$error);

                return;
            }
            $this->items[] = (array) $item;
        }
    }

    private function itemError(mixed $item): ?string
    {
        if (! is_object($item)) {
            return 'Setiap beasiswa harus berupa objek JSON.';
        }

        $lists = ['target_degrees', 'eligible_countries', 'target_countries', 'priority_fields'];
        foreach ($item as $key => $value) {
            if (in_array($key, $lists, true)) {
                if (! is_array($value) || count(array_filter($value, 'is_string')) !== count($value)) {
                    return "Kolom {$key} harus berupa daftar teks.";
                }
            } elseif (is_array($value) || is_object($value)) {
                return 'Struktur data beasiswa tidak valid.';
            }
        }

        // Field values, including source_url, are validated once by the importer.
        return null;
    }

    public function items(): array
    {
        return $this->items;
    }

    private function publicUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || str_contains($url, '\\') || ! filter_var($url, FILTER_VALIDATE_URL)
            || (isset($parts['port']) && $parts['port'] !== ($parts['scheme'] === 'https' ? 443 : 80))) {
            return false;
        }

        $host = strtolower($parts['host']);
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE);
        }
        if (! preg_match('/\.[a-z]{2,63}$/D', $host) || preg_match('/\.(localhost|internal|local|test|invalid)$/D', $host)) {
            return false;
        }

        // The sidecar must also validate at fetch time and on redirects.
        $addresses = @dns_get_record($host, DNS_A | DNS_AAAA);
        $found = false;
        foreach ($addresses ?: [] as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if ($ip === null) {
                continue;
            }
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                return false;
            }
            $found = true;
        }

        return $found;
    }

    public function messages(): array
    {
        return [
            'mode.*' => 'Pilih cara impor.',
            'url.required' => 'Masukkan URL pengumuman.',
            'url.string' => 'Masukkan satu alamat situs.',
            'url.url' => 'Masukkan alamat HTTP atau HTTPS yang valid.',
            'url.max' => 'URL maksimal 2.048 karakter.',
            'text.*' => 'Masukkan teks beasiswa hingga 20.000 karakter.',
            'json_file.required' => 'Pilih berkas JSON.',
            'json_file.file' => 'Unggah berkas JSON yang valid.',
            'json_file.max' => 'Ukuran berkas maksimal 2 MB.',
            'source_name.*' => 'Nama sumber maksimal 200 karakter.',
            'json_file.mimes' => 'Pilih berkas JSON atau teks berisi data JSON.',
            'json_file.extensions' => 'Gunakan berkas .json atau .txt.',
            'json_file.uploaded' => 'Unggahan gagal. Periksa ukuran berkas dan coba lagi.',
        ];
    }
}
