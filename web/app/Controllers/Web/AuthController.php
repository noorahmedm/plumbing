<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\AuthenticationException;
use App\Core\AuthorizationException;
use App\Core\Controller;
use App\Core\RateLimitException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Business;
use App\Services\AuthService;

final class AuthController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function home(Request $request): never
    {
        if ($this->auth->authenticateSession()) {
            $this->redirect('/dashboard');
        }
        $this->redirect('/login');
    }

    public function showLogin(Request $request): never
    {
        if ($this->auth->authenticateSession()) {
            $this->redirect('/dashboard');
        }

        $business = (new Business())->getActive();
        $this->view('auth/login', [
            'title' => 'Sign In',
            'business' => $business,
        ], 'layouts/auth');
    }

    public function login(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'identifier' => 'required|min:2|max:150',
            'password' => 'required|min:4|max:120',
        ]);

        try {
            $user = $this->auth->loginWeb($data['identifier'], $data['password'], $request);
            Session::flash('success', 'Welcome back, ' . $user['full_name'] . '.');
            $this->redirect('/dashboard');
        } catch (AuthenticationException|AuthorizationException|RateLimitException $e) {
            Session::flashOldInput(['identifier' => $data['identifier']]);
            Session::flash('danger', $e->getMessage());
            $this->redirect('/login');
        }
    }

    public function logout(Request $request): never
    {
        $this->auth->logoutWeb();
        Session::start(require dirname(__DIR__, 3) . '/config/app.php');
        Session::flash('info', 'You have been signed out safely.');
        $this->redirect('/login');
    }

    public function showForgotPassword(Request $request): never
    {
        $business = (new Business())->getActive();
        $this->view('auth/forgot-password', [
            'title' => 'Password Recovery',
            'business' => $business,
            'issuedToken' => Session::get('_dev_reset_token'),
        ], 'layouts/auth');
        Session::remove('_dev_reset_token');
    }

    public function requestReset(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'identifier' => 'required|min:2|max:150',
        ]);

        $token = $this->auth->createPasswordResetToken($data['identifier']);
        $appCfg = require dirname(__DIR__, 3) . '/config/app.php';
        if ($token !== null && ($appCfg['env'] ?? 'production') === 'local') {
            Session::set('_dev_reset_token', $token);
        }

        Session::flash('info', 'If an active account matches that identifier, a password reset token has been generated (valid for 30 minutes).');
        $this->redirect('/forgot-password');
    }

    public function resetPassword(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'token' => 'required|min:10|max:128',
            'new_password' => 'required|min:8|max:120',
            'confirm_password' => 'required|min:8|max:120',
        ]);

        if ($data['new_password'] !== $data['confirm_password']) {
            Session::flash('danger', 'New password and confirmation do not match.');
            $this->redirect('/forgot-password');
        }

        $this->auth->resetPasswordWithToken($data['token'], $data['new_password']);
        Session::flash('success', 'Password has been reset. You may now sign in.');
        $this->redirect('/login');
    }

    public function showChangePassword(Request $request): never
    {
        $this->view('auth/change-password', [
            'title' => 'Change Password',
            'currentPath' => '/profile/password',
        ]);
    }

    public function changePassword(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'current_password' => 'required|min:4|max:120',
            'new_password' => 'required|min:8|max:120',
            'confirm_password' => 'required|min:8|max:120',
        ]);

        if ($data['new_password'] !== $data['confirm_password']) {
            Session::flash('danger', 'New password and confirmation do not match.');
            $this->redirect('/profile/password');
        }

        $this->auth->changePassword((int) Auth::id(), $data['current_password'], $data['new_password']);
        Session::flash('success', 'Your password has been updated.');
        $this->redirect('/profile/password');
    }
}
