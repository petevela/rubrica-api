<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\JWTService;

class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    protected $jwtService;

    public function __construct(JWTService $jwtService){
        $this->jwtService = $jwtService;
    }
        
          
    public function handle(Request $request, Closure $next): Response
    {
        //obtener el token
        $authHeader = $request->header('Authorization');

        if(!$authHeader || !str_starts_with($authHeader, 'Bearer ')){
            return response()->json([
                'status' => 'not_authenticated',
                'message' => 'missing or invalid Authorization header'
            ], 401);
        }

        //extraer el token (remover Bearer )
        $token = substr($authHeader, strlen('Bearer '));

        try{

            //decodificar y validar el token
            $decoded = $this->jwtService->decodeAccessToken($token);

            //verificar que se un token de acceso
            if($decoded->type !== 'access_token'){
                return response()->json([
                    'status' => 'unauthenticated',
                    'message' => 'invalid token type'
                ], 401);
            }

            // Agregar los datos del usuario decodificado al request
            $request->merge([
                'auth_user_id' => $decoded->user_id,
                'auth_email' => $decoded->email,
                'auth_role' => $decoded->role
            ]);

            return $next($request);

        }catch(\Exception $e){
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'invalid or expired access token '. $e->getMessage()
            ], 401);
        }       
    }
}
