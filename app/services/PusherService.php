<?php

namespace Baykuz\Services;

use Pusher\Pusher;

class PusherService
{
    private $pusher;
    
    public function __construct()
    {
        $this->pusher = new Pusher(
            config('pusher.key'),
            config('pusher.secret'),
            config('pusher.app_id'),
            config('pusher.options')
        );
    }
    
    /**
     * Trigger event
     */
    public function trigger($channel, $event, $data)
    {
        try {
            $this->pusher->trigger($channel, $event, $data);
            return true;
        } catch (\Exception $e) {
            logMessage('Pusher error: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Trigger multiple channels
     */
    public function triggerBatch($channels, $event, $data)
    {
        try {
            $this->pusher->trigger($channels, $event, $data);
            return true;
        } catch (\Exception $e) {
            logMessage('Pusher batch error: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Authenticate private channel
     */
    public function authenticatePrivate($channelName, $socketId)
    {
        return $this->pusher->socket_auth($channelName, $socketId);
    }
    
    /**
     * Authenticate presence channel
     */
    public function authenticatePresence($channelName, $socketId, $userId, $userInfo = [])
    {
        return $this->pusher->presence_auth($channelName, $socketId, $userId, $userInfo);
    }
}
