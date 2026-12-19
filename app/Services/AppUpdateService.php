<?php

namespace App\Services;

use Illuminate\Http\Request;

class AppUpdateService
{
    public function clientVersionCode(Request $request): ?int
    {
        $raw = $request->header('X-App-Version-Code');
        if ($raw === null || $raw === '') {
            $raw = $request->query('version_code', $request->input('version_code'));
        }

        return $this->normalizeVersionCode($raw);
    }

    public function clientVersionName(Request $request): ?string
    {
        $raw = $request->header('X-App-Version-Name');
        if ($raw === null || $raw === '') {
            $raw = $request->query('version_name', $request->input('version_name', $request->input('app_version')));
        }

        $name = is_string($raw) ? trim($raw) : '';

        return $name !== '' ? mb_substr($name, 0, 50) : null;
    }

    public function clientVersionCodeFromMobileRequest(array $requestData): ?int
    {
        $header = $_SERVER['HTTP_X_APP_VERSION_CODE'] ?? null;
        $raw = $header !== null && $header !== ''
            ? $header
            : ($requestData['version_code'] ?? null);

        return $this->normalizeVersionCode($raw);
    }

    public function clientVersionNameFromMobileRequest(array $requestData): ?string
    {
        $header = $_SERVER['HTTP_X_APP_VERSION_NAME'] ?? null;
        $raw = is_string($header) && trim($header) !== ''
            ? $header
            : ($requestData['version_name'] ?? $requestData['app_version'] ?? null);

        $name = is_string($raw) ? trim($raw) : '';

        return $name !== '' ? mb_substr($name, 0, 50) : null;
    }

    /**
     * @return array{
     *     update_available: bool,
     *     force_update: bool,
     *     latest_version_code: int,
     *     latest_version_name: string,
     *     min_version_code: int,
     *     current_version_code: int|null,
     *     current_version_name: string|null,
     *     store_url: string,
     *     message: string
     * }
     */
    public function status(?int $clientVersionCode, ?string $clientVersionName = null): array
    {
        $latestCode = max(1, (int) config('mobile_app.android.latest_version_code', 12));
        $minCode = max(1, (int) config('mobile_app.android.min_version_code', 1));
        $latestName = (string) config('mobile_app.android.latest_version_name', '3.5');
        $storeUrl = (string) config(
            'mobile_app.android.store_url',
            'https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho'
        );
        $forceAll = (bool) config('mobile_app.android.force_update', false);
        $treatMissing = (bool) config('mobile_app.android.treat_missing_version_as_outdated', false);

        $knownClient = $clientVersionCode !== null && $clientVersionCode > 0;
        $updateAvailable = $knownClient && $clientVersionCode < $latestCode;
        $belowMin = $knownClient && $clientVersionCode < $minCode;
        $missingOutdated = !$knownClient && $treatMissing;

        $forceUpdate = $belowMin || $missingOutdated || ($forceAll && ($updateAvailable || $missingOutdated || !$knownClient));

        if (!$knownClient && !$treatMissing && !$forceAll) {
            $forceUpdate = false;
            $updateAvailable = false;
        }

        $message = $forceUpdate
            ? (string) config('mobile_app.android.force_message')
            : (string) config('mobile_app.android.optional_message');

        return [
            'update_available' => $updateAvailable || $forceUpdate,
            'force_update' => $forceUpdate,
            'latest_version_code' => $latestCode,
            'latest_version_name' => $latestName,
            'min_version_code' => $minCode,
            'current_version_code' => $knownClient ? $clientVersionCode : null,
            'current_version_name' => $clientVersionName,
            'store_url' => $storeUrl,
            'message' => $message,
        ];
    }

    public function shouldBlockApi(?int $clientVersionCode): bool
    {
        return $this->status($clientVersionCode)['force_update'] === true;
    }

    public function blockedPayload(?int $clientVersionCode, ?string $clientVersionName = null): array
    {
        $status = $this->status($clientVersionCode, $clientVersionName);

        return [
            'status' => 'error',
            'message' => $status['message'],
            'force_update' => true,
            'update_available' => true,
            'data' => $status,
        ];
    }

    private function normalizeVersionCode(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_string($raw)) {
            $raw = trim($raw);
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $code = (int) $raw;

        return $code > 0 ? $code : null;
    }
}
