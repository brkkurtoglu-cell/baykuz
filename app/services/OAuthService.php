<?php

namespace Baykuz\Services;

use League\OAuth2\Client\Provider\Facebook;
use League\OAuth2\Client\Provider\Google;

class OAuthService
{
    /**
     * Redirect to OAuth provider
     */
    public function redirectToProvider($provider)
    {
        $providerInstance = $this->getProvider($provider);
        
        if (!$providerInstance) {
            redirect('/login.php?error=invalid_provider');
        }
        
        $authUrl = $providerInstance->getAuthorizationUrl();
        
        session_start();
        $_SESSION['oauth2state'] = $providerInstance->getState();
        $_SESSION['oauth_provider'] = $provider;
        
        header('Location: ' . $authUrl);
        exit;
    }
    
    /**
     * Handle OAuth callback
     */
    public function handleCallback($provider)
    {
        session_start();
        
        if (empty($_GET['state']) || ($_GET['state'] !== $_SESSION['oauth2state'])) {
            unset($_SESSION['oauth2state']);
            return null;
        }
        
        if (isset($_GET['error'])) {
            return null;
        }
        
        $providerInstance = $this->getProvider($provider);
        
        if (!$providerInstance) {
            return null;
        }
        
        try {
            $token = $providerInstance->getAccessToken('authorization_code', [
                'code' => $_GET['code']
            ]);
            
            $user = $providerInstance->getResourceOwner($token);
            
            return [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'avatar' => $this->getAvatar($provider, $user)
            ];
            
        } catch (\Exception $e) {
            logMessage('OAuth Error: ' . $e->getMessage(), 'error');
            return null;
        }
    }
    
    /**
     * Get OAuth provider instance
     */
    private function getProvider($provider)
    {
        switch ($provider) {
            case 'facebook':
                return new Facebook([
                    'clientId' => getenv('FACEBOOK_CLIENT_ID'),
                    'clientSecret' => getenv('FACEBOOK_CLIENT_SECRET'),
                    'redirectUri' => getenv('FACEBOOK_REDIRECT_URI') ?: config('app.url') . '/api/auth/callback/facebook',
                    'graphApiVersion' => 'v21.0',
                ]);
                
            case 'google':
                return new Google([
                    'clientId' => getenv('GOOGLE_CLIENT_ID'),
                    'clientSecret' => getenv('GOOGLE_CLIENT_SECRET'),
                    'redirectUri' => getenv('GOOGLE_REDIRECT_URI') ?: config('app.url') . '/api/auth/callback/google',
                ]);
                
            default:
                return null;
        }
    }
    
    /**
     * Get avatar URL from provider
     */
    private function getAvatar($provider, $user)
    {
        switch ($provider) {
            case 'facebook':
                return 'https://graph.facebook.com/' . $user->getId() . '/picture?type=large';
                
            case 'google':
                $userData = $user->toArray();
                return $userData['picture'] ?? null;
                
            default:
                return null;
        }
    }
}
