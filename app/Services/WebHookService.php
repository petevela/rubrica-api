<?php 

namespace App\Services;
use Illuminate\Support\Facades\Http;


class WebHookService{
    //private const WELCOME_EMAIL_WEBHOOK = 'https://petervela.app.n8n.cloud/webhook-test/laravel-mailing';
    private const WELCOME_EMAIL_WEBHOOK = 'https://petervela.app.n8n.cloud/webhook/laravel-mailing';

    public function sendWelcomeEmail(array $userData): bool{
        try{
            $payload = [
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $userData['user']['name'],
                    'lastname' => $userData['user']['lastname'],
                    'email'=>$userData['user']['email']   
                ]             
            ];

            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
                'API-KEY' => 'terremoto555'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if($response->successful()){
                return true;
            }
            return false;
            
        }catch(\Exception $e){
           return false;
        }

    }

    public function sendLoginSession(array $sessionData): bool{
        try{
            $payload = [
                'type' => 'login_session',
                'user' => [
                   'name' => $sessionData['user']['name'],
                   'lastname' => $sessionData['user']['lastname'],
                   'email' => $sessionData['user']['email']
                ],
                'geolocation' => [
                    'country' => $sessionData['geolocation']['country']??'Unknown',
                    'city' => $sessionData['geolocation']['city']??'Unknown'                   
                ]
            ];

            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
                'API-KEY' => 'terremoto555'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if($response->successful()){
                return true;
            }
            return false;
            
        }catch(\Exception $e){
            return false;
        }
    }
    
}
