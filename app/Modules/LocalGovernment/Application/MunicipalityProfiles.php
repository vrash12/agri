<?php

namespace App\Modules\LocalGovernment\Application;

use App\Models\Municipality;
use App\Models\MunicipalityProfile;
use App\Support\AuditTrail;
use App\Support\ConcurrentWrite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class MunicipalityProfiles
{
    public function __construct(private ConcurrentWrite $writes, private SignatureImage $signatures) {}

    /** The signature section stays hidden until its additive migration has been applied. */
    public static function signatureReady(): bool
    {
        return Schema::hasTable('municipality_profiles') && Schema::hasColumn('municipality_profiles', 'signatory_signature_path');
    }

    public function version(Municipality $municipality, ?MunicipalityProfile $profile): string
    {
        return $profile ? ConcurrentWrite::version($profile)
            : hash_hmac('sha256', 'new-lgu-profile:'.$municipality->getKey(), (string) config('app.key'));
    }

    /**
     * @return array{signature_removed: bool} whether a stored signature was removed without being asked,
     *                                        because the signatory it belonged to changed or was cleared
     */
    public function save(Municipality $municipality, array $data, ?UploadedFile $logo, ?UploadedFile $signature = null): array
    {
        // File I/O happens before the short DB transaction. Failed writes discard only
        // their own new files; successfully replaced files are removed after commit.
        $signatureReady = self::signatureReady();
        $signature = $signatureReady ? $signature : null;
        // Cleaning can reject an unusable picture, so it runs before anything is written.
        $cleaned = $signature ? $this->signatures->normalize($signature) : null;
        $newPath = $logo?->store('lgu-logos/'.$municipality->getKey(), 'local');
        if ($logo && ! $newPath) {
            throw new RuntimeException('The LGU logo could not be stored.');
        }
        $newSignature = null;
        if ($cleaned !== null) {
            $newSignature = 'lgu-signatures/'.$municipality->getKey().'/'.Str::random(40).'.png';
            $newSignature = Storage::disk('local')->put($newSignature, $cleaned) ? $newSignature : null;
        } elseif ($signature) {
            $newSignature = $signature->store('lgu-signatures/'.$municipality->getKey(), 'local') ?: null;
        }
        if ($signature && ! $newSignature) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw new RuntimeException('The signature could not be stored.');
        }
        $oldPath = null;
        $oldSignature = null;
        $autoRemoved = false;
        try {
            $this->writes->transaction(function () use ($municipality, $data, $newPath, $newSignature, $signatureReady, &$oldPath, &$oldSignature, &$autoRemoved) {
                Municipality::query()->whereKey($municipality->getKey())->lockForUpdate()->firstOrFail();
                $profile = MunicipalityProfile::query()->where('municipality_id', $municipality->getKey())->first();
                $persist = function (MunicipalityProfile $current) use ($municipality, $data, $newPath, $newSignature, $signatureReady, &$oldPath, &$oldSignature, &$autoRemoved) {
                    $before = $current->only($current->getFillable());
                    $previousLogo = $current->logo_path;
                    $previousSignature = $signatureReady ? $current->signatory_signature_path : null;
                    $previousSigner = self::signer($current->signatory_name);
                    $current->fill(array_intersect_key($data, array_flip($current->getFillable())));
                    $current->municipality_id = $municipality->getKey();
                    if ($newPath || ($data['remove_logo'] ?? false)) {
                        $oldPath = $current->logo_path;
                        $current->logo_path = $newPath ?: null;
                    }
                    if ($signatureReady) {
                        // A signature belongs to one named person. It never carries over to a new
                        // signatory, and it is not kept once the signature line is switched off.
                        $requested = (bool) ($data['remove_signature'] ?? false);
                        $orphaned = self::signer($current->signatory_name) !== $previousSigner
                            || blank($current->signatory_name) || blank($current->signatory_title);
                        if ($newSignature) {
                            $oldSignature = $previousSignature;
                            $current->signatory_signature_path = $newSignature;
                        } elseif ($previousSignature && ($requested || $orphaned)) {
                            $oldSignature = $previousSignature;
                            $current->signatory_signature_path = null;
                            $autoRemoved = ! $requested;
                        }
                    }
                    $current->save();
                    AuditTrail::record('updated', 'LGU settings', 'Updated the LGU profile for '.$municipality->name.'.', [
                        'auditable' => $current, 'old_values' => $before, 'new_values' => $current->only($current->getFillable()),
                        'metadata' => ['logo_changed' => $previousLogo !== $current->logo_path]
                            + ($signatureReady ? ['signature_changed' => $previousSignature !== $current->signatory_signature_path,
                                'signature_on_file' => $current->signatory_signature_path !== null] : []),
                    ]);
                };
                if ($profile) {
                    $this->writes->execute($profile, $data['_record_version'], $persist);
                } else {
                    if (! hash_equals($this->version($municipality, null), $data['_record_version'])) {
                        throw ValidationException::withMessages(['_record_version' => 'The LGU settings changed. Reload this page and review the latest details.']);
                    }
                    $persist(new MunicipalityProfile);
                }
            });
        } catch (Throwable $exception) {
            foreach (array_filter([$newPath, $newSignature]) as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        foreach (array_filter([$oldPath, $oldSignature]) as $path) {
            // Cleanup is best-effort: a storage outage must not undo saved settings.
            try {
                Storage::disk('local')->delete($path);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return ['signature_removed' => $autoRemoved];
    }

    /** The same person typed with different spacing or capitals is still the same signatory. */
    private static function signer(?string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $name)));
    }
}
