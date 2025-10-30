<?php

use App\Http\Controllers\User;
//use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;

/*Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');*/

//probando endpoint
/*Route::get('/public', function(){
    return response()->json(['message'=>'hola']);
})->middleware('api.key');*/

Route::middleware('api.key')->group(function(){

    //agregar un prefijo
    Route::prefix('v1/user')->group(function(){
        //nuevo usuario
      /*  Route::post('/signin', function(){
           // return response()->json(['message'=>'Create new user']);
            Route::post('/sign',[User::class, 'register']);

        });*/

        //nuevo usuario
        Route::post('/signin',[User::class, 'register']);

        //login usuario
        /* Route::post('/login', function(){
            return response()->json(['message'=>'Create new user']);
        });*/

        //login usuario
        Route::post('/login', [User::class, 'login']);

        //obtener usuario por id
        Route::get('/{id}', [User::class, 'getUserById'])->middleware('jwt.auth');
        
    });

    Route::prefix('v1/products')->middleware('jwt.auth')->group(function(){
        Route::post('/', [ProductController::class, 'store'])->middleware('manager');        
    });

    
});
