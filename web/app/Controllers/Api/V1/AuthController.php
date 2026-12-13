<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\ApiToken;
use App\Models\Business;
use App\Services\AuditService;
use App\Services\AuthService;

final class AuthController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function login(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'identifier' => 'required|min:2|max:150',
            'password' => 'required|min:4|max:120',
            'device_uuid' => 'required|min:4|max:100',
            'device_name' => 'required|min:2|max:120',
            'device_model' => 'nullable|max:120',
            'app_version' => 'nullable|max:30',
        ]);

        $result = $this->auth->loginApiOwner($data, $request);
        $this->json($result, 'Authenticated successfully.');
    }

    public function me(Request $request): never
    {
        $business = (new Business())->find(Auth::businessId());
        $this->json([
            'user' => Auth::user(),
            'permissions' => Auth::permissions(),
            'business' => $business,
        ], 'Authenticated profile');
    }

    public function logout(Request $request): never
    {
        $tokenId = Auth::tokenId();
        if ($tokenId !== null) {
            (new ApiToken())->revoke($tokenId);
            AuditService::log('auth', 'logout_api', 'Owner signed out from API token', 'api_token', $tokenId);
        }
        $this->json(null, 'Token revoked successfully.');
    }
}
