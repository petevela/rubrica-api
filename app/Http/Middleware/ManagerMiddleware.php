<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //verificar que el usuario este autenticado (debe pasar por el middleware jwt.auth)
        if(!$request->has('auth_role')){
            return response()->json([
                'success'=>false,
                'message'=>'Unauthorized. Authentication required.'
            ], 401);
        }

        //verificar que el usuario sea manager
        if($request->input('auth_role') !== 'manager'){
            return response()->json([
                'success'=>false,
                'message'=>'Forbidden. Manager role required.'
            ], 403);
        }

        return $next($request);
    }
}
