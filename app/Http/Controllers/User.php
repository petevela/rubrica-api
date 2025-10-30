<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Hash;
use App\Services\JWTService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\Session;
use App\Services\WebHookService;

class User extends Controller
{
    //Obtener geolocalizacion de un usuario
    private function getGeoLocation($ipAddress){
        try{
            $response = Http::timeout(5)->get("https://api.ipquery.io/{$ipAddress}");
            if($response->successful())
            {
                $data = $response->json();
                return[
                    'country' => $data['location']['country'] ?? null,
                    'city' => $data['location']['city'] ?? null,
                    'latitude' => $data['location']['latitude'] ?? null,
                    'longitude' => $data['location']['longitude'] ?? null
                ];
            }

        }catch(\Exception $e){
            log::warning('Error al obtener la geolocalizacion: ' . $e->getMessage());
            return null;
        }

        return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null
        ];
    }
        
    //Registra un nuevo usuario
    public function register(Request $request){

        //validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'sometimes|in:manager,user'
        ]);

        if($validator->fails()){
            return response()->json([
                'status' => 'validator_error',
                'message' => $validator->errors()
            ], 422);
        }

        try{
            // creacion de nuevo usuario
            $user = UserModel::create([
                'name' => $request->name,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role ?? 'user',
                'is_active' => true,
                'login_attempts' => 0,
            ]);

            // ENVIAR WEBHOOK
            $webHookService = new WebHookService();
            $webHookService->sendWelcomeEmail([
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $request->name,
                    'lastname' => $request->lastname,
                    'email' => $request->email
                ]
            ]);

             return response()->json([
                'status' => 'success',
                'message' => 'User created successfully',
                'data' => $user
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
        
    }

    //inicia session el usuario
    public function login(Request $request, JWTService $jwtService){
        //validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:8',
            'ip_public' => 'required|ip'
        ]);

        if($validator->fails()){
            return response()->json([
                'status' => 'validator_error',
                'errors' => $validator->errors()
            ], 422);
        }

        try{
            //buscar el usuario
            $user = UserModel::where('email', $request->email)->first();

            if(!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'Invalid credentials'
                ], 401);                
            }

            //verificar si el usuario esta activo
            if(!$user->is_active){
                return response()->json([
                    'status' => 'user_not_active',
                    'message' => 'account is inactive, please contact support'
                ], 401);
            
            }
            
            //verificar si la cuenta no esta bloqueada por intentos fallidos
            if($user->login_attempts >= 5){
                return response()->json([
                    'status' => 'account_locked',
                    'message' => 'account locked due to too many failed attempts. Please login after 15 minutes'
                ], 401);
            }

            //verificar la contraseña
            if(!Hash::check($request->password, $user->password)){
                $user->increment('login_attempts');
                return response()->json([
                    'status' => 'invalid_credentials',
                    'message' => 'Invalid credentials',
                    'attempts_remaining' => max(0,5 - $user->login_attempts)
                ], 401);
            }

            //resetear intentos de inicio de sesion
            $user->login_attempts = 0;
            $user->last_login = now();
            $user->save();

            /* registrar session con localizacion */
            $ipAddress = $request->ip_public;

            $geoData = $this->getGeoLocation($ipAddress);

            // registrar en la base de datos la session
            Session::create([
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'country' => $geoData['country'],
                'city' => $geoData['city'],
                'latitude' => $geoData['latitude'],
                'longitude' => $geoData['longitude']
            ]);
            

            //generar tokens JWT
            $tokenPayLoad = [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ];

            $tokens = $jwtService->generateTokenPair($tokenPayLoad);

            //enviar correo
            $webHookService = new WebHookService();
            $webHookService->sendLoginSession([
                'user' => [
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email
                ],
                'geolocation' => [
                    'country' => $geoData['country'],
                    'city' => $geoData['city']
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => $tokens
            ], 200);


        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
        
    }

    //Obtener usuario por id
    public function getUserById(Request $request, $id){
        try{
            //buscar elusuario por id
            //$user = UserModel::find($id);
            $user = UserModel::with('sessions')->find($id);

            //si no se encuentra el usuario
            if(!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404);
            }

            //retornar si se encuentra el usuario
            return response()->json([
                'status' => 'success',               
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'login_attempts' => $user->login_attempts,
                    'last_login' => $user->last_login,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                    'sessions' => $user->sessions->map(function($session){
                        return [
                            'id' => $session->id,
                            'ip_address' => $session->ip_address,
                            'country' => $session->country,
                            'city' => $session->city,
                            'latitude' => $session->latitude,
                            'longitude' => $session->longitude
                           /* 'created_at' => $session->created_at,
                            'updated_at' => $session->updated_at*/
                        ];
                    })
                ]
            ], 200);

        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    //actualizar usuario por id
    public function updateUserById(Request $request, $id){

        //validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            //'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'sometimes|in:manager,user'
        ]);

        if($validator->fails()){
            return response()->json([
                'status' => 'validator_error',
                'message' => $validator->errors()
            ], 422);
        }

        try{
            //buscar elusuario por id
            //$user = UserModel::find($id);    
            $user = UserModel::with('sessions')->find($id);        

            //si no se encuentra el usuario
            if(!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404);
            }

            //actualizar el usuario           
            $user->name = $request->name;
            $user->lastname = $request->lastname;
            $user->email = $request->email;
            $user->role = $request->role;
            $user->is_active = $request->is_active;
            $user->login_attempts = 0;
            $user->save();

            //retornar si se actualiza el usuario
            return response()->json([
                'status' => 'success',
                'message' => 'User updated successfully',
                'data' => $user
            ], 200);

        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => 'Error al actualizar el usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    //eliminar usuario por id
    public function deleteUserById(Request $request, $id){
        try{
            $user = UserModel::find($id);

            //si no se encuentra el usuario
            if(!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found ' . $id
                ],404);
            }
  
            //eliminar el usuario
            $user->delete();

            //retornar si se elimino el usuario con exito
            return response()->json([
                'status' => 'success',
                'message' => 'User delected successfully',
                'user_id' => $user->id
            ], 200);

        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => 'Error al eliminar el usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    //obtener el numero de usuarios por semana de registro
    public function getUsersByWeek(Request $request){
        try{
            $usersByWeek = UserModel::selectRaw('YEAR(created_at) as year, WEEK(created_at) as week, COUNT(*) as total')
                ->groupBy('year', 'week')
                ->orderBy('year', 'desc')
                ->orderBy('week', 'desc')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Users by week retrieved successfully',
                'data' => $usersByWeek
            ], 200);
        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => 'Error al obtener los usuarios: ' . $e->getMessage()
            ], 500);
        }
    }

    //obtener el numero de usuarios por mes de registro
    public function getUsersByMonth(Request $request){
        try{
            $usersByMonth = UserModel::selectRaw('YEAR(created_at) as year, MONTH(created_at) as month, COUNT(*) as total')
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Users by month retrieved successfully',
                'data' => $usersByMonth
            ], 200);
        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => 'Error al obtener los usuarios: ' . $e->getMessage()
            ], 500);
        }
    }

    //obtener el numero de usuarios por dia de registro
    public function getUsersByDay(Request $request){
        try{
            $usersByDay = UserModel::selectRaw('YEAR(created_at) as year, MONTH(created_at) as month, DAY(created_at) as day, COUNT(*) as total')
                ->groupBy('year', 'month', 'day')
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->orderBy('day', 'desc')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Users by day retrieved successfully',
                'data' => $usersByDay
            ], 200);
        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => 'Error al obtener los usuarios: ' . $e->getMessage()
            ], 500);
        }
    }
}