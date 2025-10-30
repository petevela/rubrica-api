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
        Route::post('/signin',[User::class, 'register']);

        //login usuario
        Route::post('/login', [User::class, 'login']);

        //obtener usuario por id
        Route::get('/{id}', [User::class, 'getUserById'])->middleware('jwt.auth');

        //actualizar usuario por id
        Route::put('/{id}', [User::class, 'updateUserById'])->middleware('jwt.auth');  

        //eliminar usuario por id
        Route::delete('/{id}', [User::class, 'deleteUserById'])->middleware('jwt.auth');

        //obtener el numero de usuarios por semana de registro
        Route::get('/users/week', [User::class, 'getUsersByWeek'])->middleware('jwt.auth');

        //obtener el numero de usuarios por mes de registro
        Route::get('/users/month', [User::class, 'getUsersByMonth'])->middleware('jwt.auth');

        //obtener el numero de usuarios por dia de registro
        Route::get('/users/day', [User::class, 'getUsersByDay'])->middleware('jwt.auth');

    });

    Route::prefix('v1/products')->middleware('jwt.auth')->group(function(){
        Route::post('/', [ProductController::class, 'store'])->middleware('manager');        
    });
    
});
