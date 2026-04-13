<?php

namespace Baykuz\Controllers;

use Baykuz\Models\{User, Company};

class AuthController
{
    /**
     * Show login page
     */
    public function showLogin()
    {
        if (isAuthenticated()) {
            redirect('/dashboard.php');
        }
        
        require __DIR__ . '/../views/auth/login.php';
    }
    
    /**
     * Process login
     */
    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/login.php');
        }
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'Invalid CSRF token'], 403);
        }
        
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (!$email || !$password) {
            jsonResponse(['error' => 'E-posta ve şifre gerekli'], 400);
        }
        
        $userModel = new User();
        $user = $userModel->findByEmail($email);
        
        if (!$user || !verifyPassword($password, $user['password'])) {
            jsonResponse(['error' => 'Geçersiz e-posta veya şifre'], 401);
        }
        
        if (!$user['is_active']) {
            jsonResponse(['error' => 'Hesabınız aktif değil'], 403);
        }
        
        // Update last seen
        $userModel->updateOnlineStatus($user['id'], true);
        
        // Start session
        session_start();
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'company_id' => $user['company_id'],
            'avatar' => $user['avatar']
        ];
        
        jsonResponse([
            'success' => true,
            'redirect' => '/dashboard.php'
        ]);
    }
    
    /**
     * Show register page
     */
    public function showRegister()
    {
        if (isAuthenticated()) {
            redirect('/dashboard.php');
        }
        
        require __DIR__ . '/../views/auth/register.php';
    }
    
    /**
     * Process registration
     */
    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/register.php');
        }
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'Invalid CSRF token'], 403);
        }
        
        $data = [
            'company_name' => sanitize($_POST['company_name'] ?? ''),
            'name' => sanitize($_POST['name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'plan' => sanitize($_POST['plan'] ?? 'yavru_baykus')
        ];
        
        // Validate
        $errors = [];
        
        if (empty($data['company_name'])) {
            $errors[] = 'Firma adı gerekli';
        }
        
        if (empty($data['name'])) {
            $errors[] = 'Ad soyad gerekli';
        }
        
        if (!isValidEmail($data['email'])) {
            $errors[] = 'Geçerli bir e-posta adresi girin';
        }
        
        if (strlen($data['password']) < 8) {
            $errors[] = 'Şifre en az 8 karakter olmalı';
        }
        
        if (!empty($errors)) {
            jsonResponse(['errors' => $errors], 400);
        }
        
        // Check if email exists
        $userModel = new User();
        if ($userModel->findByEmail($data['email'])) {
            jsonResponse(['error' => 'Bu e-posta adresi zaten kullanımda'], 400);
        }
        
        try {
            // Create company
            $companyModel = new Company();
            $slug = slugify($data['company_name']);
            
            $companyId = $companyModel->create([
                'name' => $data['company_name'],
                'slug' => $slug,
                'email' => $data['email'],
                'plan' => $data['plan'],
                'subscription_status' => 'trial',
                'trial_ends_at' => date('Y-m-d H:i:s', strtotime('+14 days'))
            ]);
            
            // Generate API key
            $companyModel->generateApiKey($companyId);
            
            // Create admin user
            $userId = $userModel->create([
                'company_id' => $companyId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => hashPassword($data['password']),
                'role' => 'admin',
                'is_active' => 1,
                'email_verified_at' => date('Y-m-d H:i:s')
            ]);
            
            // Auto login
            session_start();
            $_SESSION['user'] = [
                'id' => $userId,
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => 'admin',
                'company_id' => $companyId
            ];
            
            jsonResponse([
                'success' => true,
                'message' => 'Hesabınız oluşturuldu! 14 gün ücretsiz deneme başladı.',
                'redirect' => '/dashboard.php'
            ]);
            
        } catch (\Exception $e) {
            logMessage('Registration error: ' . $e->getMessage(), 'error');
            jsonResponse(['error' => 'Kayıt sırasında bir hata oluştu'], 500);
        }
    }
    
    /**
     * Logout
     */
    public function logout()
    {
        if (isAuthenticated()) {
            $user = currentUser();
            $userModel = new User();
            $userModel->updateOnlineStatus($user['id'], false);
        }
        
        session_start();
        session_destroy();
        
        redirect('/login.php');
    }
    
    /**
     * Social login - Facebook
     */
    public function loginWithFacebook()
    {
        // OAuth implementation
        require_once __DIR__ . '/../services/OAuthService.php';
        $oauth = new \Baykuz\Services\OAuthService();
        $oauth->redirectToProvider('facebook');
    }
    
    /**
     * Social login callback
     */
    public function socialCallback($provider)
    {
        require_once __DIR__ . '/../services/OAuthService.php';
        $oauth = new \Baykuz\Services\OAuthService();
        
        $userData = $oauth->handleCallback($provider);
        
        if (!$userData) {
            redirect('/login.php?error=oauth_failed');
        }
        
        // Find or create user
        $userModel = new User();
        $providerField = $provider . '_id';
        
        $user = $userModel->findBy($providerField, $userData['id']);
        
        if (!$user && $userData['email']) {
            $user = $userModel->findByEmail($userData['email']);
        }
        
        if ($user) {
            // Update provider ID
            $userModel->update($user['id'], [
                $providerField => $userData['id']
            ]);
        } else {
            // Create new user (without company - they need to register first)
            redirect('/register.php?email=' . urlencode($userData['email']) . '&name=' . urlencode($userData['name']));
        }
        
        // Login
        session_start();
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'company_id' => $user['company_id']
        ];
        
        redirect('/dashboard.php');
    }
}
